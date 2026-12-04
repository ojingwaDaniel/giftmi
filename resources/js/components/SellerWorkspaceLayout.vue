<script setup>
import { computed } from 'vue';

const props = defineProps({
    page: { type: Object, required: true },
    active: { type: String, required: true },
});

const navigation = computed(() => [
    { label: 'Overview', key: 'dashboard', href: props.page.dashboardUrl, mark: '◫' },
    ...(props.page.isSellerApproved ? [{ label: 'Your listings', key: 'listings', href: props.page.listingIndexUrl, mark: '◇' }] : []),
    ...(props.page.isSellerApproved ? [{ label: 'Orders', key: 'orders', href: props.page.ordersUrl, mark: '▤', badge: props.page.newOrdersCount ? `${props.page.newOrdersCount} new ${props.page.newOrdersCount === 1 ? 'order' : 'orders'}` : null }] : []),
    ...(props.page.isSellerApproved ? [{ label: 'Pickup addresses', key: 'pickup', href: props.page.pickupAddressesUrl || '/seller/pickup-addresses', mark: '⌖' }] : []),
    { label: 'My purchases', key: 'purchases', href: props.page.customerOrdersUrl || '/customer/dashboard#orders', mark: '↙' },
    ...(props.page.isSellerApproved ? [{ label: 'Payouts', key: 'payouts', href: props.page.payoutUrl, mark: '₦' }] : []),
    ...(props.page.isSellerApproved ? [{ label: 'Profile settings', key: 'profile', href: props.page.profileSettingsUrl, mark: '⚙' }] : []),
    { label: 'Seller application', key: 'application', href: props.page.applicationUrl, mark: '◎' },
]);
</script>

<template>
    <div class="min-h-screen bg-[#FAF7EF] lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="bg-[#183E35] text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
            <div class="flex items-center justify-between px-5 py-4 lg:block lg:px-5 lg:py-7">
                <div>
                    <a :href="page.homeUrl" class="inline-flex items-center rounded-xl bg-[#FAF7EF] px-3 py-2 shadow-sm ring-1 ring-white/10" aria-label="Giftmi home">
                        <img :src="page.logoUrl" alt="Giftmi" class="h-9 w-[11.5rem] object-contain object-left">
                    </a>
                    <div class="mt-5 hidden items-center gap-3 lg:flex">
                        <span class="grid size-9 place-items-center rounded-xl border border-[#D9B879]/20 bg-white/5 text-sm text-[#D9B879]" aria-hidden="true">◇</span>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[.2em] text-white/40">Giftmi platform</p>
                            <p class="mt-0.5 text-xs font-semibold tracking-wide text-white/85">Seller studio</p>
                        </div>
                    </div>
                </div>
                <form class="lg:hidden" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full border border-white/20 px-3 py-2 text-[11px] font-semibold text-white/85" type="submit">Sign out</button></form>
            </div>

            <p class="hidden px-6 pt-7 text-[10px] font-semibold uppercase tracking-[.2em] text-white/40 lg:block">Workspace</p>
            <nav class="workspace-sidebar-nav flex gap-2 overflow-x-auto px-4 pb-4 lg:mt-3 lg:grid lg:flex-1 lg:auto-rows-min lg:content-start lg:overflow-x-hidden lg:overflow-y-auto lg:px-3 lg:pb-4" aria-label="Seller workspace">
                <a v-for="item in navigation" :key="item.key" :href="item.href" class="flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-3 text-sm transition lg:w-full" :class="active === item.key ? 'bg-white/10 font-semibold text-white' : 'text-white/65 hover:bg-white/5 hover:text-white'">
                    <span class="text-base text-[#D9B879]">{{ item.mark }}</span><span class="flex-1">{{ item.label }}</span><span v-if="item.badge" class="rounded-full bg-[#D9B879] px-2 py-1 text-[9px] font-bold text-[#183E35]">{{ item.badge }}</span>
                </a>
            </nav>

            <div class="hidden border-t border-white/10 px-5 py-5 lg:mt-auto lg:block">
                <a :href="page.homeUrl" class="text-xs text-white/55 transition hover:text-white">View marketplace ↗</a>
                <form class="mt-4" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="text-xs font-semibold text-white/75 transition hover:text-[#D9B879]" type="submit">Sign out →</button></form>
            </div>
        </aside>

        <div class="min-w-0"><slot /></div>
    </div>
</template>
