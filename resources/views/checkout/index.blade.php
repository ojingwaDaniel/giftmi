<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ $csrfToken }}">
    <title>Secure checkout | Giftmi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <header class="border-b border-[#E7E0D2] bg-white/70">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5 sm:px-8">
            <a href="{{ route('home') }}" class="inline-flex items-center rounded-xl border border-[#E7E0D2] bg-white px-3 py-2 shadow-sm transition hover:border-[#D9B879]" aria-label="Giftmi home"><img src="{{ asset('images/giftmi-wordmark.svg') }}" alt="Giftmi" class="h-9 w-[11.5rem] object-contain object-left"></a>
            <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-[#315D52]">← Back to bag</a>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-5 py-9 sm:px-8 sm:py-14">
        <div class="mb-8"><p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#8A7448]">A thoughtful choice</p><h1 class="mt-2 font-serif text-4xl tracking-tight text-[#183E35] sm:text-5xl">Delivery & payment</h1><p class="mt-3 max-w-xl text-sm leading-6 text-[#73776F]">Add your delivery details and review the full total before paying securely with Paystack.</p></div>
        @if ($statusMessage)<p role="status" class="mb-5 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ $statusMessage }}</p>@endif
        @if ($errors->any())<div class="mb-5 rounded-xl border border-[#E4D2CF] bg-[#FFF5F2] px-4 py-3 text-sm text-[#A34434]"><p class="font-semibold">Please check the details below.</p><ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('checkout.place') }}" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-8" data-confirm-action data-confirm-title="Continue to secure payment?" data-confirm-message="Review the items, delivery address and total on this page. You’ll be redirected to Paystack to authorize payment; your order is confirmed only after Paystack completes it." data-confirm-button="Continue to Paystack" data-confirm-eyebrow="Order payment" data-confirm-icon="₦">
            @csrf
            <section class="space-y-5">
                <div class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7">
                    <div class="mb-5"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">01 · Your details</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Where should we reach you?</h2></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Phone number<input name="phone" value="{{ old('phone', $customer->phone) }}" required autocomplete="tel" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        @if ($hasProducts)
                            <label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Street address<input name="address_line_1" value="{{ old('address_line_1', $customer->address_line_1) }}" required autocomplete="address-line1" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                            <label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Apartment, suite or landmark <span class="font-normal text-[#89928B]">(optional)</span><input name="address_line_2" value="{{ old('address_line_2', $customer->address_line_2) }}" autocomplete="address-line2" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        @endif
                        <label class="text-xs font-semibold text-[#53645D]">City<input name="city" value="{{ old('city', $customer->city) }}" required autocomplete="address-level2" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        <label class="text-xs font-semibold text-[#53645D]">State<select id="delivery-state" name="state" required autocomplete="address-level1" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state }}" @selected(old('state', $customer->state) === $state)>{{ $state }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[#53645D]">Postcode <span class="font-normal text-[#89928B]">(optional)</span><input name="postal_code" value="{{ old('postal_code', $customer->postal_code) }}" autocomplete="postal-code" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        @if ($hasProducts)
                            <label class="text-xs font-semibold text-[#53645D]">State delivery fee<select id="delivery-zone" name="delivery_zone_id" required class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"><option value="" data-fee="0">Choose your state</option>@foreach ($zones as $zone)<option value="{{ $zone->id }}" data-state="{{ $zone->state }}" data-fee="{{ $zone->delivery_fee }}" @selected(old('delivery_zone_id', $selectedZone?->id) == $zone->id)>{{ $zone->state }} · ₦{{ number_format((float) $zone->delivery_fee, 2) }}</option>@endforeach</select></label>
                            <p id="delivery-zone-message" class="self-end rounded-xl px-3 py-2 text-xs leading-5 text-[#89928B]">Delivery fees are state-based; the city above is kept for the courier address.</p>
                        @endif
                    </div>
                </div>
                <div class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">02 · Payment</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Pay securely</h2><p class="mt-2 text-sm leading-6 text-[#73776F]">Your payment is processed securely by Paystack. Giftmi never stores your card details.</p><div class="mt-4 flex items-center gap-3 rounded-xl bg-[#F6F4ED] px-4 py-3 text-sm font-semibold text-[#183E35]"><span class="grid size-5 place-items-center rounded-full border border-[#B7C9B8] bg-white text-xs">✓</span> Paystack · Cards, bank transfer and more</div></div>
            </section>
            <aside class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-6 lg:sticky lg:top-6">
                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Your order</p><div class="mt-4 space-y-3 border-b border-[#EEE9DF] pb-4">@foreach ($items as $item)<div class="flex justify-between gap-3 text-sm"><span class="min-w-0 truncate text-[#73776F]">{{ $item['listing']->title }} <span class="text-xs">× {{ $item['quantity'] }}</span></span><span class="shrink-0 font-semibold">₦{{ number_format((float) $item['listing']->price * $item['quantity'], 2) }}</span></div>@endforeach</div>
                <dl class="mt-4 space-y-3 text-sm"><div class="flex justify-between"><dt class="text-[#73776F]">Items subtotal</dt><dd class="font-semibold">₦{{ number_format($quote['subtotal'], 2) }}</dd></div><div class="flex justify-between"><dt class="text-[#73776F]">Delivery</dt><dd class="font-semibold" id="checkout-delivery">₦{{ number_format($quote['shipping'], 2) }}</dd></div><div class="flex justify-between"><dt class="text-[#73776F]">Customer service</dt><dd class="font-semibold">₦{{ number_format($quote['service_fee'], 2) }}</dd></div></dl>
                <div class="mt-4 flex justify-between border-t border-[#EEE9DF] pt-4 text-base"><span class="font-semibold">Total</span><span id="checkout-total" class="font-bold text-[#183E35]">₦{{ number_format($quote['total'], 2) }}</span></div>
                @if ($hasProducts && $zones->isEmpty())<p class="mt-4 rounded-xl bg-[#FFF5F2] p-3 text-xs leading-5 text-[#A34434]">Delivery zones are not configured yet. Please try again later.</p>@endif
                @if (!config('services.paystack.secret_key'))<p class="mt-4 rounded-xl bg-[#FFF5F2] p-3 text-xs leading-5 text-[#A34434]">Payments are not configured yet. Add PAYSTACK_SECRET_KEY to your .env file.</p>@endif
                <button type="submit" @disabled(($hasProducts && $zones->isEmpty()) || !config('services.paystack.secret_key')) class="mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-[#183E35] px-5 py-3.5 text-sm font-semibold text-white shadow-[0_8px_22px_-12px_rgba(24,62,53,.8)] transition hover:bg-[#28584D] disabled:cursor-not-allowed disabled:opacity-45">Continue to Paystack <span aria-hidden="true">→</span></button><p class="mt-3 text-center text-[10px] leading-4 text-[#89928B]">By paying, you agree to purchase the items listed above.</p>
            </aside>
        </form>
    </main>
    <script>
        (() => {
            const zone = document.getElementById('delivery-zone');
            if (!zone) return;
            const state = document.getElementById('delivery-state');
            const sellerCount = {{ $items->filter(fn ($item) => $item['listing']->type === \App\MarketplaceListingType::Product)->pluck('listing.seller_profile_id')->unique()->count() }};
            const fixedSurcharges = {{ max(0, $quote['shipping'] - (($selectedZone?->delivery_fee ?? 0) * $items->filter(fn ($item) => $item['listing']->type === \App\MarketplaceListingType::Product)->pluck('listing.seller_profile_id')->unique()->count())) }};
            const subtotal = {{ $quote['subtotal'] }};
            const serviceFee = {{ $quote['service_fee'] }};
            const format = (value) => new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(value);
            const updateDeliveryAmount = () => {
                const fee = Number(zone.selectedOptions[0]?.dataset.fee || 0) * sellerCount + fixedSurcharges;
                document.getElementById('checkout-delivery').textContent = format(fee);
                document.getElementById('checkout-total').textContent = format(subtotal + fee + serviceFee);
            };
            const filterZonesForState = () => {
                let firstMatchingZone = null;
                [...zone.options].forEach((option, index) => {
                    const matchesState = index === 0 || option.dataset.state === state.value;
                    option.hidden = !matchesState;
                    if (index > 0 && matchesState && !firstMatchingZone) firstMatchingZone = option;
                });
                if (zone.selectedOptions[0]?.dataset.state !== state.value) {
                    zone.value = firstMatchingZone?.value || '';
                }
                const message = document.getElementById('delivery-zone-message');
                const deliveryUnavailable = !firstMatchingZone;
                message.textContent = firstMatchingZone
                    ? 'Delivery fees are state-based; the city above is kept for the courier address.'
                    : 'Delivery is not available in this state yet.';
                message.classList.toggle('bg-[#FFF5F2]', deliveryUnavailable);
                message.classList.toggle('text-[#A34434]', deliveryUnavailable);
                message.classList.toggle('text-[#89928B]', !deliveryUnavailable);
                updateDeliveryAmount();
            };
            zone.addEventListener('change', updateDeliveryAmount);
            state.addEventListener('change', filterZonesForState);
            filterZonesForState();
        })();
    </script>
</body>
</html>
