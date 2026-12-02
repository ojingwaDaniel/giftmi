<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Meet independent makers and explore thoughtful gifts and experiences on Merrivanta.">
    <title>Our makers | Merrivanta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <header class="border-b border-[#E7E0D2] bg-white/85">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
            <a href="{{ route('home') }}" class="font-serif text-xl font-semibold tracking-tight text-[#183E35]">Merrivanta</a>
            <nav class="flex items-center gap-3 text-sm font-medium text-[#53645D]" aria-label="Main navigation">
                <a href="{{ route('home') }}" class="rounded-full px-4 py-2 transition hover:bg-[#F2EEDF]">Marketplace</a>
                <a href="{{ route('cart.index') }}" class="rounded-full border border-[#D9B879] px-4 py-2 text-[#183E35] transition hover:bg-[#F2EEDF]">Your bag →</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-5 pb-16 pt-12 sm:px-8 sm:pt-16">
        <div class="flex flex-wrap items-end justify-between gap-6 border-b border-[#E7E0D2] pb-8">
            <div class="max-w-2xl">
                <p class="text-[10px] font-bold uppercase tracking-[.22em] text-[#8A7448]">Independent makers, thoughtfully found</p>
                <h1 class="mt-3 font-serif text-4xl leading-tight tracking-tight text-[#183E35] sm:text-6xl">Meet our sellers</h1>
                <p class="mt-4 max-w-xl text-sm leading-7 text-[#69736C] sm:text-base">Get to know the small businesses behind the gifts. Explore their collections and follow the makers you love.</p>
            </div>
            <p class="pb-1 text-sm text-[#7B827B]">{{ $sellers->total() }} {{ \Illuminate\Support\Str::plural('maker', $sellers->total()) }}</p>
        </div>

        @if ($sellers->isNotEmpty())
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($sellers as $seller)
                    <article class="group overflow-hidden rounded-3xl border border-[#E7E0D2] bg-white transition duration-300 hover:-translate-y-1 hover:border-[#D9B879] hover:shadow-[0_20px_60px_-36px_rgba(24,62,53,.38)]">
                        <a href="{{ route('marketplace.sellers.show', $seller) }}" class="block p-6 sm:p-7">
                            <div class="flex items-center gap-4">
                                @if ($seller->business_logo_path)
                                    <img src="{{ route('marketplace.sellers.asset', [$seller, 'logo']) }}" alt="{{ $seller->business_name }} business logo" class="size-16 shrink-0 rounded-2xl border border-[#E7E0D2] bg-[#FAF7EF] object-contain p-1.5" loading="lazy">
                                @else
                                    <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-[#183E35] font-serif text-3xl text-[#D9B879]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($seller->business_name, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-[.16em] text-[#8A7448]">{{ $seller->businessCategory?->name ?? 'Independent maker' }}</p>
                                    <h2 class="mt-1 truncate font-serif text-2xl text-[#183E35] group-hover:text-[#315D52]">{{ $seller->business_name }}</h2>
                                    <p class="mt-1 text-xs text-[#7B827B]">{{ $seller->listings_count }} {{ \Illuminate\Support\Str::plural('offering', $seller->listings_count) }}</p>
                                </div>
                            </div>
                            <p class="mt-5 line-clamp-3 min-h-[4.5rem] text-sm leading-6 text-[#69736C]">{{ $seller->business_description ?: 'Discover thoughtful products and experiences from this independent maker.' }}</p>
                            <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#183E35]">Explore the collection <span aria-hidden="true" class="transition group-hover:translate-x-1">→</span></span>
                        </a>
                    </article>
                @endforeach
            </div>
            <div class="mt-9">{{ $sellers->links() }}</div>
        @else
            <section class="mt-10 rounded-3xl border border-dashed border-[#D8D2C5] bg-white/70 px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F2EEDF] font-serif text-2xl text-[#8A7448]" aria-hidden="true">✦</span>
                <h2 class="mt-4 font-serif text-2xl text-[#183E35]">Our maker community is growing.</h2>
                <p class="mt-2 text-sm text-[#73776F]">Approved seller collections will appear here.</p>
            </section>
        @endif
    </main>
</body>
</html>
