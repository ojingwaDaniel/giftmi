<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pricing & delivery | Giftmi Admin</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
<div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
    @include('admin.partials.sidebar', ['active' => 'pricing'])
    <main class="mx-auto w-full max-w-7xl min-w-0 px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Order economics</p><h1 class="mt-2 font-serif text-4xl text-[#183E35]">Pricing & delivery</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-[#73776F]">Set platform rates and the delivery zones shoppers can choose at checkout. Orders retain their original fee snapshot.</p>
        @if (session('status'))<p role="status" class="mt-6 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="mt-5 rounded-xl border border-[#E4D2CF] bg-[#FFF5F2] p-4 text-sm text-[#A34434]">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <section class="mt-7 rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7">
            <div class="mb-5"><p class="text-[10px] font-bold uppercase tracking-[.16em] text-[#8A7448]">Platform defaults</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Commission and service fees</h2><p class="mt-1 text-xs text-[#89928B]">Category-specific commission overrides are configured below.</p></div>
            <form method="post" action="{{ route('admin.pricing.settings') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" data-confirm-action data-confirm-title="Update platform pricing defaults?" data-confirm-message="These commission and service fee rates will apply to future orders across the marketplace. The priority delivery surcharge applies only to product orders requested within 72 hours." data-confirm-button="Save platform rates" data-confirm-eyebrow="Marketplace pricing" data-confirm-icon="₦">@csrf @method('PUT')
                @foreach ([['product_commission_rate', 'Product commission', '8'], ['service_commission_rate', 'Service commission', '15'], ['customer_service_fee_rate', 'Customer service fee', '1.5'], ['delivery_platform_margin_rate', 'Delivery margin', '15'], ['rush_delivery_surcharge_rate', 'Priority delivery surcharge', '20']] as [$key, $label, $default])
                    <label class="text-xs font-semibold text-[#53645D]">{{ $label }} (%)<input type="number" step="0.01" min="0" max="{{ $key === 'rush_delivery_surcharge_rate' ? 100 : 50 }}" name="{{ $key }}" value="{{ old($key, $settings[$key] ?? $default) }}" required class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-[#FCFBF8] px-4 py-3 text-sm font-normal text-[#242824]"></label>
                @endforeach
                <div class="sm:col-span-2 xl:col-span-4"><button class="rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Save platform rates →</button></div>
            </form>
        </section>
        <section class="mt-6 grid items-start gap-5 xl:grid-cols-[.8fr_1.2fr]">
            <form method="post" action="{{ route('admin.pricing.zones.store') }}" class="grid gap-4 rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7">@csrf<p class="text-[10px] font-bold uppercase tracking-[.16em] text-[#8A7448]">Delivery areas</p><h2 class="font-serif text-2xl text-[#183E35]">Set a state delivery fee</h2><p class="text-xs leading-5 text-[#89928B]">One flat delivery rate applies throughout the selected state. Customers still enter their city for the delivery address.</p>
                <label class="text-xs font-semibold text-[#53645D]">State<select name="state" required class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 text-sm font-normal"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state }}">{{ $state }}</option>@endforeach</select></label>
                <label class="text-xs font-semibold text-[#53645D]">Delivery fee (₦)<input type="number" name="delivery_fee" min="0" step="0.01" required class="mt-2 w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm font-normal"></label>
                <button class="w-fit rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Save state rate →</button>
            </form>
            <section class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
            <div class="border-b border-[#EEE9DF] px-5 py-4"><h2 class="font-serif text-xl text-[#183E35]">State delivery rates</h2><p class="mt-1 text-xs text-[#89928B]">One state rate is charged per seller with physical products in the order.</p></div>
            @forelse ($zones as $zone)<article class="flex items-center justify-between gap-4 border-b border-[#F0ECE4] px-5 py-4 last:border-0"><div><p class="text-sm font-semibold text-[#343A34]">{{ $zone->state }}</p><p class="mt-1 text-xs text-[#89928B]">₦{{ number_format((float) $zone->delivery_fee, 2) }} · {{ $zone->is_active ? 'Active' : 'Paused' }}</p></div><form method="post" action="{{ route('admin.pricing.zones.toggle', $zone) }}" data-confirm-action data-confirm-title="{{ $zone->is_active ? 'Pause delivery for '.$zone->state.'?' : 'Activate delivery for '.$zone->state.'?' }}" data-confirm-message="{{ $zone->is_active ? 'Customers in '.$zone->state.' will no longer be able to select this delivery area for new product orders.' : 'Customers in '.$zone->state.' will be able to select this delivery area at checkout.' }}" data-confirm-button="{{ $zone->is_active ? 'Pause delivery area' : 'Activate delivery area' }}" data-confirm-eyebrow="Delivery availability" data-confirm-icon="!">@csrf<button class="text-xs font-semibold {{ $zone->is_active ? 'text-[#A34434]' : 'text-[#315C4D]' }}" type="submit">{{ $zone->is_active ? 'Pause state' : 'Activate state' }}</button></form></article>
            @empty<p class="px-5 py-8 text-sm text-[#89928B]">No delivery zones yet. Product orders cannot be checked out until an admin adds a delivery area.</p>@endforelse
            </section>
        </section>
        <section class="mt-6 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="border-b border-[#EEE9DF] px-5 py-4"><h2 class="font-serif text-xl text-[#183E35]">Category rates</h2><p class="mt-1 text-xs text-[#89928B]">Leave commission blank to use the product or service default.</p><p class="mt-2 max-w-2xl text-xs leading-5 text-[#73776F]">The per-item delivery handling surcharge is an optional extra amount added for each physical product in a category, for example to cover bulky, fragile or special packaging. It is added to the delivery fee. Leave it at ₦0 when no extra handling is needed.</p></div>
                @forelse ($categories as $category)
                    <form method="post" action="{{ route('admin.pricing.categories.update', $category) }}" class="grid gap-3 border-b border-[#F0ECE4] px-5 py-4 last:border-0 sm:grid-cols-[minmax(0,1fr)_8rem_8rem_auto] sm:items-end" data-confirm-action data-confirm-title="Save rates for {{ $category->name }}?" data-confirm-message="The new commission and delivery handling amount will apply to future orders in this category." data-confirm-button="Save category rates" data-confirm-eyebrow="Category pricing" data-confirm-icon="₦">@csrf @method('PUT')
                        <div><p class="text-sm font-semibold text-[#343A34]">{{ $category->name }}</p><p class="mt-1 text-[10px] text-[#89928B]">{{ $category->category_type === 'service' ? 'Services' : ($category->category_type === 'product' ? 'Products' : 'Products & services') }}</p></div>
                        <label class="text-[10px] font-semibold text-[#53645D]">Commission %<input type="number" name="commission_rate" min="0" max="50" step="0.01" value="{{ $category->commission_rate }}" placeholder="Default" class="mt-1 w-full rounded-lg border border-[#DDD7C9] px-2 py-2 text-xs font-normal"></label>
                        <label class="text-[10px] font-semibold text-[#53645D]">Per-item delivery handling (₦)<input type="number" name="delivery_surcharge" min="0" step="0.01" value="{{ $category->delivery_surcharge }}" class="mt-1 w-full rounded-lg border border-[#DDD7C9] px-2 py-2 text-xs font-normal"></label>
                        <button class="rounded-full border border-[#D9B879] px-3 py-2 text-[10px] font-semibold text-[#183E35] hover:bg-[#FBF8EF]" type="submit">Save</button>
                    </form>
                @empty<p class="p-5 text-sm text-[#89928B]">Add marketplace categories first.</p>@endforelse
        </section>
    </main>
</div>
</body>
</html>
