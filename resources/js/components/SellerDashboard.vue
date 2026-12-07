<script setup>
import { computed, ref } from 'vue';
import SellerWorkspaceLayout from './SellerWorkspaceLayout.vue';

const props = defineProps({
    businessName: { type: String, required: true },
    businessCategory: { type: String, required: true },
    ownerName: { type: String, required: true },
    homeUrl: { type: String, required: true },
    logoutUrl: { type: String, required: true },
    logoUrl: { type: String, required: true },
    listingIndexUrl: { type: String, required: true },
    ordersUrl: { type: String, required: true },
    payoutUrl: { type: String, required: true },
    profileSettingsUrl: { type: String, required: true },
    publicProfileUrl: { type: String, required: true },
    ordersCount: { type: Number, required: true },
    newOrdersCount: { type: Number, default: 0 },
    feedbackUrl: { type: String, default: '' },
    statusMessage: { type: String, default: '' },
    dashboardUrl: { type: String, required: true },
    customerOrdersUrl: { type: String, required: true },
    applicationUrl: { type: String, required: true },
    applicationStatus: { type: String, required: true },
    latestRejectedListing: { type: Object, default: () => ({ title: '', type: '', reviewNotes: '' }) },
    outOfStockListings: { type: Array, default: () => [] },
    listingCount: { type: Number, required: true },
    publishedListingCount: { type: Number, required: true },
    csrfToken: { type: String, required: true },
});

const firstName = computed(() => props.ownerName.trim().split(/\s+/)[0] || 'there');
const shareMessage = ref('');
async function shareStorefront() {
    const shareData = { title: props.businessName + ' on Giftmi', text: 'Explore ' + props.businessName + ' on Giftmi.', url: props.publicProfileUrl };
    try {
        if (navigator.share) await navigator.share(shareData);
        else if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(props.publicProfileUrl);
            shareMessage.value = 'Storefront link copied. Share it with your customers.';
        } else {
            window.prompt('Copy your storefront link to share it with customers:', props.publicProfileUrl);
        }
    } catch (error) {
        if (error?.name !== 'AbortError') shareMessage.value = 'Could not share the link. You can copy it from your storefront page address.';
    }
}
const isSellerApproved = computed(() => props.applicationStatus === 'approved');
const isSellerRejected = computed(() => props.applicationStatus === 'rejected');
const isSellerSuspended = computed(() => props.applicationStatus === 'suspended');
const hasRejectedListing = computed(() => Boolean(props.latestRejectedListing.title));
const rejectedListingKind = computed(() => props.latestRejectedListing.type === 'service' ? 'service' : 'product');
const applicationStatusMessage = computed(() => {
    if (isSellerRejected.value) return 'Giftmi reviewed your application and asked for changes. Read the feedback in Seller application, update your details, and resubmit. Seller tools stay locked during review.';
    if (isSellerSuspended.value) return 'Your seller account is suspended, so seller tools are locked. Please contact Giftmi support for next steps.';
    return 'Your application is with our team for review. Your dashboard and application status will stay available here while seller tools remain locked.';
});
const hasListings = computed(() => props.listingCount > 0);
const hasPublishedListings = computed(() => props.publishedListingCount > 0);
const hasCustomerOrder = computed(() => props.ordersCount > 0);
const applicationStatusLabel = computed(() => props.applicationStatus === 'approved'
    ? 'Seller account approved'
    : props.applicationStatus.replaceAll('_', ' ').replace(/\b\w/g, (character) => character.toUpperCase()));

const workspacePage = {
    homeUrl: props.homeUrl,
    logoutUrl: props.logoutUrl,
    logoUrl: props.logoUrl,
    dashboardUrl: props.dashboardUrl,
    customerOrdersUrl: props.customerOrdersUrl,
    listingIndexUrl: props.listingIndexUrl,
    ordersUrl: props.ordersUrl,
    payoutUrl: props.payoutUrl,
    profileSettingsUrl: props.profileSettingsUrl,
    publicProfileUrl: props.publicProfileUrl,
    applicationUrl: props.applicationUrl,
    csrfToken: props.csrfToken,
    newOrdersCount: props.newOrdersCount,
    isSellerApproved: isSellerApproved.value,
};

