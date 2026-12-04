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
                        @if ($hasProducts)<div class="grid gap-4 sm:col-span-2 sm:grid-cols-2"><label class="text-xs font-semibold text-[#53645D]">Gift recipient name<input id="recipient-name" name="recipient_name" value="{{ old('recipient_name', $customer->name) }}" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm" autocomplete="name"></label><label class="text-xs font-semibold text-[#53645D]">Recipient phone<input id="recipient-phone" name="recipient_phone" value="{{ old('recipient_phone', $customer->phone) }}" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm" autocomplete="tel"></label><label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Recipient email <span class="font-normal text-[#89928B]">(optional)</span><input id="recipient-email" name="recipient_email" type="email" value="{{ old('recipient_email') }}" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm"></label><label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Delivery instructions <span class="font-normal text-[#89928B]">(optional)</span><textarea name="delivery_instructions" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm" rows="2">{{ old('delivery_instructions') }}</textarea></label><label class="flex items-center gap-2 text-xs font-semibold text-[#53645D] sm:col-span-2"><input type="checkbox" name="is_anonymous_gift" value="1" @checked(old('is_anonymous_gift'))> Keep me anonymous to the recipient</label></div>@endif
                        @if ($hasProducts)
                            <label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Street address<input name="address_line_1" value="{{ old('address_line_1', $customer->address_line_1) }}" required autocomplete="address-line1" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                            <label class="text-xs font-semibold text-[#53645D] sm:col-span-2">Apartment, suite or landmark <span class="font-normal text-[#89928B]">(optional)</span><input name="address_line_2" value="{{ old('address_line_2', $customer->address_line_2) }}" autocomplete="address-line2" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        @endif
                        <label class="text-xs font-semibold text-[#53645D]">City<input name="city" value="{{ old('city', $customer->city) }}" required autocomplete="address-level2" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        <label class="text-xs font-semibold text-[#53645D]">State<select id="delivery-state" name="state" required autocomplete="address-level1" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state }}" @selected(old('state', $customer->state) === $state)>{{ $state }}</option>@endforeach</select></label>
                        <label class="text-xs font-semibold text-[#53645D]">Postcode <span class="font-normal text-[#89928B]">(optional)</span><input name="postal_code" value="{{ old('postal_code', $customer->postal_code) }}" autocomplete="postal-code" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"></label>
                        @if ($hasProducts)
                            <label class="text-xs font-semibold text-[#53645D]">Delivery method<select id="delivery-method" name="delivery_method" required class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm">@foreach($deliveryMethods as $method)<option value="{{ $method }}" @selected(old('delivery_method', 'seller') === $method)>{{ ['seller'=>'Seller-managed delivery','pickup'=>'Customer pickup','shipbubble'=>'Shipbubble courier'][$method] ?? $method }}</option>@endforeach</select></label>
                            <label id="delivery-zone-wrap" class="text-xs font-semibold text-[#53645D]">State delivery fee<select id="delivery-zone" name="delivery_zone_id" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10"><option value="" data-fee="0">Choose your state</option>@foreach ($zones as $zone)<option value="{{ $zone->id }}" data-state="{{ $zone->state }}" data-fee="{{ $zone->delivery_fee }}" @selected(old('delivery_zone_id', $selectedZone?->id) == $zone->id)>{{ $zone->state }} · ₦{{ number_format((float) $zone->delivery_fee, 2) }}</option>@endforeach</select></label>
                            <p id="delivery-zone-message" class="self-end rounded-xl px-3 py-2 text-xs leading-5 text-[#89928B]">Delivery fees are state-based; the city above is kept for the courier address.</p>
                            <div id="courier-quote-box" class="hidden rounded-2xl border border-[#E7E0D2] bg-[#F7F5EF] p-4 sm:col-span-2"><button id="get-courier-quotes" type="button" class="rounded-full border border-[#D9B879] bg-white px-4 py-2.5 text-sm font-semibold">Get live courier options</button><p id="courier-quote-message" class="mt-2 text-xs text-[#73776F]" role="status"></p><div id="courier-options" class="mt-3 grid gap-3"></div></div>
                        @endif
                    </div>
                </div>
                <section class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7" aria-labelledby="requested-date-heading">
                    <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">02 · Delivery timing</p>
                    <h2 id="requested-date-heading" class="mt-1 font-serif text-2xl text-[#183E35]">When should it arrive?</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#73776F]">Choose the latest day you need your gift to arrive. @if ($hasProducts) Product orders need at least 48 hours; requests within 72 hours include a priority fee. @endif @if ($hasServices) Services need at least 5 days. @if ($hasProducts) For mixed orders, the 5-day service window applies to the whole order. @endif @endif</p>
                    <label for="requested-delivery-date" class="mt-5 block text-xs font-semibold text-[#53645D]">Latest requested arrival date
                        <input id="requested-delivery-date" name="requested_delivery_date" type="date" required min="{{ $earliestDeliveryDate }}" max="{{ $latestSelectableDate }}" value="{{ $requestedDeliveryDate }}" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm text-[#242824] outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10 sm:max-w-sm">
                    </label>
                    <p id="rush-delivery-message" class="mt-3 text-xs leading-5 text-[#73776F]" aria-live="polite">{{ (float) $quote['rush_delivery_fee'] > 0 ? 'Priority delivery selected. The extra fee is shown in your order total.' : 'Choose a date within 72 hours for priority delivery.' }}</p>
                </section>
                <div class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">03 · Payment</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Pay securely</h2><p class="mt-2 text-sm leading-6 text-[#73776F]">Your payment is processed securely by Paystack. Giftmi never stores your card details.</p><div class="mt-4 flex items-center gap-3 rounded-xl bg-[#F6F4ED] px-4 py-3 text-sm font-semibold text-[#183E35]"><span class="grid size-5 place-items-center rounded-full border border-[#B7C9B8] bg-white text-xs">✓</span> Paystack · Cards, bank transfer and more</div></div>
            </section>
            <aside class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-6 lg:sticky lg:top-6">
                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Your order</p><div class="mt-4 space-y-3 border-b border-[#EEE9DF] pb-4">@foreach ($items as $item)<div class="flex justify-between gap-3 text-sm"><span class="min-w-0 truncate text-[#73776F]">{{ $item['listing']->title }} <span class="text-xs">× {{ $item['quantity'] }}</span></span><span class="shrink-0 font-semibold">₦{{ number_format((float) $item['listing']->price * $item['quantity'], 2) }}</span></div>@endforeach</div>
                <dl class="mt-4 space-y-3 text-sm"><div class="flex justify-between"><dt class="text-[#73776F]">Items subtotal</dt><dd class="font-semibold">₦{{ number_format($quote['subtotal'], 2) }}</dd></div><div class="flex justify-between"><dt class="text-[#73776F]">Delivery</dt><dd class="font-semibold" id="checkout-delivery-base">₦{{ number_format($quote['base_shipping'] + max(0, $quote['shipping'] - $quote['base_shipping'] - $quote['rush_delivery_fee']), 2) }}</dd></div><div id="checkout-rush-row" class="flex justify-between {{ (float) $quote['rush_delivery_fee'] > 0 ? '' : 'hidden' }}"><dt class="text-[#73776F]">Priority delivery</dt><dd class="font-semibold" id="checkout-rush-fee">₦{{ number_format($quote['rush_delivery_fee'], 2) }}</dd></div><div class="flex justify-between"><dt class="text-[#73776F]">Customer service</dt><dd class="font-semibold">₦{{ number_format($quote['service_fee'], 2) }}</dd></div></dl>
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
            const state = document.getElementById('delivery-state');
            const method = document.getElementById('delivery-method');
            const dateInput = document.getElementById('requested-delivery-date');
            const sellerCount = {{ $items->filter(fn ($item) => $item['listing']->type === \App\MarketplaceListingType::Product)->pluck('listing.seller_profile_id')->unique()->count() }};
            const fixedSurcharges = {{ max(0, $quote['shipping'] - $quote['base_shipping'] - $quote['rush_delivery_fee']) }};
            const subtotal = {{ $quote['subtotal'] }};
            const serviceFee = {{ $quote['service_fee'] }};
            const rushRate = {{ $quote['rush_delivery_rate'] }};
            const canRush = {{ $hasProducts && ! $hasServices ? 'true' : 'false' }};
            const quoteUrl = @json($logisticsQuoteUrl);
            const format = (value) => new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(value);
            const updateCourierTotal = () => {
                const selectedShipping = [...document.querySelectorAll('#courier-options select')].reduce((sum, select) => sum + Number(select.selectedOptions[0]?.dataset.amount || 0), 0);
                const selectedDay = dateInput?.value ? new Date(`${dateInput.value}T23:59:59`) : null;
                const rush = canRush && selectedShipping > 0 && selectedDay && selectedDay < new Date(Date.now() + 72 * 60 * 60 * 1000)
                    ? Math.round(selectedShipping * rushRate) / 100 : 0;
                document.getElementById('checkout-delivery-base').textContent = format(selectedShipping);
                document.getElementById('checkout-rush-fee').textContent = format(rush);
                document.getElementById('checkout-rush-row').classList.toggle('hidden', rush <= 0);
                document.getElementById('checkout-total').textContent = format(subtotal + selectedShipping + rush + serviceFee);
            };
            const updateDeliveryAmount = () => {
                const perSellerFee = Number(zone?.selectedOptions[0]?.dataset.fee || 0);
                const base = perSellerFee * sellerCount + fixedSurcharges;
                const selectedDay = dateInput?.value ? new Date(`${dateInput.value}T23:59:59`) : null;
                const rush = canRush && selectedDay && selectedDay < new Date(Date.now() + 72 * 60 * 60 * 1000)
                    ? Math.round(perSellerFee * sellerCount * rushRate) / 100
                    : 0;
                document.getElementById('checkout-delivery-base').textContent = format(base);
                document.getElementById('checkout-rush-fee').textContent = format(rush);
                document.getElementById('checkout-rush-row').classList.toggle('hidden', rush <= 0);
                document.getElementById('checkout-total').textContent = format(subtotal + base + rush + serviceFee);
                document.getElementById('rush-delivery-message').textContent = rush > 0
                    ? `Priority delivery selected. A ${rushRate}% surcharge on delivery is included in your total.`
                    : (canRush ? 'Choose a date within 72 hours for priority delivery. Standard product delivery is planned at least 72 hours ahead.' : 'No priority fee applies. This delivery date respects the minimum preparation time for your items.');
            };
            const filterZonesForState = () => {
                if (!zone || !state) return;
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
            const setMethod = () => {
                const courier = method?.value === 'shipbubble';
                const pickup = method?.value === 'pickup';
                document.getElementById('delivery-zone-wrap')?.classList.toggle('hidden', courier || pickup);
                document.getElementById('courier-quote-box')?.classList.toggle('hidden', !courier);
                if (zone) zone.required = !courier && !pickup;
                if (courier || pickup) {
                    document.getElementById('checkout-delivery-base').textContent = format(0);
                    document.getElementById('checkout-rush-row').classList.add('hidden');
                    if (pickup) document.getElementById('checkout-total').textContent = format(subtotal + serviceFee);
                    if (courier) updateCourierTotal();
                } else updateDeliveryAmount();
            };
            const quoteButton = document.getElementById('get-courier-quotes');
            quoteButton?.addEventListener('click', async () => {
                const message = document.getElementById('courier-quote-message');
                const options = document.getElementById('courier-options');
                const form = quoteButton.closest('form');
                const value = (name) => form.querySelector(`[name="${name}"]`)?.value ?? '';
                message.textContent = 'Checking Shipbubble courier rates…'; options.replaceChildren();
                quoteButton.disabled = true;
                try {
                    const response = await fetch(quoteUrl, {method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value}, body:JSON.stringify({recipient_name:value('recipient_name'),recipient_phone:value('recipient_phone'),recipient_email:value('recipient_email'),address:value('address_line_1') + (value('address_line_2') ? ', '+value('address_line_2') : ''),city:value('city'),state:value('state'),postal_code:value('postal_code'),requested_delivery_date:value('requested_delivery_date')})});
                    const data = await response.json(); if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Could not retrieve courier options.');
                    let total = 0; let count = 0;
                    data.groups.forEach((group) => { const section = document.createElement('fieldset'); section.className='rounded-xl border border-[#E7E0D2] bg-white p-3'; const legend=document.createElement('legend'); legend.textContent=group.seller; legend.className='px-1 text-sm font-semibold'; section.append(legend); if(group.error){const p=document.createElement('p');p.className='text-xs text-[#A34434]';p.textContent=group.error;section.append(p);} else {const select=document.createElement('select');select.name='logistics_quote_ids[]';select.required=true;select.className='w-full rounded-xl border border-[#DDD7C9] p-3 text-sm';group.options.forEach((choice,index)=>{const opt=document.createElement('option');opt.value=choice.id;opt.textContent=`${choice.courier} · ${format(choice.amount)}${choice.eta ? ' · '+choice.eta : ''}`;opt.dataset.amount=choice.amount;select.append(opt);if(index===0)total+=Number(choice.amount);});select.addEventListener('change',updateCourierTotal);section.append(select);total+=0;count++;}options.append(section);});
                    message.textContent = count ? `Quotes expire in ${data.expires_in_minutes} minutes. Delivery is charged once per seller shipment.` : 'No eligible courier options are available. Choose seller delivery or pickup.';
                    if(count) updateCourierTotal();
                } catch(error) { message.textContent=error.message; }
                finally { quoteButton.disabled=false; }
            });
            zone?.addEventListener('change', updateDeliveryAmount);
            method?.addEventListener('change', setMethod);
            dateInput?.addEventListener('change', () => method?.value === 'shipbubble' ? updateCourierTotal() : updateDeliveryAmount());
            state?.addEventListener('change', filterZonesForState);
            if (zone && state) filterZonesForState(); else updateDeliveryAmount();
            setMethod();
        })();
    </script>
</body>
</html>
