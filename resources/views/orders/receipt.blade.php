<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1e293b; margin: 0; background: #f1f5f9; }
        .sheet { max-width: 640px; margin: 24px auto; background: #fff; padding: 32px; border: 1px solid #e2e8f0; border-radius: 12px; }
        h1 { font-size: 22px; margin: 0 0 4px; color: #082A5E; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 14px; }
        td { padding: 8px 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        td:last-child { text-align: right; }
        .total td { font-weight: 700; font-size: 16px; border-bottom: 0; }
        .muted { color: #64748b; font-size: 13px; }
        .actions { max-width: 640px; margin: 16px auto 0; display: flex; gap: 12px; }
        .actions a, .actions button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #082A5E; text-decoration: none; cursor: pointer; }
        @media print { body { background: #fff; } .sheet { border: 0; margin: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('orders.show', $order) }}">Back to order</a>
        <button type="button" onclick="window.print()">Print</button>
    </div>
    <div class="sheet">
        <h1>{{ \App\Models\Setting::get('site.name', config('app.name')) }}</h1>
        <p class="muted">Payment receipt</p>
        <table>
            <tr><td>Order number</td><td>{{ $order->order_number }}</td></tr>
            <tr><td>Date</td><td>{{ ($order->paid_at ?? $order->created_at)->format('d M Y, h:i A') }}</td></tr>
            <tr><td>Billed to</td><td>{{ $order->user->name }}<br><span class="muted">{{ $order->user->email }}</span></td></tr>
            <tr><td>Course</td><td>{{ $order->course->title }}</td></tr>
            <tr><td>Payment method</td><td>{{ $payment?->gateway->label() ?? '-' }}</td></tr>
            @if ($payment?->transaction_id)
                <tr><td>Transaction ID</td><td>{{ $payment->transaction_id }}</td></tr>
            @endif
            <tr><td>Subtotal</td><td>{{ \App\Support\Money::format($order->subtotal) }}</td></tr>
            @if ((float) $order->discount > 0)
                <tr><td>Discount {{ $order->coupon_code }}</td><td>- {{ \App\Support\Money::format($order->discount) }}</td></tr>
            @endif
            <tr class="total"><td>Total paid</td><td>{{ \App\Support\Money::format($order->total) }}</td></tr>
        </table>
        <p class="muted" style="margin-top:24px">Thank you for learning with us. Keep this receipt for your records.</p>
    </div>
</body>
</html>
