<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", "Hind Siliguri", sans-serif; color: #0f172a; margin: 0; background: #f4f8ff; line-height: 1.6; font-size: 16px; padding: 16px; }
        .actions { max-width: 680px; margin: 0 auto 16px; display: flex; flex-wrap: wrap; gap: 12px; }
        .actions a, .actions button { font: inherit; font-size: 15px; font-weight: 600; min-height: 44px; display: inline-flex; align-items: center; padding: 0 20px; border-radius: 999px; border: 1px solid #94a3b8; background: #fff; color: #082a5e; text-decoration: none; cursor: pointer; }
        .actions button { background: #1363df; border-color: #1363df; color: #fff; }
        .actions a:focus-visible, .actions button:focus-visible { outline: 3px solid #1363df; outline-offset: 2px; }
        .sheet { max-width: 680px; margin: 0 auto; background: #fff; padding: 32px; border: 1px solid #dce6f5; border-radius: 20px; box-shadow: 0 8px 24px -12px rgba(8,42,94,.2); }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #082a5e; padding-bottom: 16px; }
        h1 { font-size: 22px; margin: 0; color: #082a5e; line-height: 1.3; }
        .kicker { margin: 0; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; color: #475569; font-weight: 700; }
        .stamp { border: 2px solid #047857; color: #047857; font-weight: 800; font-size: 14px; letter-spacing: .08em; text-transform: uppercase; padding: 4px 12px; border-radius: 8px; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 15px; }
        th, td { padding: 10px 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; text-align: left; }
        th { font-weight: 600; color: #475569; width: 40%; padding-right: 12px; }
        td { text-align: right; word-break: break-word; }
        .total th, .total td { font-weight: 800; font-size: 18px; color: #082a5e; border-bottom: 0; border-top: 2px solid #082a5e; }
        .muted { color: #475569; font-size: 14px; }
        @media (max-width: 480px) { .sheet { padding: 20px; } header { flex-direction: column; } }
        @media print {
            body { background: #fff; padding: 0; color: #000; font-size: 12pt; }
            .sheet { border: 0; box-shadow: none; border-radius: 0; padding: 0; max-width: none; }
            .actions { display: none; }
            header { border-bottom-color: #000; }
            h1, .total th, .total td { color: #000; }
            .total th, .total td { border-top-color: #000; }
            .stamp { border-color: #000; color: #000; }
            .muted, th { color: #333; }
            th, td { border-bottom-color: #999; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('orders.show', $order) }}">Back to order</a>
        <button type="button" onclick="window.print()">Print receipt</button>
    </div>
    <main class="sheet">
        <header>
            <div>
                <h1>{{ \App\Models\Setting::get('site.name', config('app.name')) }}</h1>
                <p class="kicker">Payment receipt</p>
            </div>
            <span class="stamp">Paid</span>
        </header>
        <table>
            <tr><th scope="row">Order number</th><td>{{ $order->order_number }}</td></tr>
            <tr><th scope="row">Date</th><td>{{ ($order->paid_at ?? $order->created_at)->format('d M Y, h:i A') }}</td></tr>
            <tr><th scope="row">Billed to</th><td>{{ $order->user->name }}<br><span class="muted">{{ $order->user->email }}</span></td></tr>
            <tr><th scope="row">Course</th><td>{{ $order->course?->title }}</td></tr>
            <tr><th scope="row">Payment method</th><td>{{ $payment?->gateway->label() ?? '-' }}</td></tr>
            @if ($payment?->transaction_id)
                <tr><th scope="row">Transaction ID</th><td>{{ $payment->transaction_id }}</td></tr>
            @endif
            <tr><th scope="row">Subtotal</th><td>{{ \App\Support\Money::format($order->subtotal) }}</td></tr>
            @if ((float) $order->discount > 0)
                <tr><th scope="row">Discount {{ $order->coupon_code }}</th><td>- {{ \App\Support\Money::format($order->discount) }}</td></tr>
            @endif
            <tr class="total"><th scope="row">Total paid</th><td>{{ \App\Support\Money::format($order->total) }}</td></tr>
        </table>
        <p class="muted" style="margin-top:24px">Thank you for learning with us. Keep this receipt for your records.</p>
    </main>
</body>
</html>
