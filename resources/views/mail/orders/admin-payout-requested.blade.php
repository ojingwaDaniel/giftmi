<h1>New seller payout request</h1>
<p>{{ $payoutRequest->sellerProfile?->business_name ?? 'A seller' }} has requested a payout of ₦{{ number_format((float) $payoutRequest->amount, 2) }}.</p>
<p>Seller: {{ $payoutRequest->sellerProfile?->user?->name }} ({{ $payoutRequest->sellerProfile?->user?->email }})</p>
<p>Reference: {{ $payoutRequest->paystack_reference }}</p>
<p>Review the request in the Giftmi admin payout workspace.</p>
