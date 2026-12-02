<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customers | Merrivanta Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'customers'])
        <main class="mx-auto w-full max-w-6xl min-w-0 px-5 py-10 sm:px-8 sm:py-14">
            <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Marketplace community</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4"><div><h1 class="font-serif text-4xl text-[#183E35]">Customers</h1><p class="mt-2 text-sm text-[#73776F]">Customer accounts and the people building their Merrivanta wishlists.</p></div><span class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#52655B]">{{ $customers->total() }} accounts</span></div>
            <section class="mt-8 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="grid grid-cols-[1fr_auto] gap-4 border-b border-[#EEE9DF] px-5 py-3 text-[10px] font-bold uppercase tracking-wide text-[#89928B] sm:grid-cols-[1fr_1fr_auto]"><span>Customer</span><span class="hidden sm:block">Joined</span><span>Account</span></div>
                @forelse ($customers as $customer)
                    <article class="grid grid-cols-[1fr_auto] items-center gap-4 border-b border-[#F0ECE4] px-5 py-4 last:border-0 sm:grid-cols-[1fr_1fr_auto]">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold text-[#343A34]">{{ $customer->name }}</p><p class="mt-1 truncate text-xs text-[#89928B]">{{ $customer->email }}</p></div>
                        <span class="hidden text-xs text-[#73776F] sm:block">{{ $customer->created_at->format('M j, Y') }}</span>
                        <span class="rounded-full bg-[#F2F1E9] px-3 py-1 text-[10px] font-bold uppercase tracking-wide text-[#52655B]">Customer</span>
                    </article>
                @empty
                    <div class="px-6 py-12 text-center"><h2 class="font-serif text-2xl text-[#183E35]">No customer accounts yet.</h2><p class="mt-2 text-sm text-[#89928B]">Customer signups will appear here.</p></div>
                @endforelse
            </section>
            <div class="mt-5">{{ $customers->links() }}</div>
        </main>
    </div>
</body>
</html>
