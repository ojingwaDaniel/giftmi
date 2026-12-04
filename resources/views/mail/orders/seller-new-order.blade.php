<h1>A new paid order is ready</h1>
<p>Order <strong>{{ $sellerOrder->order->order_number }}</strong> has been paid. Please deliver this order by {{ $sellerOrder->delivery_due_at?->format('M j, Y') }}.</p>
@if ($sellerOrder->order->requested_delivery_date)
    <p>The customer requested arrival by <strong>{{ $sellerOrder->order->requested_delivery_date->format('M j, Y') }}</strong>{{ (float) $sellerOrder->order->rush_delivery_fee > 0 ? ' and selected priority delivery.' : '.' }}</p>
@endif
<ul>
    @foreach ($sellerOrder->items as $item)
        <li>{{ $item->listing_title }} × {{ $item->quantity }} — ₦{{ number_format((float) $item->total, 2) }}</li>
    @endforeach
</ul>
<p>Delivery address: {{ $sellerOrder->order->delivery_address }}, {{ $sellerOrder->order->delivery_city }}, {{ $sellerOrder->order->delivery_state }}.</p>
<p>Item earnings: ₦{{ number_format((float) $sellerOrder->item_subtotal - (float) $sellerOrder->commission_amount, 2) }}</p>
<p>Delivery fee to you: ₦{{ number_format((float) $sellerOrder->delivery_amount, 2) }}</p>
<p>Your payout remains held until you mark delivery complete and the customer confirms receipt.</p>