const steps = computed(() => [
    {
        title: 'Application reviewed',
        description: isSellerApproved.value ? 'Your seller account is approved.' : isSellerRejected.value ? 'Giftmi completed its review. Read the feedback in Seller application.' : isSellerSuspended.value ? 'Your seller access is suspended. Contact Giftmi support for next steps.' : 'Your application is with our team for review.',
        complete: props.applicationStatus !== 'pending',
    },
    {
        title: hasListings.value ? 'First listing created' : 'Create your first listing',
        description: hasRejectedListing.value ? `Giftmi returned “${props.latestRejectedListing.title}” for changes.` : !hasListings.value ? 'Add a product or service and send it for review.' : hasPublishedListings.value ? 'Your listing is live on Giftmi.' : 'Your listing is saved or waiting for review.',
        complete: hasListings.value,
    },
    {
        title: 'Welcome your first customer',
        description: hasCustomerOrder.value ? 'Your first paid customer order has arrived.' : 'A paid customer order will mark this step complete.',
        complete: hasCustomerOrder.value,
    },
]);

const upcoming = computed(() => [
    {
        title: 'Listings',
        state: props.listingCount ? `${props.listingCount} ${props.listingCount === 1 ? 'listing' : 'listings'}` : 'Not started',
        description: props.publishedListingCount ? `${props.publishedListingCount} live on the marketplace.` : 'Create products or services and submit them for review.',
    },
    { title: 'Orders', state: `${props.ordersCount} ${props.ordersCount === 1 ? 'order' : 'orders'}`, description: 'Paid orders from customers buying your products and services.' },
    { title: 'Your earnings', state: 'Held until delivery confirmation', description: 'Delivery fees belong to you. Earnings become payout eligible after both sides confirm delivery.' },
]);
</script>

