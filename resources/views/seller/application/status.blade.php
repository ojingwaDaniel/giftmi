<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seller application | Merrivanta</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f5ee] font-sans text-[#183b32] antialiased">
    <main class="mx-auto max-w-2xl px-5 py-16">
        <a class="font-serif text-2xl font-semibold" href="{{ route('home') }}">Merrivanta</a>
        <section class="mt-10 rounded-3xl border border-[#e9e4da] bg-white p-7 shadow-sm sm:p-10">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#c76e50]">Seller application</p>
            <h1 class="mt-2 font-serif text-4xl">{{ $sellerProfile->business_name }}</h1>
            <p class="mt-5 inline-flex rounded-full px-3 py-1.5 text-sm font-semibold {{ $sellerProfile->status->value === 'approved' ? 'bg-[#e8f2e9] text-[#285647]' : ($sellerProfile->status->value === 'rejected' ? 'bg-[#fff0ec] text-[#8a392a]' : 'bg-[#f8f0d9] text-[#86631d]') }}">{{ str($sellerProfile->status->value)->headline() }}</p>
            <p class="mt-5 text-sm leading-7 text-[#78847d]">
                @if ($sellerProfile->status->value === 'pending')
                    Your application is with our team for review. We’ll update you when a decision has been made.
                @elseif ($sellerProfile->status->value === 'approved')
                    Your seller application is approved. Your seller dashboard is ready, and you can begin preparing product and service listings.
                @else
                    Your application was reviewed. See the notes below or contact Merrivanta support for next steps.
                @endif
            </p>
            @if ($sellerProfile->review_notes)
                <div class="mt-5 rounded-2xl bg-[#f8f5ee] p-4 text-sm leading-6"><span class="font-semibold">Review notes:</span> {{ $sellerProfile->review_notes }}</div>
            @endif
            <a class="mt-7 inline-flex rounded-full border border-[#cbd4ca] px-5 py-3 text-sm font-semibold text-[#315c4d] hover:bg-[#f3f5f0]" href="{{ route('seller.dashboard') }}">Back to seller dashboard</a>
        </section>
    </main>
</body>
</html>
