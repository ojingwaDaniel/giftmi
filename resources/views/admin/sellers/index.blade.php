<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sellers | Giftmi Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'sellers'])
        <main class="mx-auto w-full max-w-6xl min-w-0 px-5 py-10 sm:px-8 sm:py-14">
            <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Marketplace community</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4"><div><h1 class="font-serif text-4xl text-[#183E35]">Seller directory</h1><p class="mt-2 text-sm text-[#73776F]">All seller applications and accounts, including approved and suspended sellers.</p></div><span class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#52655B]">{{ $sellerProfiles->total() }} sellers</span></div>
            @if (session('status')) <p role="status" class="mt-6 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ session('status') }}</p> @endif
            <form method="get" action="{{ route('admin.sellers.index') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-[#E7E0D2] bg-white p-4">
                <label class="grid min-w-56 flex-1 gap-2 text-xs font-semibold text-[#53645D]" for="seller-state-filter">Filter sellers by business state
                    <select id="seller-state-filter" name="state" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal text-[#343A34]">
                        <option value="">All states</option>
                        <option value="unlisted" @selected($selectedState === 'unlisted')>Location not provided</option>
                        @foreach ($states as $state)
                            <option value="{{ $state }}" @selected($selectedState === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-full bg-[#183E35] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Filter sellers</button>
                @if ($selectedState)<a class="rounded-full border border-[#DCD6C9] px-5 py-2.5 text-xs font-semibold text-[#53645D]" href="{{ route('admin.sellers.index') }}">Clear</a>@endif
            </form>
            <section class="mt-8 grid gap-4">
                @forelse ($sellerProfiles as $sellerProfile)
                    <article class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0"><p class="text-[10px] font-bold uppercase tracking-wide text-[#8A7448]">{{ str($sellerProfile->status->value)->replace('_', ' ')->headline() }}</p><h2 class="mt-1 truncate font-serif text-2xl text-[#183E35]">{{ $sellerProfile->business_name }}</h2><p class="mt-1 text-xs text-[#73776F]">{{ $sellerProfile->user->name }} · {{ $sellerProfile->user->email }}</p><p class="mt-1 text-xs font-semibold text-[#315D52]">{{ $sellerProfile->business_city ?: 'City not provided' }}{{ $sellerProfile->business_state ? ', '.$sellerProfile->business_state : ($sellerProfile->business_city ? '' : ' · State not provided') }}</p><p class="mt-1 text-xs text-[#89928B]">{{ $sellerProfile->businessCategory?->name ?? str($sellerProfile->business_category)->replace('-', ' ')->headline() }} · Joined {{ $sellerProfile->created_at->format('M j, Y') }}</p></div>
                            <a href="{{ route('admin.seller-applications.show', $sellerProfile) }}" class="rounded-full border border-[#DCD6C9] px-4 py-2.5 text-xs font-semibold text-[#183E35] hover:border-[#183E35]">View details & files →</a>
                        </div>
                        <details class="mt-4 border-t border-[#EEE9DF] pt-4">
                            <summary class="cursor-pointer text-xs font-semibold text-[#315D52]">Manage business location</summary>
                            <form method="post" action="{{ route('admin.sellers.location.update', $sellerProfile) }}" class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" data-confirm-action data-confirm-title="Update this seller’s public location?" data-confirm-message="This city and state will be visible on the seller’s public Giftmi profile and used in state-based seller search." data-confirm-button="Save business location" data-confirm-eyebrow="Seller profile" data-confirm-icon="⌖">
                                @csrf @method('PATCH')
                                <label class="grid gap-2 text-xs font-semibold text-[#53645D]" for="seller-city-{{ $sellerProfile->id }}">Business city<input id="seller-city-{{ $sellerProfile->id }}" name="business_city" value="{{ old('business_city', $sellerProfile->business_city) }}" maxlength="100" class="rounded-xl border border-[#DDD7C9] px-3 py-2.5 text-sm font-normal"></label>
                                <label class="grid gap-2 text-xs font-semibold text-[#53645D]" for="seller-state-{{ $sellerProfile->id }}">Business state<select id="seller-state-{{ $sellerProfile->id }}" name="business_state" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal"><option value="">Choose state</option>@foreach ($states as $state)<option value="{{ $state }}" @selected(old('business_state', $sellerProfile->business_state) === $state)>{{ $state }}</option>@endforeach</select></label>
                                <button class="rounded-full border border-[#D9B879] px-4 py-2.5 text-xs font-semibold text-[#183E35] hover:bg-[#FBF8EF]" type="submit">Save location</button>
                                @error('business_city')<p class="text-xs text-[#A34434] sm:col-span-3">{{ $message }}</p>@enderror
                                @error('business_state')<p class="text-xs text-[#A34434] sm:col-span-3">{{ $message }}</p>@enderror
                            </form>
                        </details>
                        <details class="mt-5 border-t border-[#EEE9DF] pt-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-[#183E35]">
                                <span>Products & services <span class="ml-1 rounded-full bg-[#F3F1E9] px-2 py-1 text-xs text-[#73776F]">{{ $sellerProfile->listings_count }}</span></span>
                                <span class="text-xs font-medium text-[#8A7448]">View listings ↓</span>
                            </summary>
                            <div class="mt-4 grid gap-3">
                                @forelse ($sellerProfile->listings as $listing)
                                    <article class="grid gap-4 rounded-xl border border-[#EEE9DF] bg-[#FCFBF8] p-4 sm:grid-cols-[5rem_minmax(0,1fr)]">
                                        @if ($listing->image_path)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($listing->image_path) }}" alt="{{ $listing->title }}" class="aspect-square w-20 rounded-lg bg-white object-cover">
                                        @else
                                            <div class="grid aspect-square w-20 place-items-center rounded-lg bg-[#F1EFE8] text-[10px] font-semibold uppercase tracking-wide text-[#89928B]">No image</div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-full bg-[#EAF0E9] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[#315C4D]">{{ $listing->type->value }}</span>
                                                <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-[#73776F]">{{ str($listing->status->value)->replace('_', ' ')->headline() }}</span>
                                            </div>
                                            <h3 class="mt-2 font-serif text-lg text-[#183E35]">{{ $listing->title }}</h3>
                                            <p class="mt-1 text-sm font-semibold text-[#343A34]">{{ $listing->currency }} {{ number_format((float) $listing->price, 2) }} <span class="font-normal text-[#89928B]">· {{ $listing->categoryRecord?->name ?? str($listing->category)->replace('-', ' ')->headline() }}</span></p>
                                            <p class="mt-2 whitespace-pre-line text-xs leading-5 text-[#73776F]">{{ $listing->description }}</p>
                                            @if ($listing->type->value === 'product')
                                                <p class="mt-2 text-[11px] text-[#89928B]">{{ $listing->sku ? 'SKU '.$listing->sku.' · ' : '' }}{{ $listing->stock_quantity === null ? 'Stock not specified' : $listing->stock_quantity.' in stock' }}</p>
                                            @else
                                                <p class="mt-2 text-[11px] text-[#89928B]">{{ $listing->duration_minutes ? $listing->duration_minutes.' minutes · ' : '' }}{{ $listing->service_location ?: 'Location not specified' }}</p>
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <p class="rounded-xl bg-[#FCFBF8] px-4 py-5 text-sm text-[#89928B]">This seller hasn’t added any products or services yet.</p>
                                @endforelse
                            </div>
                        </details>
                        @if ($sellerProfile->status->value === 'approved')
                            <details class="mt-4 border-t border-[#EEE9DF] pt-4"><summary class="cursor-pointer text-xs font-semibold text-[#A34434]">Suspend seller</summary><form class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end" method="post" action="{{ route('admin.sellers.suspend', $sellerProfile) }}" data-confirm-action data-confirm-title="Suspend this seller?" data-confirm-message="{{ $sellerProfile->business_name }} and its listings will be suspended from the marketplace. The reason entered below will be recorded." data-confirm-button="Suspend seller" data-confirm-eyebrow="Seller account change" data-confirm-icon="!">@csrf<label class="grid flex-1 gap-2 text-xs font-semibold" for="suspend-{{ $sellerProfile->id }}">Reason<textarea id="suspend-{{ $sellerProfile->id }}" class="min-h-16 rounded-xl border border-[#DDD7C9] px-3 py-2 text-sm font-normal" name="review_notes" required maxlength="1000" placeholder="Tell the seller why their account is being suspended."></textarea></label><button class="rounded-full bg-[#A34434] px-4 py-3 text-xs font-semibold text-white hover:bg-[#82372D]" type="submit">Confirm suspension</button></form></details>
                        @elseif ($sellerProfile->status->value === 'suspended')
                            <form class="mt-4 border-t border-[#EEE9DF] pt-4" method="post" action="{{ route('admin.sellers.reinstate', $sellerProfile) }}" data-confirm-action data-confirm-title="Reinstate this seller?" data-confirm-message="This restores approved seller access for {{ $sellerProfile->business_name }} and makes its eligible listings visible again." data-confirm-button="Reinstate seller" data-confirm-eyebrow="Seller account change" data-confirm-icon="✓">@csrf<button class="rounded-full bg-[#183E35] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Reinstate seller</button></form>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#D8D2C5] bg-white px-6 py-12 text-center"><h2 class="font-serif text-2xl text-[#183E35]">No seller profiles yet.</h2><p class="mt-2 text-sm text-[#89928B]">New applications will appear in the directory.</p></div>
                @endforelse
            </section>
            <div class="mt-5">{{ $sellerProfiles->links() }}</div>
        </main>
    </div>
</body>
</html>
