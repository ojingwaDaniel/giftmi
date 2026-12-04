<aside class="bg-[#183E35] text-white lg:sticky lg:top-0 lg:z-40 lg:flex lg:h-screen lg:self-start lg:flex-col lg:overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4 lg:block lg:px-5 lg:py-7">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center rounded-xl bg-[#FAF7EF] px-3 py-2 shadow-sm ring-1 ring-white/10" aria-label="Giftmi home">
                <img src="{{ asset('images/giftmi-wordmark.svg') }}" alt="Giftmi" class="h-9 w-[11.5rem] object-contain object-left">
            </a>
            <div class="mt-5 hidden items-center gap-3 lg:flex">
                <span class="grid size-9 place-items-center rounded-xl border border-[#D9B879]/20 bg-white/5 text-sm text-[#D9B879]" aria-hidden="true">✳</span>
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.2em] text-white/40">Giftmi platform</p>
                    <p class="mt-0.5 text-xs font-semibold tracking-wide text-white/85">Admin workspace</p>
                </div>
            </div>
        </div>
        <form class="lg:hidden" method="post" action="{{ route('logout') }}">@csrf<button class="rounded-full border border-white/20 px-3 py-2 text-[11px] font-semibold text-white/85" type="submit">Sign out</button></form>
    </div>
    <p class="hidden px-6 pt-7 text-[10px] font-semibold uppercase tracking-[.2em] text-white/40 lg:block">Workspace</p>
    <nav data-admin-sidebar-nav class="workspace-sidebar-nav flex min-h-0 flex-row gap-2 overflow-x-auto px-4 pb-4 lg:mt-3 lg:flex-1 lg:flex-col lg:gap-1 lg:overflow-x-hidden lg:overflow-y-auto lg:px-3 lg:pb-3" aria-label="Admin workspace">
        <a href="{{ route('admin.dashboard') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'overview' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">◫</span><span>Overview</span></a>
        <a href="{{ route('admin.seller-applications.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'applications' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">◷</span><span>Seller applications</span></a>
        <a href="{{ route('admin.seller-profile-updates.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'profile-updates' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">✎</span><span>Seller profile updates</span></a>
        <a href="{{ route('admin.sellers.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'sellers' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">◇</span><span>Sellers</span></a>
        <a href="{{ route('admin.customers.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'customers' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">◉</span><span>Customers</span></a>
        <a href="{{ route('admin.marketplace-listings.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'listings' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">▤</span><span>Listing review</span></a>
        <a href="{{ route('admin.catalog.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'catalog' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">▦</span><span>All listings</span></a>
        <a href="{{ route('admin.logistics.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'logistics' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">↗</span><span>Logistics</span></a>
        <a href="{{ route('admin.orders.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'orders' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">▣</span><span>Orders</span></a>
        <a href="{{ route('admin.finances.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'finances' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">↗</span><span>Financial analysis</span></a>
        <a href="{{ route('admin.payouts.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'payouts' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">₦</span><span>Seller payouts</span></a>
        <a href="{{ route('admin.support.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'support' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">?</span><span>Support</span></a>
        <a href="{{ route('admin.pricing.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'pricing' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">₦</span><span>Pricing & delivery</span></a>
        <a href="{{ route('admin.marketplace-taxonomy.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2 text-sm transition lg:w-full {{ $active === 'taxonomy' ? 'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/5' : 'text-white/65 hover:bg-white/5 hover:text-white' }}"><span class="grid size-7 place-items-center rounded-lg bg-[#D9B879]/10 text-sm text-[#D9B879]">✳</span><span>Categories & occasions</span></a>
    </nav>
    <div class="hidden border-t border-white/10 px-5 py-5 lg:mt-auto lg:block">
        <a href="{{ route('home') }}" class="text-xs text-white/55 transition hover:text-white">View marketplace ↗</a>
        <form class="mt-4" method="post" action="{{ route('logout') }}">@csrf<button class="text-xs font-semibold text-white/75 transition hover:text-[#D9B879]" type="submit">Sign out →</button></form>
    </div>
</aside>
<script>
    (() => {
        const storageKey = 'giftmi.admin-sidebar-position';
        const restoreSidebarPosition = () => {
            const sidebar = document.querySelector('[data-admin-sidebar-nav]');
            if (!sidebar) return;

            try {
                const saved = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
                sidebar.scrollTop = Number(saved.top) || 0;
                sidebar.scrollLeft = Number(saved.left) || 0;

                const savePosition = () => sessionStorage.setItem(storageKey, JSON.stringify({
                    top: sidebar.scrollTop,
                    left: sidebar.scrollLeft,
                }));

                sidebar.addEventListener('scroll', savePosition, { passive: true });
                sidebar.addEventListener('click', (event) => {
                    if (event.target.closest('a[href]')) savePosition();
                });
            } catch (_) {
                // Sidebar scrolling continues normally if browser storage is unavailable.
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', restoreSidebarPosition, { once: true });
        } else {
            restoreSidebarPosition();
        }
    })();
</script>
