<script setup>
import { computed } from 'vue';

const props = defineProps({ page: { type: Object, required: true } });
const firstName = computed(() => props.page.adminName?.trim().split(/\s+/)[0] || 'Admin');

</script>

<template>
        <main class="min-w-0 px-5 py-8 sm:px-8 lg:px-10 lg:py-10">
            <header class="flex flex-wrap items-start justify-between gap-5 border-b border-[#E7E0D2] pb-7">
                <div><p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#8A7448]">{{ page.dayLabel }} · Merrivanta operations</p><h1 class="mt-3 font-serif text-4xl tracking-tight text-[#183E35] sm:text-5xl">Good morning, {{ firstName }}.</h1><p class="mt-3 text-sm text-[#73776F]">A clear view of the marketplace, its makers, and what needs your attention.</p></div>
                <form class="lg:hidden" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full border border-[#DCD6C9] px-4 py-2 text-xs font-semibold text-[#183E35]" type="submit">Sign out</button></form>
            </header>

            <section class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Marketplace statistics">
                <article v-for="(stat, index) in page.stats" :key="stat.label" class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-6">
                    <div class="flex items-center justify-between"><p class="text-xs font-semibold text-[#73776F]">{{ stat.label }}</p><span class="grid size-8 place-items-center rounded-full text-xs" :class="index === 2 ? 'bg-[#FBF0E8] text-[#A45C3F]' : 'bg-[#F2F1E9] text-[#8A7448]'">{{ ['◉', '✳', '◷', '▤', '?'][index] }}</span></div>
                    <p class="mt-5 font-serif text-4xl text-[#183E35]">{{ stat.value }}</p><p class="mt-2 text-[11px] text-[#89928B]">{{ stat.note }}</p>
                </article>
            </section>
            <section class="mt-6 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white"><div class="border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Customer feedback</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Sellers needing attention</h2><p class="mt-1 text-xs text-[#89928B]">Approved sellers with at least three reviews and a rating below 3 stars.</p></div><div v-if="page.lowRatedSellers?.length" class="divide-y divide-[#F0ECE4]"><div v-for="seller in page.lowRatedSellers" :key="seller.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6"><span class="font-semibold text-[#343A34]">{{ seller.name }}</span><span class="rounded-full bg-[#FFF0EC] px-3 py-1.5 text-xs font-semibold text-[#A34434]">★ {{ seller.rating.toFixed(1) }} · {{ seller.reviewCount }} reviews</span></div></div><p v-else class="px-5 py-5 text-sm text-[#89928B]">No sellers currently meet this review threshold.</p></section>

            <div v-if="!page.catalogAvailable" class="mt-6 flex flex-col gap-2 rounded-2xl border border-[#E4D2A9] bg-[#FBF7EA] px-5 py-4 text-sm text-[#6D5B35] sm:flex-row sm:items-center sm:justify-between">
                <span><strong>Catalog setup needed.</strong> Apply the pending marketplace listings migration before listing management is available.</span>
                <a :href="page.listingsUrl" class="shrink-0 font-semibold underline underline-offset-4">Open listing review →</a>
            </div>

            <section class="mt-8 grid gap-6 xl:grid-cols-3">
                <article class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                    <div class="flex items-center justify-between gap-4 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Maker onboarding</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Seller requests</h2></div><a :href="page.applicationsUrl" class="text-xs font-semibold text-[#315C4D] hover:text-[#8A7448]">Review all →</a></div>
                    <div v-if="page.pendingApplications?.length" class="divide-y divide-[#F0ECE4]">
                        <a v-for="seller in page.pendingApplications" :key="seller.id" :href="seller.url" class="flex items-center gap-4 px-5 py-4 transition hover:bg-[#FCFBF8] sm:px-6">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#F2F1E9] font-serif text-lg text-[#8A7448]">{{ seller.businessName?.charAt(0) }}</span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-sm font-semibold text-[#343A34]">{{ seller.businessName }}</strong><span class="mt-1 block truncate text-xs text-[#89928B]">{{ seller.ownerName }} · {{ seller.category }}</span></span>
                            <span class="hidden text-right text-[10px] text-[#89928B] sm:block">{{ seller.submittedAt }}<span class="mt-1 block text-[#8A7448]">Review →</span></span>
                        </a>
                    </div>
                    <div v-else class="px-6 py-10 text-center"><span class="font-serif text-2xl text-[#183E35]">All caught up.</span><p class="mt-2 text-xs text-[#89928B]">New seller applications will appear here.</p></div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                    <div class="flex items-center justify-between gap-4 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Customer care</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Support requests</h2></div><a :href="page.supportUrl" class="text-xs font-semibold text-[#315C4D]">View all →</a></div>
                    <div v-if="page.supportTickets?.length" class="divide-y divide-[#F0ECE4]"><a v-for="ticket in page.supportTickets" :key="ticket.id" :href="ticket.url" class="block px-5 py-4 transition hover:bg-[#FCFBF8] sm:px-6"><strong class="block truncate text-sm text-[#343A34]">{{ ticket.subject }}</strong><span class="mt-1 block text-xs text-[#89928B]">{{ ticket.customer }} · Open</span></a></div>
                    <div v-else class="px-6 py-10 text-center"><span class="font-serif text-xl text-[#183E35]">All caught up.</span><p class="mt-2 text-xs text-[#89928B]">New customer requests will appear here.</p></div>
                    <div class="flex gap-4 border-t border-[#EEE9DF] px-5 py-4 text-xs font-semibold sm:px-6"><a :href="page.ordersUrl" class="text-[#315C4D]">Orders →</a><a :href="page.financesUrl" class="text-[#315C4D]">Financial analysis →</a></div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                    <div class="flex items-center justify-between gap-4 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Catalog quality</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Listings to review</h2></div><a :href="page.listingsUrl" class="text-xs font-semibold text-[#315C4D] hover:text-[#8A7448]">Open queue →</a></div>
                    <div v-if="page.pendingListings?.length" class="divide-y divide-[#F0ECE4]">
                        <a v-for="listing in page.pendingListings" :key="listing.id" :href="page.listingsUrl" class="flex items-center gap-4 px-5 py-4 transition hover:bg-[#FCFBF8] sm:px-6">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#F2F1E9] text-sm text-[#8A7448]">{{ listing.type === 'product' ? '◇' : '✳' }}</span>
                            <span class="min-w-0 flex-1"><strong class="block truncate text-sm font-semibold text-[#343A34]">{{ listing.title }}</strong><span class="mt-1 block truncate text-xs text-[#89928B]">{{ listing.businessName }} · {{ listing.type }}</span></span>
                            <span class="text-xs font-semibold text-[#183E35]">₦{{ Number(listing.price).toLocaleString() }}</span>
                        </a>
                    </div>
                    <div v-else class="px-6 py-10 text-center"><span class="font-serif text-2xl text-[#183E35]">No listings waiting.</span><p class="mt-2 text-xs text-[#89928B]">Submitted products and services will appear here.</p></div>
                </article>
            </section>
            <footer class="mt-10 border-t border-[#E7E0D2] py-5 text-[10px] font-medium uppercase tracking-[.14em] text-[#9A9D93]">Merrivanta · Made for meaningful moments</footer>
        </main>
</template>
