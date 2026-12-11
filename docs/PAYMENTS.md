# Payments setup guide (Winup Academy)

Three tiers work side by side. A method only appears at checkout when it is usable.

| Tier | Methods | Needs |
|---|---|---|
| 1. Manual (works today) | bKash / Nagad Send Money + TrxID | A receiving number in Admin > Settings (`payment.manual.bkash_number`, `payment.manual.nagad_number`). Empty number = method hidden. An admin approves each payment. |
| 2. Online gateways | bKash, Nagad, SSLCommerz | Merchant credentials in `.env` (below). Missing credentials = method hidden and refuses to start. |
| 3. Sandbox | Simulated pay page | Only when `APP_ENV` is `local` or `testing` (and `PAYMENT_SANDBOX_ENABLED=true`). Always 404 in production. |

Premium access is never granted from a browser redirect. Every online result is confirmed server-to-server, the amount and currency
are compared with the order, and only then does `EnrollmentService::fulfilOrder` mark the order paid and create the enrolment.

## 1. Manual payments (no credentials)

1. Admin > Settings: enter your bKash and/or Nagad **personal/merchant receiving number** (never the public contact phone).
2. The buyer sends the exact total, then enters their sender number and the TrxID (8 to 12 letters/digits, auto-uppercased).
3. A TrxID can be used once (across both manual methods and all orders). A rejected TrxID stays reserved.
4. The payment shows up as `review`; the order is "Under review". Check the TrxID in your bKash/Nagad merchant app, then
   Approve (grants access, emails the buyer) or Reject.

## 2. API gateways

Set these in `.env` on the server (never commit them), then run `php artisan config:clear` (or `config:cache` on production).
Callback URLs are built from `APP_URL`, so `APP_URL` must be the public https address.

### bKash (Tokenized Checkout)
```
BKASH_BASE_URL=https://tokenized.pay.bka.sh/v1.2.0-beta     # sandbox: https://tokenized.sandbox.bka.sh/v1.2.0-beta
BKASH_APP_KEY=...  BKASH_APP_SECRET=...  BKASH_USERNAME=...  BKASH_PASSWORD=...
```
Ask bKash to whitelist your domain/IP and register the callback `https://YOUR-DOMAIN/payment/bkash/callback` if they require it.
Flow: grant token -> create payment (callbackURL) -> buyer pays -> callback `?paymentID=&status=` -> we call **execute** (and
**payment status** query on any non-success or replay). The `status` in the URL is only a hint.

### Nagad
```
NAGAD_BASE_URL=https://api.mynagad.com                      # sandbox: http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0
NAGAD_MERCHANT_ID=...  NAGAD_MERCHANT_NUMBER=...
NAGAD_PUBLIC_KEY=...     # Nagad's public key
NAGAD_PRIVATE_KEY=...    # YOUR merchant private key (PKCS#8, "BEGIN PRIVATE KEY")
```
Each key may be (a) a path to a file (absolute, or relative to `storage/app/private/`; recommended, keep it out of `public/`),
(b) the PEM text (use `\n` for newlines in one `.env` line) or (c) the bare base64 body. PHP needs the `openssl` extension.
Flow: initialize (RSA-encrypted + SHA256withRSA-signed) -> complete -> redirect to Nagad -> callback
`?payment_ref_id=...` -> we call the **verify payment** API. Register `https://YOUR-DOMAIN/payment/nagad/callback` with Nagad.

### SSLCommerz
```
SSLCOMMERZ_STORE_ID=...  SSLCOMMERZ_STORE_PASSWORD=...  SSLCOMMERZ_SANDBOX=false   # true for sandbox.sslcommerz.com
```
In the SSLCommerz merchant panel set the IPN URL to `https://YOUR-DOMAIN/payment/sslcommerz/ipn`. Success/fail/cancel URLs are sent
with every session. These four POST routes deliberately run **without session and CSRF** (cross-site POSTs would otherwise log the
buyer out); they are safe because nothing in the POST is trusted: every success is re-checked with the **validation API** (`val_id`),
and `tran_id`, amount and currency are compared with the order. Fail/cancel POSTs are cross-checked with the transaction-query API,
so a forged "cancel" cannot block a real payment.

## 3. Sandbox
`APP_ENV=local`: choose "Sandbox (test)" at checkout, then press Simulate success / failure / cancel. The result is stored
server-side and verified through the same pipeline as a real gateway.

## What was and was NOT verified
* Tested with `Http::fake` (see `tests/Feature/Payment`): request shapes we send, success, failure, cancel, tampered amount/currency,
  reference mismatch, replays, duplicate transaction ids, wrong user, sandbox disabled outside local, manual approve/reject, coupon
  counted once, premium never granted before verification. Nagad RSA encrypt/sign is round-tripped with generated keys.
* **NOT verified against any live or sandbox gateway** (no merchant credentials were available). Endpoint paths, header names and
  field names follow each provider's public documentation as understood at build time and may differ from your merchant version
  (especially bKash version suffix and `payment/status` path, Nagad API version header and response `status` values, SSLCommerz
  `risk_level` handling). Before go-live, run one real sandbox payment per gateway and check `payments.payload` and the log.
* Concurrency is protected by row locks in `fulfilOrder`, a per-payment cache lock, and the unique `(gateway, transaction_id)` /
  `(gateway, gateway_payment_id)` indexes. Tests replay callbacks sequentially; true parallel requests were not load tested.
  Use a cache store that supports locks in production (`database` or `redis`; the project default `database` works).

## Security notes
* Stored `payments.payload` has keys matching pass/secret/token/key/signature/authorization/sensitive redacted; credentials are never logged.
* Amounts are always computed server-side from `PricingService::quote()`. Orders and receipts are owner-only (404 for others).
* Refunds are manual: use Admin > Orders > Refund, then refund the money in the gateway merchant panel.

## Production hardening notes

- Sandbox gateway: requires APP_ENV local/testing AND `PAYMENT_SANDBOX_ENABLED=true`; never available in production.
- Links are built from `APP_URL` (`ForceAppUrl` middleware + trusted host), never the request Host.
- `TRUSTED_PROXIES` (comma list of IP/CIDR, or `*`; default none) configures `config/trustedproxy.php`.
- bKash/Nagad: a success response missing amount, currency (bKash) or the payment/invoice reference is held in `review`, never `paid`.
- Coupon `usage_limit`/`per_user_limit` are re-checked under a row lock at settlement; a breach puts the order in `review` (an admin approval overrides).
- Admin approve: manual payments (review/pending/failed) and online payments only while in `review`.
- Orders unpaid after `PAYMENT_ORDER_EXPIRY_DAYS` (default 7) are refused for payment; the buyer starts a new, re-priced order.
