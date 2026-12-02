<script setup>
import { computed } from 'vue';

const props = defineProps({
    page: { type: Object, required: true },
    active: { type: String, required: true },
});

const navigation = computed(() => [
    { label: 'Overview', key: 'dashboard', href: props.page.dashboardUrl, mark: '◫' },
    ...(props.page.isSellerApproved ? [{ label: 'Your listings', key: 'listings', href: props.page.listingIndexUrl, mark: '◇' }] : []),
    ...(props.page.isSellerApproved ? [{ label: 'Orders', key: 'orders', href: props.page.ordersUrl, mark: '▤' }] : []),
    ...(props.page.isSellerApproved ? [{ label: 'Payouts', key: 'payouts', href: props.page.payoutUrl, mark: '₦' }] : []),
    { label: 'Seller application', key: 'application', href: props.page.applicationUrl, mark: '◎' },
]);
</script>

<template>
    <div class="min-h-screen bg-[#FAF7EF] lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="bg-[#183E35] text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
            <div class="flex items-center justify-between px-5 py-4 lg:px-5 lg:py-7">
                <a :href="page.homeUrl" class="flex items-center gap-3" aria-label="Merrivanta home">
                    <img :src="page.logoUrl" alt="Merrivanta" class="h-9 w-auto rounded-lg bg-[#FAF7EF] px-1.5 object-contain">
                    <span class="text-[10px] font-semibold uppercase tracking-[.19em] text-[#D9B879]">Seller studio</span>
                </a>
                <form class="lg:hidden" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full border border-white/20 px-3 py-2 text-[11px] font-semibold text-white/85" type="submit">Sign out</button></form>
            </div>

            <p class="hidden px-6 pt-7 text-[10px] font-semibold uppercase tracking-[.2em] text-white/40 lg:block">Workspace</p>
            <nav class="flex gap-2 overflow-x-auto px-4 pb-4 lg:mt-3 lg:grid lg:px-3 lg:pb-0" aria-label="Seller workspace">
                <a v-for="item in navigation" :key="item.key" :href="item.href" class="flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-3 text-sm transition lg:w-full" :class="active === item.key ? 'bg-white/10 font-semibold text-white' : 'text-white/65 hover:bg-white/5 hover:text-white'">
                    <span class="text-base text-[#D9B879]">{{ item.mark }}</span>{{ item.label }}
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
