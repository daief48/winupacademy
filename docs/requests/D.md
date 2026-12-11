# Change requests from Agent D

Append requests for frozen foundation files here (what, why, proposed diff). The integrator reads this file.

## Agent D (payments) notes for other owners

### For Agent E (admin payments)
Approve / reject manual payments through `App\Services\Payments\ManualPaymentService` (so the buyer is also emailed):

```php
app(ManualPaymentService::class)->approve(Payment $payment, User $admin): Payment;   // throws FulfilmentException, InvalidArgumentException (not manual)
app(ManualPaymentService::class)->reject(Payment $payment, User $admin, ?string $reason = null): Payment;
```
Both are idempotent. Calling `EnrollmentService::fulfilOrder` / `rejectPayment` directly also works but skips the confirmation email.
Manual payments are `Payment` rows with `gateway` `manual_bkash|manual_nagad`, `status=review`, `transaction_id` (TrxID, uppercase),
`sender_number`. Online payments in `review` (amount mismatch, SSLCommerz risk flag) can be approved the same way after checking the
gateway panel: `fulfilOrder($order, $payment, $admin)` works for any payment. `payments.payload` is redacted; `payload.verification` holds
the gateway response. Failed manual orders let the buyer retry from `orders.show` (new TrxID required).

### For Agent B
`orders.show` / `orders.receipt` are the order links. Order `status` `review` means "payment under verification". Use `Money::format`.

### For the integrator (frozen files, all optional)
* `.env.example`: add comments to the existing block, e.g. Nagad keys can be a file path or PEM; production URLs (see docs/PAYMENTS.md).
* No new limiters, settings or migrations were needed.
* `npm run build` once at the end: new Tailwind classes are in `resources/views/checkout|orders|payment` and `components/payment`.
