<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | Giftmi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <main class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden min-h-screen overflow-hidden bg-[#183E35] px-12 py-10 text-[#FAF7EF] lg:flex lg:flex-col lg:justify-between xl:px-20 xl:py-14">
            <div class="pointer-events-none absolute -right-40 -top-36 size-[34rem] rounded-full border border-[#D9B879]/15"></div>
            <div class="pointer-events-none absolute -right-16 -top-12 size-[25rem] rounded-full border border-[#D9B879]/20"></div>
            <div class="pointer-events-none absolute -bottom-72 -left-40 size-[36rem] rounded-full bg-[#D9B879]/[0.06] blur-3xl"></div>

            <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center rounded-xl bg-[#FAF7EF] px-3 py-2" aria-label="Giftmi home">
                <img src="{{ asset('images/giftmi-wordmark.svg') }}" alt="Giftmi — Make Every Moment Giftable" class="h-14 w-auto object-contain">
            </a>

            <div class="relative z-10 max-w-xl py-16">
                <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.24em] text-[#D9B879]"><span class="h-px w-9 bg-[#D9B879]"></span> Made for meaningful moments</p>
                <h1 class="mt-7 font-serif text-5xl leading-[1.08] tracking-[-0.035em] xl:text-6xl">A little more thought.<br><span class="font-normal italic text-[#D9B879]">A lot more meaning.</span></h1>
                <p class="mt-6 max-w-md text-base leading-8 text-[#FAF7EF]/75">Meet independent Nigerian makers and find the kind of gift that makes someone feel truly seen.</p>
                <div class="mt-12 flex items-center gap-4 border-t border-white/15 pt-6 text-sm text-[#FAF7EF]/80">
                    <span class="grid size-11 place-items-center rounded-full border border-[#D9B879]/50 text-lg text-[#D9B879]">✦</span>
                    <span>Thoughtfully found.<br><span class="text-[#D9B879]">Joyfully given.</span></span>
                </div>
            </div>

            <p class="relative z-10 text-xs tracking-wide text-[#FAF7EF]/55">A marketplace for the moments that matter.</p>
        </aside>

        <section class="flex min-h-screen flex-col px-5 py-6 sm:px-10 lg:px-12 xl:px-20">
            <a href="{{ route('home') }}" class="mx-auto inline-flex w-fit items-center rounded-xl border border-[#E7E0D2] bg-white px-3 py-2 shadow-sm lg:hidden" aria-label="Giftmi home">
                <img src="{{ asset('images/giftmi-wordmark.svg') }}" alt="Giftmi — Make Every Moment Giftable" class="h-10 w-[11.5rem] object-contain object-left">
            </a>

            <div class="my-auto w-full py-10">
                <div class="mx-auto w-full max-w-[27rem]">
                    <div class="mb-9">
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8A7448]">@yield('eyebrow')</p>
                        <h2 class="mt-3 font-serif text-4xl leading-tight tracking-[-0.025em] text-[#183E35]">@yield('heading')</h2>
                        <p class="mt-3 text-sm leading-6 text-[#73776F]">@yield('intro')</p>
                    </div>

                    @yield('content')
                </div>
            </div>

            <footer class="mx-auto flex w-full max-w-[27rem] justify-between gap-4 border-t border-[#E7E0D2] pt-5 text-[11px] text-[#85877F]">
                <span>© {{ now()->year }} Giftmi</span>
                <span>Made with care in Nigeria</span>
            </footer>
        </section>
    </main>
</body>
</html>
