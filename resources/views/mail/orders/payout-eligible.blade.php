<h1>Your order payout is now eligible</h1>
<p>The customer confirmed delivery for order <strong>{{ $sellerOrder->order->order_number }}</strong>.</p>
<p>Eligible seller and delivery amount: <strong>₦{{ number_format((float) $sellerOrder->seller_amount, 2) }}</strong>.</p>
<p>The amount is recorded as eligible and can be paid out in accordance with Merrivanta and Paystack settlement requirements.</p>
