<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seller applications | Merrivanta Admin</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f5ee] font-sans text-[#183b32] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'applications'])
        <main class="mx-auto w-full max-w-6xl min-w-0 px-5 py-10 sm:py-14">
        <div class="mt-9"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#c76e50]">Marketplace review</p><h1 class="mt-2 font-serif text-4xl">Seller applications</h1><p class="mt-2 text-sm text-[#78847d]">Review applications before businesses can publish listings.</p></div>
        <div class="mt-8 overflow-hidden rounded-2xl border border-[#e9e4da] bg-white">
            @forelse ($sellerProfiles as $sellerProfile)
                <a class="flex flex-col gap-2 border-b border-[#eee8dd] px-5 py-4 transition last:border-0 hover:bg-[#f8f5ee] sm:flex-row sm:items-center sm:justify-between" href="{{ route('admin.seller-applications.show', $sellerProfile) }}">
                    <span><span class="block font-semibold">{{ $sellerProfile->business_name }}</span><span class="mt-1 block text-xs text-[#89928b]">{{ $sellerProfile->user->name }} · {{ $sellerProfile->user->email }}</span></span>
                    <span class="text-xs text-[#78847d]">Submitted {{ $sellerProfile->created_at->diffForHumans() }} →</span>
                </a>
            @empty
                <div class="px-6 py-12 text-center"><h2 class="font-serif text-2xl">You’re all caught up.</h2><p class="mt-2 text-sm text-[#89928b]">There are no seller applications waiting for review.</p></div>
            @endforelse
        </div>
        <div class="mt-5">{{ $sellerProfiles->links() }}</div>
        </main>
    </div>
</body>
</html>