<template>
    <SellerWorkspaceLayout :page="workspacePage" active="dashboard">
        <main class="mx-auto max-w-7xl px-5 py-10 sm:py-14 lg:px-8">
            <p v-if="statusMessage" class="mb-5 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]" role="status">{{ statusMessage }}</p>
            <div class="flex flex-col justify-between gap-6 border-b border-[#E7E0D2] pb-8 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#8A7448]">Your seller workspace</p>
                    <h1 class="mt-3 font-serif text-4xl leading-tight tracking-tight text-[#183E35] sm:text-5xl">Good to see you, {{ firstName }}.</h1>
                    <p class="mt-3 text-sm leading-6 text-[#73776F]">A calm place to grow <span class="font-semibold text-[#343A34]">{{ businessName }}</span> · {{ businessCategory }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2"><span class="inline-flex w-fit items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold" :class="isSellerApproved ? 'border-[#D9B879]/60 bg-[#FBF8EF] text-[#6D5B35]' : 'border-[#E4D2A9] bg-[#FBF7EA] text-[#6D5B35]'"><span class="size-1.5 rounded-full bg-[#9C8144]"></span> {{ applicationStatusLabel }}</span><button v-if="isSellerApproved" class="inline-flex items-center gap-2 rounded-full border border-[#DCD6C9] bg-white px-4 py-2 text-xs font-semibold text-[#183E35] transition hover:border-[#183E35]" type="button" @click="shareStorefront">Share storefront ↗</button></div>
            </div>
            <p v-if="shareMessage" class="mt-3 text-xs text-[#315D52]" role="status">{{ shareMessage }}</p>

            <section v-if="hasRejectedListing" class="mt-6 rounded-2xl border border-[#E4C7C1] bg-[#FFF5F2] px-5 py-4 text-[#8A392A]" role="alert" aria-live="polite">
                <p class="text-sm font-bold">Your latest {{ rejectedListingKind }} was not approved</p>
                <p class="mt-1 text-sm leading-6"><span class="font-semibold">{{ latestRejectedListing.title }}</span> needs changes before it can appear on Giftmi.</p>
                <p v-if="latestRejectedListing.reviewNotes" class="mt-2 text-sm leading-6">{{ latestRejectedListing.reviewNotes }}</p>
                <a :href="listingIndexUrl" class="mt-3 inline-flex text-sm font-semibold underline underline-offset-4">View listing feedback →</a>
            </section>
            <section v-if="outOfStockListings.length" class="mt-6 rounded-2xl border border-[#E4D2A9] bg-[#FBF7EA] px-5 py-4 text-[#6D5B35]" role="status" aria-live="polite">
                <p class="text-sm font-bold">{{ outOfStockListings.length === 1 ? 'A product is out of stock' : `${outOfStockListings.length} products are out of stock` }}</p>
                <p class="mt-1 text-sm leading-6">Add available quantity and submit the listing for review. Giftmi will review the restock before it becomes available to customers again.</p>
                <ul class="mt-3 grid gap-2">
                    <li v-for="listing in outOfStockListings" :key="listing.id" class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/70 px-3 py-2 text-sm">
                        <span class="font-semibold">{{ listing.title }}</span>
                        <a :href="listing.editUrl" class="font-semibold text-[#183E35] underline underline-offset-4">Restock & submit for review →</a>
                    </li>
                </ul>
            </section>
            <p v-if="!isSellerApproved" class="mt-6 rounded-2xl border px-5 py-4 text-sm leading-6" :class="isSellerRejected ? 'border-[#E4C7C1] bg-[#FFF5F2] text-[#8A392A]' : 'border-[#E4D2A9] bg-[#FBF7EA] text-[#6D5B35]'">{{ applicationStatusMessage }}</p>

            <section class="mt-8 grid gap-5 lg:grid-cols-[1.35fr_.65fr]">
                <div class="relative isolate overflow-hidden rounded-[1.75rem] bg-[#183E35] p-7 text-[#FAF7EF] sm:p-10">
                    <div class="pointer-events-none absolute -right-14 -top-28 -z-10 size-80 rounded-full border border-[#D9B879]/20"></div>
                    <div class="pointer-events-none absolute -right-2 -top-16 -z-10 size-56 rounded-full border border-[#D9B879]/20"></div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#D9B879]">Your next chapter</p>
                    <h2 class="mt-4 max-w-xl font-serif text-3xl leading-tight sm:text-4xl">{{ hasRejectedListing ? 'Your latest listing needs an update.' : hasPublishedListings ? 'Your first listing is live.' : hasListings ? 'Your collection is taking shape.' : 'Let’s make your first listing something worth finding.' }}</h2>
                    <p class="mt-4 max-w-lg text-sm leading-7 text-[#FAF7EF]/75">{{ hasRejectedListing ? `Giftmi reviewed ${latestRejectedListing.title} and left feedback to help you prepare it for the marketplace.` : isSellerApproved ? 'Manage the products and services you offer. Our team reviews submitted changes before they appear in the marketplace.' : 'Your dashboard is ready. Seller tools unlock after your application is approved.' }}</p>
                    <a v-if="isSellerApproved" :href="listingIndexUrl" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:bg-[#E7C98F]">Manage your listings <span aria-hidden="true">→</span></a>
                    <a v-else :href="applicationUrl" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:bg-[#E7C98F]">{{ isSellerRejected ? 'Review feedback & reapply' : 'View application' }} <span aria-hidden="true">→</span></a>
                </div>

                <aside class="rounded-[1.75rem] border border-[#E7E0D2] bg-white p-7 sm:p-8">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#8A7448]">Getting started</p>
                    <h2 class="mt-3 font-serif text-2xl text-[#183E35]">A thoughtful start</h2>
                    <ol class="mt-6 grid gap-5">
                        <li v-for="(step, index) in steps" :key="step.title" class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold" :class="step.complete ? 'bg-[#183E35] text-white' : index === 1 && isSellerApproved ? 'border border-[#D9B879] text-[#8A7448]' : 'border border-[#D9DED5] text-[#89928B]'">{{ step.complete ? '✓' : index + 1 }}</span>
                            <span><strong class="block text-sm font-semibold text-[#343A34]">{{ step.title }}</strong><span class="mt-1 block text-xs leading-5 text-[#73776F]">{{ step.description }}</span></span>
                        </li>
                    </ol>
                </aside>
            </section>

            <section class="mt-8 rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-7">
                <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Help us improve</p>
                <h2 class="mt-1 font-serif text-2xl text-[#183E35]">Share feedback</h2>
                <form method="post" :action="feedbackUrl" class="mt-5 grid gap-4 sm:grid-cols-[.7fr_1.3fr_auto] sm:items-end">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <label class="text-xs font-semibold text-[#53645D]">Subject<input name="subject" required maxlength="160" class="mt-2 w-full rounded-xl border border-[#DDD7C9] px-3 py-3 text-sm" placeholder="Your seller experience"></label>
                    <label class="text-xs font-semibold text-[#53645D]">Your feedback<textarea name="message" required maxlength="5000" rows="2" class="mt-2 w-full rounded-xl border border-[#DDD7C9] px-3 py-3 text-sm" placeholder="Tell us what could work better…"></textarea></label>
                    <button class="rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white">Send feedback →</button>
                </form>
            </section>

            <section class="mt-8 grid gap-4 sm:grid-cols-3">
                <article v-for="item in upcoming" :key="item.title" class="rounded-2xl border border-[#E7E0D2] bg-white p-5">
                    <p class="text-xs font-semibold text-[#73776F]">{{ item.title }}</p>
                    <p class="mt-3 font-serif text-2xl text-[#183E35]">{{ item.state }}</p>
                    <p class="mt-1 text-xs leading-5 text-[#89928B]">{{ item.description }}</p>
                </article>
            </section>
        </main>
    </SellerWorkspaceLayout>
</template>
