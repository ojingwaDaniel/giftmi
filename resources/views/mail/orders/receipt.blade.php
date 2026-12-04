<h1>Thank you for your order</h1>
<p>Your payment has been confirmed. This email is your receipt for <strong>{{ $order->order_number }}</strong>.</p>
<ul>
    @foreach ($order->items as $item)
        <li>{{ $item->listing_title }} × {{ $item->quantity }} — ₦{{ number_format((float) $item->total, 2) }}</li>
    @endforeach
</ul>
<p>Items: ₦{{ number_format((float) $order->subtotal, 2) }}</p>
<p>Delivery: ₦{{ number_format((float) $order->shipping_total - (float) $order->rush_delivery_fee, 2) }}</p>
@if ((float) $order->rush_delivery_fee > 0)
    <p>Priority delivery: ₦{{ number_format((float) $order->rush_delivery_fee, 2) }}</p>
@endif
@if ($order->requested_delivery_date)
    <p>Requested arrival by: <strong>{{ $order->requested_delivery_date->format('M j, Y') }}</strong></p>
@endif
<p>Customer service: ₦{{ number_format((float) $order->service_fee, 2) }}</p>
<p><strong>Total paid: ₦{{ number_format((float) $order->total, 2) }}</strong></p>
<p><a href="{{ $receiptUrl }}">View your receipt and order updates</a></p>
