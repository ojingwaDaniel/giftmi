<script setup>
import { computed, ref } from 'vue';

const props = defineProps({ page: { type: Object, required: true } });
const isFollowing = ref(props.page.isFollowing);
const logoUnavailable = ref(false);
const bannerUnavailable = ref(false);
const isUpdatingFollow = ref(false);
const addingListingId = ref(null);
const recentlyAddedListingId = ref(null);
const wishlistedListingIds = ref(new Set(props.page.wishlistedListingIds ?? []));
const feedback = ref('');
const feedbackError = ref(false);
const firstInitial = computed(() => props.page.name?.trim().charAt(0)?.toUpperCase() || 'M');

function formatPrice(price, currency = 'NGN') {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency, maximumFractionDigits: 2 }).format(Number(price));
}

function showFeedback(message, isError = false) {
    feedback.value = message;
    feedbackError.value = isError;
    window.setTimeout(() => {
        if (feedback.value === message) feedback.value = '';
    }, 2800);
}

async function shareProfile() {
    const shareData = { title: props.page.name + ' on Giftmi', text: 'Explore ' + props.page.name + ' on Giftmi.', url: props.page.profileUrl };
    try {
        if (navigator.share) await navigator.share(shareData);
        else if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(props.page.profileUrl);
            showFeedback('Storefront link copied. Share it with your customers.');
        } else {
            window.prompt('Copy this seller profile link to share:', props.page.profileUrl);
        }
    } catch (error) {
        if (error?.name !== 'AbortError') showFeedback('Could not share the link. You can copy it from the page address.', true);
    }
}

async function toggleFollow() {
    if (isUpdatingFollow.value) return;
    isUpdatingFollow.value = true;

    try {
        const response = await fetch(isFollowing.value ? props.page.unfollowUrl : props.page.followUrl, {
            method: isFollowing.value ? 'DELETE' : 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': props.page.csrfToken },
        });
        if (!response.ok) throw new Error('We couldn’t update your followed sellers. Please try again.');
        isFollowing.value = !isFollowing.value;
        showFeedback(isFollowing.value ? `You’re now following ${props.page.name}.` : `You unfollowed ${props.page.name}.`);
    } catch (error) {
        showFeedback(error instanceof Error ? error.message : 'We couldn’t update your followed sellers.', true);
    } finally {
        isUpdatingFollow.value = false;
    }
}

async function addToBag(event, listing) {
    const form = event.currentTarget;
    addingListingId.value = listing.id;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'This item could not be added. Please try again.');
        recentlyAddedListingId.value = listing.id;
        showFeedback(`${listing.title} added to your bag.`);
        window.setTimeout(() => {
            if (recentlyAddedListingId.value === listing.id) recentlyAddedListingId.value = null;
        }, 2200);
    } catch (error) {
        showFeedback(error instanceof Error ? error.message : 'This item could not be added.', true);
    } finally {
        addingListingId.value = null;
    }
}

async function toggleWishlist(listing) {
    const isSaved = wishlistedListingIds.value.has(listing.id);

    try {
        const response = await fetch(isSaved ? listing.wishlistRemoveUrl : listing.wishlistUrl, {
            method: isSaved ? 'DELETE' : 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': props.page.csrfToken },
        });
        if (!response.ok) throw new Error('We couldn’t update your wishlist. Please try again.');
        const next = new Set(wishlistedListingIds.value);
        isSaved ? next.delete(listing.id) : next.add(listing.id);
        wishlistedListingIds.value = next;
        showFeedback(isSaved ? 'Removed from your wishlist.' : 'Saved to your wishlist.');
    } catch (error) {
        showFeedback(error instanceof Error ? error.message : 'We couldn’t update your wishlist.', true);
    }
}
</script>

