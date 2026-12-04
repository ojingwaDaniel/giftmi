<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marketplace catalog | Giftmi Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'catalog'])
        <main class="mx-auto w-full max-w-7xl min-w-0 px-5 py-10 sm:px-8 sm:py-14">
            <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Marketplace management</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4"><div><h1 class="font-serif text-4xl text-[#183E35]">All listings</h1><p class="mt-2 text-sm text-[#73776F]">Browse every seller product and service, refine by seller, category, occasion, or review status, and manage its occasion placement.</p></div><span class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#52655B]">{{ $listings->total() }} listings</span></div>
            @if (session('status'))<p role="status" class="mt-6 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ session('status') }}</p>@endif
            <form method="get" action="{{ route('admin.catalog.index') }}" class="mt-7 grid gap-3 rounded-2xl border border-[#E7E0D2] bg-white p-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto_auto] sm:p-5">
                <label class="grid gap-2 text-xs font-semibold text-[#53645D]">Category<select name="category" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-xs font-semibold text-[#53645D]">Occasion<select name="occasion" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal"><option value="">All occasions</option>@foreach ($occasions as $occasion)<option value="{{ $occasion->id }}" @selected((string) ($filters['occasion'] ?? '') === (string) $occasion->id)>{{ $occasion->name }}{{ $occasion->is_active ? '' : ' · hidden' }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-xs font-semibold text-[#53645D]">Seller<select name="seller" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal"><option value="">All sellers</option>@foreach ($sellers as $seller)<option value="{{ $seller->id }}" @selected((string) ($filters['seller'] ?? '') === (string) $seller->id)>{{ $seller->business_name }}</option>@endforeach</select></label>
                <label class="grid gap-2 text-xs font-semibold text-[#53645D]">Listing status<select name="status" class="rounded-xl border border-[#DDD7C9] bg-white px-3 py-2.5 text-sm font-normal"><option value="">All statuses</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ str($status->value)->replace('_', ' ')->headline() }}</option>@endforeach</select></label>
                <button class="self-end rounded-full bg-[#183E35] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Filter</button>
                @if ($filters)<a href="{{ route('admin.catalog.index') }}" class="self-end rounded-full border border-[#DCD6C9] px-5 py-2.5 text-center text-xs font-semibold text-[#53645D]">Clear</a>@endif
            </form>

            <section class="mt-6 grid gap-4">
                @forelse ($listings as $listing)
                    <article class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                        <div class="grid gap-4 p-5 sm:grid-cols-[6rem_minmax(0,1fr)] sm:p-6">
                            @if ($listing->image_path)<img src="{{ $listing->imageUrl() }}" alt="{{ $listing->title }}" class="aspect-square w-24 rounded-xl bg-[#F2F0E8] object-cover">@else<div class="grid aspect-square w-24 place-items-center rounded-xl bg-[#F2F0E8] text-xs text-[#89928B]">No image</div>@endif
                            <div class="min-w-0">
                                <div class="flex flex-wrap gap-2"><span class="rounded-full bg-[#EAF0E9] px-2.5 py-1 text-[10px] font-bold uppercase text-[#315C4D]">{{ $listing->type->value }}</span><span class="rounded-full bg-[#F3F1E9] px-2.5 py-1 text-[10px] font-semibold text-[#73776F]">{{ str($listing->status->value)->replace('_', ' ')->headline() }}</span></div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1"><h2 class="font-serif text-2xl text-[#183E35]">{{ $listing->title }}</h2>@if ($listing->type->value === 'product')<span class="rounded-lg border border-[#C7D7C7] bg-[#EAF2E9] px-3 py-1 text-sm font-bold text-[#315D52]">{{ $listing->stock_quantity === null ? 'Stock not set' : number_format((int) $listing->stock_quantity).' available' }}</span>@endif</div>
                                <p class="mt-1 text-sm text-[#53645D]">{{ $listing->sellerProfile?->business_name ?? 'Seller unavailable' }} <span class="text-[#89928B]">· {{ $listing->categoryRecord?->name ?? str($listing->category)->replace('-', ' ')->headline() }} · {{ $listing->currency }} {{ number_format((float) $listing->price, 2) }}</span></p>
                                <div class="mt-3 flex flex-wrap gap-2">@forelse ($listing->occasions as $occasion)<span class="rounded-full bg-[#F7F5EF] px-3 py-1.5 text-[11px] font-medium text-[#52655B]">{{ $occasion->icon }} {{ $occasion->name }}</span>@empty<span class="text-xs text-[#89928B]">No occasions assigned</span>@endforelse</div>
                            </div>
                        </div>
                        <details class="border-t border-[#EEE9DF]">
                            <summary class="cursor-pointer px-5 py-4 text-xs font-semibold text-[#315D52] sm:px-6">Manage listing occasions</summary>
                            <form method="post" action="{{ route('admin.catalog.occasions.update', $listing) }}" class="grid gap-4 px-5 pb-5 sm:px-6" data-confirm-action data-confirm-title="Update occasions for this listing?" data-confirm-message="This changes the Giftmi occasions where this listing can be discovered." data-confirm-button="Save occasion changes" data-confirm-eyebrow="Listing placement" data-confirm-icon="✳">
                                @csrf @method('PATCH')
                                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">@forelse ($occasions as $occasion)<label class="flex items-center gap-3 rounded-xl border border-[#EEE9DF] px-3 py-2.5 text-xs text-[#52655B]"><input type="checkbox" name="occasions[]" value="{{ $occasion->id }}" @checked($listing->occasions->contains('id', $occasion->id)) class="size-4 accent-[#183E35]"><span>{{ $occasion->icon }} {{ $occasion->name }}{{ $occasion->is_active ? '' : ' · hidden' }}</span></label>@empty<p class="text-sm text-[#89928B]">Create an occasion before assigning one to a listing.</p>@endforelse</div>
                                @error('occasions')<p class="text-xs text-[#A34434]">{{ $message }}</p>@enderror @error('occasions.*')<p class="text-xs text-[#A34434]">{{ $message }}</p>@enderror
                                <button class="w-fit rounded-full bg-[#183E35] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#28584D]" type="submit">Save occasions</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#D8D2C5] bg-white px-6 py-12 text-center"><h2 class="font-serif text-2xl text-[#183E35]">No listings match these filters.</h2><p class="mt-2 text-sm text-[#89928B]">Try another seller, category, occasion, or status.</p></div>
                @endforelse
            </section>
            <div class="mt-6">{{ $listings->links() }}</div>
        </main>
    </div>
</body>
</html>
