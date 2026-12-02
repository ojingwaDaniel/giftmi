<h1>Your order has a delivery update</h1>
<p>Order <strong>{{ $sellerOrder->order->order_number }}</strong> from {{ $sellerOrder->sellerProfile->business_name }} is now <strong>{{ str($sellerOrder->status)->replace('_', ' ')->headline() }}</strong>.</p>
@if ($sellerOrder->status === 'delivered')
    <p>If your order has arrived, sign in to confirm delivery. Your confirmation releases the seller's payout eligibility.</p>
@endif
<p>Delivery date: {{ $sellerOrder->delivery_due_at?->format('M j, Y') }}</p>