<template>
    <main class="min-h-screen bg-[#FAF7EF]">
        <header class="border-b border-[#E7E0D2] bg-white/75">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
                <a :href="page.homeUrl" class="inline-flex shrink-0 items-center rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#D9B879]" aria-label="Giftmi home"><img :src="page.giftmiLogoUrl" alt="Giftmi" class="h-10 w-44 object-contain object-left sm:h-11 sm:w-48"></a>
                <div class="flex items-center gap-4"><a :href="page.homeUrl" class="text-xs font-semibold text-[#53645D] hover:text-[#183E35]">Marketplace</a><a :href="page.cartUrl" class="rounded-full border border-[#DCD6C9] px-4 py-2 text-xs font-semibold text-[#183E35] hover:border-[#183E35]">Your bag →</a></div>
            </div>
        </header>

        <p v-if="page.statusMessage" role="status" class="mx-auto mt-4 max-w-7xl rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-5 py-3 text-sm text-[#183E35]">{{ page.statusMessage }}</p>

        <section class="mx-auto max-w-7xl px-5 pb-8 pt-7 sm:px-8 sm:pt-10">
            <div class="relative isolate overflow-hidden rounded-[2rem] border border-[#E7E0D2] bg-[#183E35] text-white">
                <img v-if="page.bannerUrl && !bannerUnavailable" :src="page.bannerUrl" :alt="page.name + ' banner'" class="absolute inset-y-0 right-0 -z-20 h-full w-full object-cover opacity-25 sm:w-[48%]" @error="bannerUnavailable = true">
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#12352E] via-[#183E35]/95 to-[#183E35]/65"></div>
                <div class="relative flex min-h-72 flex-col justify-end gap-6 p-6 sm:min-h-80 sm:flex-row sm:items-end sm:justify-between sm:p-10">
                    <div class="flex items-end gap-4 sm:gap-6">
                        <img v-if="page.logoUrl && !logoUnavailable" :src="page.logoUrl" :alt="`${page.name} business logo`" class="size-20 rounded-2xl border border-white/30 bg-white object-contain p-1 shadow-lg sm:size-24" @error="logoUnavailable = true">
                        <span v-else class="grid size-20 place-items-center rounded-2xl border border-white/20 bg-white/10 font-serif text-4xl text-[#D9B879] sm:size-24">{{ firstInitial }}</span>
                        <div class="pb-1"><p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#E7C98F]">Giftmi seller · {{ page.category }}</p><h1 class="mt-2 font-serif text-3xl leading-tight tracking-tight sm:text-5xl">{{ page.name }}</h1><p class="mt-2 text-xs text-white/75">{{ page.listingCount }} {{ page.listingCount === 1 ? 'offering' : 'offerings' }} available</p><p class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-medium text-white/85"><span aria-hidden="true">⌖</span>{{ page.city || 'Location not listed' }}{{ page.state ? `, ${page.state}` : '' }}</p></div>
                    </div>
                    <div class="flex flex-wrap gap-2 sm:pb-1">
                        <button type="button" class="inline-flex w-fit items-center justify-center rounded-full border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15" @click="shareProfile">Share profile ↗</button>
                        <button v-if="page.isCustomer && !page.isOwnProfile" type="button" class="inline-flex w-fit items-center justify-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:bg-[#E7C98F] disabled:cursor-wait disabled:opacity-70" :disabled="isUpdatingFollow" :aria-pressed="isFollowing" @click="toggleFollow">{{ isUpdatingFollow ? 'Updating…' : isFollowing ? 'Following ✓' : 'Follow seller +' }}</button>
                        <div v-else-if="!page.isCustomer" class="flex gap-2"><a :href="page.loginUrl" class="inline-flex w-fit items-center justify-center rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:bg-[#E7C98F]">Sign in to follow</a><a :href="page.registerUrl" class="hidden rounded-full border border-white/35 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10 sm:inline-flex">Join Giftmi</a></div>
                    </div>
                </div>
            </div>

            <div class="mt-7 grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <section class="rounded-2xl border border-[#E7E0D2] bg-white p-6 sm:p-8">
                    <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">About this seller</p>
                    <h2 class="mt-2 font-serif text-2xl text-[#183E35]">A little about {{ page.name }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-[#62685F]">{{ page.description || 'This seller is building a collection of thoughtful products and experiences.' }}</p>
                </section>
                <aside class="rounded-2xl border border-[#E7E0D2] bg-white p-6">
                    <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">From this studio</p>
                    <p class="mt-2 font-serif text-3xl text-[#183E35]">{{ page.listingCount }}</p>
                    <p class="mt-1 text-xs leading-5 text-[#73776F]">Published products and services available to discover.</p>
                    <a href="#collection" class="mt-5 inline-flex text-xs font-semibold text-[#315D52] underline underline-offset-4">Browse the collection ↓</a>
                </aside>
            </div>
        </section>

        <section id="collection" class="mx-auto max-w-7xl scroll-mt-6 px-5 pb-16 sm:px-8 sm:pb-20">
            <header class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-[#E7E0D2] pb-5"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Made with intention</p><h2 class="mt-2 font-serif text-3xl text-[#183E35]">The collection</h2></div><span class="text-xs text-[#89928B]">{{ page.listingCount }} {{ page.listingCount === 1 ? 'listing' : 'listings' }}</span></header>
            <div v-if="page.listings.length" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 lg:gap-5">
                <article v-for="listing in page.listings" :key="listing.id" class="group min-w-0 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_50px_-32px_rgba(24,62,53,.45)]">
                    <div class="relative overflow-hidden bg-[#F0E9D8]"><img :src="listing.imageUrl" :alt="listing.title" class="aspect-[4/4.2] w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy"><span class="absolute left-3 top-3 rounded-full bg-[#FAF7EF]/95 px-2.5 py-1.5 text-[9px] font-bold uppercase tracking-wide text-[#315D52]">{{ listing.category }}</span><button v-if="page.isCustomer" type="button" class="absolute right-3 top-3 grid size-9 place-items-center rounded-full border border-white/70 bg-white/95 text-[#183E35] shadow transition hover:bg-[#183E35] hover:text-white" :aria-label="wishlistedListingIds.has(listing.id) ? 'Remove from wishlist' : 'Save to wishlist'" :aria-pressed="wishlistedListingIds.has(listing.id)" @click="toggleWishlist(listing)"><svg class="size-4" viewBox="0 0 24 24" :fill="wishlistedListingIds.has(listing.id) ? 'currentColor' : 'none'" aria-hidden="true"><path d="M20.8 8.7c0 4.1-8.8 10-8.8 10s-8.8-5.9-8.8-10A4.7 4.7 0 0 1 12 6.4a4.7 4.7 0 0 1 8.8 2.3Z" stroke="currentColor" stroke-width="1.6"/></svg></button></div>
                    <div class="p-4 sm:p-5"><p class="text-[9px] font-bold uppercase tracking-[.14em] text-[#8A7448]">{{ listing.type === 'product' ? 'Thoughtful find' : 'A memorable experience' }}</p><h3 class="mt-1 line-clamp-2 min-h-10 font-serif text-base leading-5 text-[#183E35] sm:text-lg">{{ listing.title }}</h3><p v-if="listing.reviewCount" class="mt-1 text-[10px] text-[#8A7448]">★ {{ Number(listing.rating).toFixed(1) }} <span class="text-[#89928B]">({{ listing.reviewCount }})</span></p><p v-else class="mt-1 text-[10px] text-[#89928B]">New to the collection</p><p class="mt-2 text-sm font-bold text-[#183E35]">{{ formatPrice(listing.price, listing.currency) }}</p><p v-if="listing.type === 'service'" class="mt-1 text-[10px] text-[#89928B]">{{ listing.durationMinutes }} minutes · {{ listing.serviceLocation }}</p><div class="mt-3 grid grid-cols-2 gap-2"><button v-if="listing.type === 'product' && listing.stockQuantity < 1" class="col-span-2 w-full cursor-not-allowed rounded-full border border-[#DDD7C9] bg-[#F3F1E9] px-3 py-2 text-xs font-semibold text-[#73776F]" type="button" disabled aria-label="This product is sold out">Sold out</button><template v-else><form method="post" :action="listing.cartUrl"><input type="hidden" name="_token" :value="page.csrfToken"><input type="hidden" name="buy_now" value="1"><button class="w-full rounded-full border border-[#D9B879] bg-[#F9F4E6] px-2 py-2 text-[9px] font-bold text-[#183E35] transition hover:bg-[#F0E5C9]" type="submit">Buy now</button></form><form method="post" :action="listing.cartUrl" @submit.prevent="addToBag($event, listing)"><input type="hidden" name="_token" :value="page.csrfToken"><button class="w-full rounded-full bg-[#183E35] px-2 py-2 text-[9px] font-bold text-white transition hover:bg-[#28584D] disabled:cursor-wait disabled:opacity-70" :disabled="addingListingId === listing.id" type="submit">{{ addingListingId === listing.id ? 'Adding…' : recentlyAddedListingId === listing.id ? 'Added ✓' : 'Add to bag +' }}</button></form></template></div></div>
                </article>
            </div>
            <div v-else class="rounded-3xl border border-dashed border-[#D8D2C5] bg-white/70 px-6 py-14 text-center"><span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F2EEDF] font-serif text-2xl text-[#8A7448]">✦</span><h3 class="mt-4 font-serif text-2xl text-[#183E35]">This collection is taking shape.</h3><p class="mt-2 text-sm text-[#73776F]">There are no published products or services to show right now.</p></div>
        </section>

        <Transition name="toast"><div v-if="feedback" class="fixed bottom-5 right-5 z-50 max-w-sm rounded-2xl border bg-white px-4 py-3.5 text-sm shadow-xl" :class="feedbackError ? 'border-[#E4D2CF] text-[#A34434]' : 'border-[#D7E4D6] text-[#183E35]'" role="status" aria-live="polite">{{ feedback }}</div></Transition>
    </main>
</template>
