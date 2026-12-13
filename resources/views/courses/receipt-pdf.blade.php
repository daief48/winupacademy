<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt — {{ $order->order_number }}</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { color: #1e293b; font-size: 13px; line-height: 1.6; margin: 0; }
    .wrap { padding: 8px 4px; }
    .brand { font-size: 13px; font-weight: bold; color: #4338ca; letter-spacing: .5px; text-transform: uppercase; }
    h1 { font-size: 22px; margin: 6px 0 2px; }
    .muted { color: #64748b; font-size: 12px; }
    .status { display: inline-block; margin-top: 8px; padding: 3px 12px; border-radius: 10px; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .s-paid { background: #dcfce7; color: #15803d; }
    .s-pending { background: #fef3c7; color: #b45309; }
    table.kv { width: 100%; border-collapse: collapse; margin: 18px 0; }
    table.kv td { border: 1px solid #e2e8f0; padding: 10px 12px; vertical-align: top; }
    table.kv td.k { width: 38%; color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: .4px; }
    table.kv td.v { font-weight: bold; }
    .total td { background: #f8fafc; font-size: 16px; }
    hr { border: none; border-top: 2px solid #e2e8f0; margin: 14px 0; }
    .foot { margin-top: 18px; color: #94a3b8; font-size: 11px; }
</style>
</head>
<body>
<div class="wrap">
    <div class="brand">{{ $brandName }}</div>
    <h1>Payment receipt</h1>
    <div class="muted">Tracking number {{ $order->order_number }} &middot; {{ ($order->paid_at ?? $order->created_at)?->format('d M Y, g:i A') }}</div>
    <span class="status {{ $paid ? 's-paid' : 's-pending' }}">{{ $paid ? 'Payment verified' : 'Awaiting verification' }}</span>

    <table class="kv">
        <tr><td class="k">Buyer</td><td class="v">{{ $order->buyerName() ?: '—' }}</td></tr>
        <tr><td class="k">Phone</td><td class="v">{{ $order->buyerPhone() ?: '—' }}</td></tr>
        <tr><td class="k">Email</td><td class="v">{{ $order->buyerEmail() ?: '—' }}</td></tr>
        <tr><td class="k">Course</td><td class="v">{{ $order->course?->title ?: '—' }}</td></tr>
        @if ($order->course?->duration_label)
            <tr><td class="k">Duration</td><td class="v">{{ $order->course->duration_label }}</td></tr>
        @endif
        <tr><td class="k">Order status</td><td class="v">{{ $order->status->label() }}</td></tr>
        <tr class="total"><td class="k">Amount paid</td><td class="v">{{ \App\Support\Money::format($order->total) }}</td></tr>
    </table>

    <hr>
    <div class="foot">
        This receipt confirms the payment details recorded for this order.
        @unless ($paid) Your payment is still being verified; this status updates once our team confirms it. @endunless
        Keep your tracking number to check your status any time.
    </div>
</div>
</body>
</html>
