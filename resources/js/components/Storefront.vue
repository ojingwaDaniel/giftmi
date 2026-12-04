<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    isAuthenticated: { type: Boolean, default: false },
    isAdministrator: { type: Boolean, default: false },
    canShop: { type: Boolean, default: false },
    cartUrl: { type: String, default: '/cart' },
    cartCount: { type: Number, default: 0 },
    wishlistUrl: { type: String, default: '/login' },
    wishlistCount: { type: Number, default: 0 },
    wishlistedListingIds: { type: Array, default: () => [] },
    followedSellerIds: { type: Array, default: () => [] },
    accountDashboardUrl: { type: String, default: '/login' },
    userName: { type: String, default: '' },
    homeUrl: { type: String, default: '/' },
    loginUrl: { type: String, default: '/login' },
    registerUrl: { type: String, default: '/register' },
    logoutUrl: { type: String, default: '/logout' },
    logoUrl: { type: String, default: '/images/giftmi-wordmark.svg' },
    sellerApplicationUrl: { type: String, default: '/login' },
    sellersUrl: { type: String, default: '/makers' },
    csrfToken: { type: String, default: '' },
    initialSearch: { type: String, default: '' },
    listings: { type: Array, default: () => [] },
    occasions: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    statusMessage: { type: String, default: '' },
});

const searchTerm = ref(props.initialSearch);
const selectedOccasion = ref('');
const selectedCategory = ref('');
const cartCount = ref(props.cartCount);
const wishlistCount = ref(props.wishlistCount);
const wishlistedListingIds = ref(new Set(props.wishlistedListingIds));
const followedSellerIds = ref(new Set(props.followedSellerIds));
const addingListingId = ref(null);
const recentlyAddedListingId = ref(null);
const cartCountPulse = ref(false);
const cartFeedback = ref('');
const cartFeedbackError = ref(false);
const categoryRail = ref(null);
const imageIndexes = ref({});
const canScrollCategoriesBack = ref(false);
const canScrollCategoriesForward = ref(false);
const mobileMenuOpen = ref(false);
const currentYear = new Date().getFullYear();
let cartFeedbackTimer;
let cartPulseTimer;
let addedButtonTimer;
let galleryObserver;
let revealObserver;
const galleryTimers = new Map();

function updateCategoryScroll() {
    const rail = categoryRail.value;

    if (!rail) {
        return;
    }

    canScrollCategoriesBack.value = rail.scrollLeft > 4;
    canScrollCategoriesForward.value = rail.scrollLeft + rail.clientWidth < rail.scrollWidth - 4;
}

function scrollCategories(direction) {
    categoryRail.value?.scrollBy({ left: direction * 280, behavior: 'smooth' });
}

onMounted(() => {
    updateCategoryScroll();
    window.addEventListener('resize', updateCategoryScroll);
    galleryObserver = new IntersectionObserver((entries) => entries.forEach((entry) => {
        const listingId = Number(entry.target.dataset.listingId);
        if (entry.isIntersecting && !galleryTimers.has(listingId)) {
            galleryTimers.set(listingId, window.setInterval(() => {
                const count = Number(entry.target.dataset.imageCount);
                if (count > 1) imageIndexes.value = { ...imageIndexes.value, [listingId]: ((imageIndexes.value[listingId] || 0) + 1) % count };
            }, 3000));
        } else if (!entry.isIntersecting && galleryTimers.has(listingId)) {
            window.clearInterval(galleryTimers.get(listingId));
            galleryTimers.delete(listingId);
        }
    }), { threshold: 0.65 });
    document.querySelectorAll('[data-listing-gallery="true"]').forEach((element) => galleryObserver.observe(element));

    const revealItems = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        revealObserver = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                revealObserver?.unobserve(entry.target);
            }
        }), { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });
        revealItems.forEach((element) => revealObserver.observe(element));
    } else {
        revealItems.forEach((element) => element.classList.add('is-revealed'));
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', updateCategoryScroll);
    window.clearTimeout(cartFeedbackTimer);
    window.clearTimeout(cartPulseTimer);
    window.clearTimeout(addedButtonTimer);
    galleryObserver?.disconnect();
    revealObserver?.disconnect();
    galleryTimers.forEach((timer) => window.clearInterval(timer));
    galleryTimers.clear();
});

async function addToBag(event, listing) {
    const form = event.currentTarget;
    addingListingId.value = listing.id;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'This item could not be added. Please try again.');
        }

        cartCount.value = result.cartCount;
        recentlyAddedListingId.value = listing.id;
        cartCountPulse.value = true;
        cartFeedbackError.value = false;
        cartFeedback.value = `${listing.title} added to your bag.`;
        window.clearTimeout(cartFeedbackTimer);
        window.clearTimeout(cartPulseTimer);
        window.clearTimeout(addedButtonTimer);
        cartFeedbackTimer = window.setTimeout(() => { cartFeedback.value = ''; }, 3200);
        cartPulseTimer = window.setTimeout(() => { cartCountPulse.value = false; }, 600);
        addedButtonTimer = window.setTimeout(() => { recentlyAddedListingId.value = null; }, 1300);
    } catch (error) {
        cartFeedbackError.value = true;
        cartFeedback.value = error instanceof Error ? error.message : 'This item could not be added. Please try again.';
        window.clearTimeout(cartFeedbackTimer);
        cartFeedbackTimer = window.setTimeout(() => { cartFeedback.value = ''; }, 4200);
    } finally {
        addingListingId.value = null;
    }
}

function categoryLabel(category) {
    return category.replaceAll('_', ' ').replace(/\b\w/g, (character) => character.toUpperCase());
}

function listingMatchesSearch(listing, query) {
    if (!query) return true;

    const directMatch = [listing.name, listing.title, listing.seller, listing.sellerName, listing.category, listing.description]
        .some((value) => String(value || '').toLocaleLowerCase().includes(query));
    const occasionMatch = props.occasions.some((occasion) => {
        const occasionText = [occasion.name, occasion.note, ...(occasion.categoryNames || [])]
            .some((value) => String(value || '').toLocaleLowerCase().includes(query));
        const listingLinked = listing.occasionIds?.includes(occasion.id)
            || occasion.categorySlugs?.includes(listing.categorySlug);

        return occasionText && listingLinked;
    });

    return directMatch || occasionMatch;
}

async function toggleWishlist(event, listing) {
    const saved = wishlistedListingIds.value.has(listing.id);
    const response = await fetch(saved ? listing.wishlistRemoveUrl : listing.wishlistUrl, {
        method: saved ? 'DELETE' : 'POST',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': props.csrfToken },
    });
    if (!response.ok) return;
    const next = new Set(wishlistedListingIds.value);
    saved ? next.delete(listing.id) : next.add(listing.id);
    wishlistedListingIds.value = next;
    wishlistCount.value = Math.max(0, wishlistCount.value + (saved ? -1 : 1));
    cartFeedback.value = saved ? 'Removed from your wishlist.' : 'Saved to your wishlist.';
    cartFeedbackError.value = false;
    window.clearTimeout(cartFeedbackTimer);
    cartFeedbackTimer = window.setTimeout(() => { cartFeedback.value = ''; }, 2500);
}

async function toggleFollow(listing) {
    const following = followedSellerIds.value.has(listing.sellerProfileId);
    const response = await fetch(following ? listing.unfollowUrl : listing.followUrl, {
        method: following ? 'DELETE' : 'POST',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': props.csrfToken },
    });
    if (!response.ok) return;
    const next = new Set(followedSellerIds.value);
    following ? next.delete(listing.sellerProfileId) : next.add(listing.sellerProfileId);
    followedSellerIds.value = next;
}

const giftIdeas = computed(() => props.listings
    .filter((listing) => listing.type === 'product')
    .map((listing) => ({
        ...listing,
        name: listing.title,
        seller: listing.sellerName,
        image: listing.imageUrl || '/images/gift-set.svg',
        images: listing.imageUrls?.length ? listing.imageUrls.slice(0, 5) : [listing.imageUrl || '/images/gift-set.svg'],
    })));

const visibleGiftIdeas = computed(() => {
    const query = searchTerm.value.trim().toLocaleLowerCase();

    return giftIdeas.value.filter((gift) => {
        const matchesQuery = listingMatchesSearch(gift, query);
        const chosenOccasion = props.occasions.find((occasion) => String(occasion.id) === selectedOccasion.value);
        const matchesOccasion = !chosenOccasion
            || gift.occasionIds?.includes(chosenOccasion.id)
            || chosenOccasion.categorySlugs?.includes(gift.categorySlug);
        const matchesCategory = selectedCategory.value === '' || gift.categorySlug === selectedCategory.value;

        return matchesQuery && matchesOccasion && matchesCategory;
    });
});

const experiences = computed(() => props.listings
    .filter((listing) => listing.type === 'service')
    .filter((experience) => {
        const query = searchTerm.value.trim().toLocaleLowerCase();
        const matchesQuery = listingMatchesSearch(experience, query);
        const chosenOccasion = props.occasions.find((occasion) => String(occasion.id) === selectedOccasion.value);

        const matchesOccasion = !chosenOccasion
            || experience.occasionIds?.includes(chosenOccasion.id)
            || chosenOccasion.categorySlugs?.includes(experience.categorySlug);

        return matchesQuery && matchesOccasion;
    })
    .map((listing) => ({
        ...listing,
        name: listing.title,
        description: categoryLabel(listing.category),
        image: listing.imageUrl || '/images/event-styling.svg',
        images: listing.imageUrls?.length ? listing.imageUrls.slice(0, 5) : [listing.imageUrl || '/images/event-styling.svg'],
        alt: listing.title,
    })));

const hasPublishedServices = computed(() => props.listings.some((listing) => listing.type === 'service'));

function formatPrice(price) {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN',
        maximumFractionDigits: 2,
    }).format(Number(price));
}

function chooseOccasion(occasion) {
    selectedOccasion.value = selectedOccasion.value === String(occasion.id) ? '' : String(occasion.id);
    selectedCategory.value = '';
    searchTerm.value = '';
    document.getElementById('gifts')?.scrollIntoView({ behavior: 'smooth' });
}

function scrollToGifts() {
    selectedOccasion.value = '';
    selectedCategory.value = '';
    document.getElementById('gifts')?.scrollIntoView({ behavior: 'smooth' });
}

function handleImageError(event) {
    event.target.classList.add('invisible');
}
</script>

<template>
    <div class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
        <div class="bg-[#183E35] px-4 py-2 text-center text-xs font-medium tracking-wide text-white sm:text-sm">
            Shop thoughtful gifts and experiences from approved sellers across Nigeria.
        </div>

        <header class="sticky top-0 z-30 border-b border-[#E7E0D2] bg-[#FAF7EF]/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-4 lg:px-8">
                <a :href="homeUrl" class="flex shrink-0 items-center gap-2.5" aria-label="Giftmi home">
                    <img :src="logoUrl" alt="Giftmi — Make Every Moment Giftable" class="h-12 w-auto max-w-52 object-contain mix-blend-multiply">
                </a>

                <nav class="hidden shrink-0 items-center gap-4 whitespace-nowrap text-xs font-medium text-[#53645d] xl:flex 2xl:gap-6 2xl:text-sm" aria-label="Main navigation">
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" href="#gifts">Gifts</a>
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" href="#services">Experiences</a>
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" href="#occasions">Occasions</a>
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" href="#how-it-works">How it works</a>
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" :href="sellersUrl">Our sellers</a>
                    <a class="whitespace-nowrap transition hover:text-[#D9B879]" href="#sellers">Sell with us</a>
                </nav>

                <div class="hidden shrink-0 items-center gap-2.5 xl:flex 2xl:gap-3">
                    <a :href="cartUrl" class="relative inline-flex items-center gap-1.5 rounded-lg border border-[#E7E0D2] px-2.5 py-2 text-xs font-semibold text-[#183E35] transition hover:border-[#CBB47E] hover:bg-white 2xl:gap-2 2xl:px-3.5 2xl:text-sm" aria-label="Shopping bag">
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 8h14l1 12H4L5 8Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M9 9V6a3 3 0 0 1 6 0v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                        <span>Bag</span><span v-if="cartCount > 0" class="grid min-w-5 place-items-center rounded-full bg-[#183E35] px-1.5 py-0.5 text-[10px] font-bold text-white" :class="{ 'bag-count-pulse': cartCountPulse }">{{ cartCount }}</span>
                    </a>
                    <a v-if="canShop" :href="wishlistUrl" class="relative grid size-9 place-items-center rounded-lg border border-[#E7E0D2] text-[#183E35] transition hover:border-[#CBB47E] hover:bg-white 2xl:size-10" aria-label="Your wishlist" title="Wishlist"><svg class="size-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20.8 8.7c0 4.1-8.8 10-8.8 10s-8.8-5.9-8.8-10A4.7 4.7 0 0 1 12 6.4a4.7 4.7 0 0 1 8.8 2.3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg><span v-if="wishlistCount > 0" class="absolute -right-1 -top-1 grid min-w-4 place-items-center rounded-full bg-[#183E35] px-1 text-[9px] font-bold text-white">{{ wishlistCount }}</span></a>
                    <template v-if="isAuthenticated">
                        <span class="max-w-32 truncate whitespace-nowrap text-xs text-[#53645d] 2xl:max-w-48 2xl:text-sm">Hi, {{ userName }}</span>
                        <a :href="accountDashboardUrl" class="whitespace-nowrap rounded-lg border border-[#D9B879] px-3 py-2 text-xs font-semibold text-[#183E35] transition hover:bg-[#F0EBDD] 2xl:px-4 2xl:text-sm">Dashboard</a>
                        <form method="post" :action="logoutUrl">
                            <input type="hidden" name="_token" :value="csrfToken">
                            <button class="whitespace-nowrap rounded-lg border border-[#D9B879] px-3 py-2 text-xs font-semibold text-[#183E35] transition hover:bg-[#183E35] hover:text-white 2xl:px-4 2xl:text-sm" type="submit">Sign out</button>
                        </form>
                    </template>
                    <template v-else>
                        <a :href="loginUrl" class="rounded-lg px-4 py-2 text-sm font-semibold transition hover:bg-[#F0EBDD]">Sign in</a>
                        <a :href="registerUrl" class="rounded-lg bg-[#183E35] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#28584D]">Create account</a>
                    </template>
                </div>

                <div class="relative xl:hidden">
                    <button class="grid size-10 place-items-center rounded-full border border-[#ded9d0]" type="button" :aria-expanded="mobileMenuOpen" aria-controls="mobile-navigation" aria-label="Toggle navigation" @click="mobileMenuOpen = !mobileMenuOpen">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    </button>
                    <nav v-if="mobileMenuOpen" id="mobile-navigation" class="absolute right-0 top-12 flex w-56 flex-col gap-1 rounded-2xl border border-[#E7E0D2] bg-white p-3 text-sm shadow-xl" aria-label="Mobile navigation">
                        <a class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold text-[#183E35] hover:bg-[#F2EEDF]" :href="cartUrl" @click="mobileMenuOpen = false"><span>Shopping bag</span><span v-if="cartCount > 0" class="rounded-full bg-[#183E35] px-2 py-0.5 text-[10px] text-white">{{ cartCount }}</span></a>
                        <a v-if="canShop" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-semibold text-[#183E35] hover:bg-[#F2EEDF]" :href="wishlistUrl" @click="mobileMenuOpen = false"><span>Wishlist</span><span v-if="wishlistCount" class="rounded-full bg-[#183E35] px-2 py-0.5 text-[10px] text-white">{{ wishlistCount }}</span></a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" href="#gifts" @click="mobileMenuOpen = false">Shop gifts</a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" href="#services" @click="mobileMenuOpen = false">Experiences</a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" href="#occasions" @click="mobileMenuOpen = false">By occasion</a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" href="#how-it-works" @click="mobileMenuOpen = false">How it works</a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" :href="sellersUrl" @click="mobileMenuOpen = false">Our sellers</a>
                        <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" href="#sellers" @click="mobileMenuOpen = false">For sellers</a>
                        <template v-if="isAuthenticated">
                            <span class="px-3 py-2 text-[#78847d]">Hi, {{ userName }}</span>
                            <a class="rounded-xl px-3 py-2.5 font-semibold text-[#183E35] hover:bg-[#F2EEDF]" :href="accountDashboardUrl">Go to dashboard</a>
                            <form method="post" :action="logoutUrl">
                                <input type="hidden" name="_token" :value="csrfToken">
                                <button class="w-full rounded-xl px-3 py-2.5 text-left font-semibold text-[#183E35] hover:bg-[#F2EEDF]" type="submit">Sign out</button>
                            </form>
                        </template>
                        <template v-else>
                            <a class="rounded-xl px-3 py-2.5 hover:bg-[#F2EEDF]" :href="loginUrl">Sign in</a>
                            <a class="rounded-xl bg-[#183E35] px-3 py-2.5 font-semibold text-white" :href="registerUrl">Create account</a>
                        </template>
                    </nav>
                </div>
            </div>
        </header>

        <p v-if="statusMessage" role="status" class="mx-auto mt-4 max-w-7xl rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-5 py-3 text-sm text-[#183E35]">{{ statusMessage }}</p>
        <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="translate-y-3 opacity-0" enter-to-class="translate-y-0 opacity-100" leave-active-class="transition duration-200 ease-in" leave-from-class="translate-y-0 opacity-100" leave-to-class="translate-y-2 opacity-0">
            <div v-if="cartFeedback" class="fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-3 rounded-2xl border bg-white px-4 py-3.5 text-sm shadow-[0_16px_50px_-20px_rgba(24,62,53,.45)]" :class="cartFeedbackError ? 'border-[#E4D2CF] text-[#A34434]' : 'border-[#D7E4D6] text-[#183E35]'" role="status" aria-live="polite">
                <span class="grid size-8 shrink-0 place-items-center rounded-full" :class="cartFeedbackError ? 'bg-[#FFF0EC]' : 'bg-[#EDF3EA]'" aria-hidden="true">{{ cartFeedbackError ? '!' : '✓' }}</span>
                <span class="font-medium">{{ cartFeedback }}</span>
                <a :href="cartUrl" class="ml-1 shrink-0 text-xs font-bold underline decoration-[#D9B879] underline-offset-4">View bag</a>
            </div>
        </Transition>

        <main>
            <section data-reveal class="mx-auto grid max-w-[90rem] items-center gap-10 px-5 pb-14 pt-10 sm:px-8 sm:pb-20 lg:grid-cols-[0.82fr_1.18fr] lg:gap-8 lg:px-12 lg:pb-24 lg:pt-16">
                <div class="max-w-xl">
                    <p class="mb-6 inline-flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.22em] text-[#8A7448]"><span class="h-px w-8 bg-[#D9B879]"></span> A better way to find a meaningful gift</p>
                    <h1 class="max-w-xl font-serif text-[3.4rem] leading-[0.99] tracking-[-0.045em] text-[#183E35] sm:text-7xl lg:text-[5.7rem]">Find the right gift.<br><span class="font-normal italic text-[#8A7448]">Make their day.</span></h1>
                    <p class="mt-7 max-w-md text-base leading-8 text-[#62685F] sm:text-lg">Giftmi is a Nigerian marketplace for thoughtful gifts and useful experiences. Compare offerings from approved sellers, pay securely with Paystack, and follow your order through delivery.</p>
                    <form class="mt-8 flex max-w-lg items-center gap-2 rounded-xl border border-[#DDD7C9] bg-white p-2 shadow-[0_16px_50px_-32px_rgba(24,62,53,.45)]" role="search" @submit.prevent="scrollToGifts">
                        <svg class="ml-3 size-5 shrink-0 text-[#839088]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.6"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        <label class="sr-only" for="gift-search">Search gifts, services, sellers and occasions</label>
                        <input id="gift-search" v-model="searchTerm" class="min-w-0 flex-1 border-0 bg-transparent px-1 py-2 text-sm outline-none placeholder:text-[#9ba49e] focus:ring-0" type="search" placeholder="Try flowers, birthdays or a seller">
                        <button class="shrink-0 rounded-lg bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#28584D]" type="submit">Explore</button>
                    </form>
                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-[11px] font-medium text-[#73776F] sm:text-xs">
                        <span class="inline-flex items-center gap-2"><span class="text-[#8A7448]">✓</span> Sellers and listings reviewed</span>
                        <span class="inline-flex items-center gap-2"><span class="text-[#8A7448]">✓</span> Secure Paystack payments</span>
                    </div>
                    <div class="mt-7 flex flex-wrap items-center gap-3"><a href="#occasions" class="inline-flex items-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:-translate-y-0.5 hover:bg-[#E7C98F]">Shop by occasion <span aria-hidden="true">→</span></a><a :href="sellersUrl" class="inline-flex items-center gap-2 rounded-full border border-[#D9D4C9] px-5 py-3 text-sm font-semibold text-[#315D52] transition hover:border-[#183E35] hover:bg-white">Meet our sellers</a></div>
                </div>

                <div data-reveal class="hero-art relative mx-auto min-h-[27rem] w-full max-w-[54rem] sm:min-h-[35rem] lg:min-h-[39rem]">
                    <div class="absolute inset-y-0 right-0 w-[79%] overflow-hidden rounded-[13rem_13rem_1.25rem_1.25rem] bg-[#E5D8BD]">
                        <img class="hero-art-image h-full w-full object-cover object-center" :src="'/images/giftmi-maker-packaging.jpg'" alt="A beautifully wrapped Giftmi order, ready to give" loading="eager" fetchpriority="high" decoding="async" @error="handleImageError">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#142D27]/45 via-transparent to-transparent"></div>
                        <p class="absolute bottom-7 right-7 max-w-[14rem] text-right font-serif text-2xl italic leading-tight text-white sm:bottom-10 sm:right-10 sm:text-3xl">Little things.<br>Big feelings.</p>
                    </div>
                    <div class="absolute bottom-[8%] left-0 w-[43%] overflow-hidden rounded-[1.25rem] border-[7px] border-[#FAF7EF] bg-[#DEE4D7] shadow-[0_24px_70px_-36px_rgba(20,45,39,.55)] sm:bottom-[7%] sm:border-[10px]">
                        <img class="aspect-[0.79] w-full object-cover" :src="'/images/occasion-wedding.jpg'" alt="A couple celebrating with a wedding bouquet" loading="lazy" decoding="async" @error="handleImageError">
                    </div>
                    <div class="hero-note absolute left-[4%] top-[9%] hidden max-w-48 border-l border-[#D9B879] bg-[#FAF7EF]/95 px-4 py-2 backdrop-blur sm:block">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#8A7448]">The Giftmi edit</p>
                        <p class="mt-1 font-serif text-lg italic text-[#183E35]">A good gift, made simple</p>
                    </div>
                    <p class="absolute bottom-1 right-0 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#8A7448] sm:bottom-0">Thoughtfully found · Joyfully given</p>
                </div>
            </section>

            <section id="occasions" data-reveal class="border-y border-[#E7E0D2] bg-[#F2EEDF]">
                <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-16">
                    <div class="mb-8 flex items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Start with the occasion</p><h2 class="mt-2 font-serif text-3xl tracking-tight sm:text-4xl">What are you celebrating?</h2><p class="mt-2 max-w-xl text-sm leading-6 text-[#78847d]">Choose a moment to find gifts and services that fit. Each occasion connects to the categories selected by our admin team.</p></div><button class="hidden shrink-0 text-sm font-semibold text-[#315D52] hover:text-[#8A7448] sm:block" type="button" @click="scrollToGifts">Browse all gifts →</button></div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <button v-for="occasion in occasions" :key="occasion.id" class="group flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white text-left transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_45px_-28px_rgba(24,62,53,.42)]" :class="selectedOccasion === String(occasion.id) ? 'border-[#183E35] ring-2 ring-[#183E35]/10' : ''" type="button" :aria-pressed="selectedOccasion === String(occasion.id)" @click="chooseOccasion(occasion)"><span class="relative block aspect-[4/3] w-full shrink-0 overflow-hidden bg-[#E8E2D4]"><img v-if="occasion.imageUrl" class="absolute inset-0 h-full w-full object-cover object-top transition duration-500 group-hover:scale-105" :src="occasion.imageUrl" :alt="`${occasion.name} celebration`" loading="lazy" decoding="async" @error="$event.target.style.display = 'none'"><span class="absolute inset-0 bg-gradient-to-t from-[#142D27]/45 via-transparent to-transparent"></span><span class="absolute bottom-3 left-3 grid size-9 place-items-center rounded-full border border-white/50 bg-[#FAF7EF]/90 text-lg shadow-sm">{{ occasion.icon || '✳' }}</span></span><span class="flex flex-1 flex-col p-4"><span class="block text-sm font-semibold text-[#183E35]">{{ occasion.name }}</span><span v-if="occasion.note" class="mt-1 block text-xs leading-5 text-[#879189]">{{ occasion.note }}</span><span v-if="occasion.categoryNames?.length" class="mt-3 flex flex-wrap gap-1.5"><span v-for="categoryName in occasion.categoryNames.slice(0, 2)" :key="categoryName" class="inline-flex rounded-full bg-[#F5EFDE] px-2.5 py-1 text-[9px] font-bold tracking-wide text-[#8A7448]">{{ categoryName }}</span><span v-if="occasion.categoryNames.length > 2" class="inline-flex rounded-full bg-[#F5EFDE] px-2.5 py-1 text-[9px] font-bold tracking-wide text-[#8A7448]">+{{ occasion.categoryNames.length - 2 }} more</span></span></span></button>
                        <p v-if="occasions.length === 0" class="col-span-full rounded-2xl border border-dashed border-[#DEDCCD] px-6 py-8 text-center text-sm text-[#78847d]">Occasions are being added. Browse all gifts while we get the collection ready.</p>
                    </div>
                </div>
            </section>

            <section id="gifts" data-reveal class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Thoughtful finds, all in one place</p><h2 class="mt-2 font-serif text-3xl tracking-tight sm:text-4xl">Find something they’ll love</h2><p class="mt-2 max-w-xl text-sm leading-6 text-[#78847d]">Browse products from approved sellers. Filter by category or occasion, then open a listing to check its price, options and delivery details.</p></div>
                    <button class="hidden shrink-0 text-sm font-semibold text-[#315D52] hover:text-[#8A7448] sm:block" type="button" @click="searchTerm = ''; selectedOccasion = ''; selectedCategory = ''">Clear filters</button>
                </div>
                <div v-if="categories.length" class="relative mb-7">
                    <div v-if="canScrollCategoriesBack" class="pointer-events-none absolute inset-y-0 left-0 z-10 w-14 bg-gradient-to-r from-[#FAF7EF] to-transparent"></div>
                    <div v-if="canScrollCategoriesForward" class="pointer-events-none absolute inset-y-0 right-0 z-10 w-20 bg-gradient-to-l from-[#FAF7EF] to-transparent"></div>
                    <button v-if="canScrollCategoriesBack" type="button" class="absolute left-1 top-1/2 z-20 grid size-9 -translate-y-1/2 place-items-center rounded-full border border-[#E7E0D2] bg-white/95 text-[#183E35] shadow-md transition hover:bg-[#183E35] hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35]" aria-label="Scroll to previous categories" @click="scrollCategories(-1)"><span aria-hidden="true">←</span></button>
                    <div ref="categoryRail" class="hide-scrollbar flex snap-x snap-mandatory gap-2 overflow-x-auto scroll-smooth py-1.5" role="group" aria-label="Filter gifts by category" @scroll="updateCategoryScroll">
                        <button type="button" class="flex min-h-11 shrink-0 snap-start items-center gap-2 rounded-full border px-5 text-sm font-semibold transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35]" :class="selectedCategory === '' ? 'border-[#183E35] bg-[#183E35] text-white shadow-[0_5px_16px_rgba(24,62,53,0.16)]' : 'border-[#E7E0D2] bg-white text-[#53645D] hover:-translate-y-0.5 hover:border-[#CBB47E] hover:shadow-sm'" :aria-pressed="selectedCategory === ''" @click="selectedCategory = ''">All gifts <span v-if="selectedCategory === ''" aria-hidden="true" class="text-[#D9B879]">✦</span></button>
                        <button v-for="category in categories" :key="category.slug" type="button" class="flex min-h-11 shrink-0 snap-start items-center gap-2.5 rounded-full border px-5 text-sm font-semibold transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35]" :class="selectedCategory === category.slug ? 'border-[#183E35] bg-[#183E35] text-white shadow-[0_5px_16px_rgba(24,62,53,0.16)]' : 'border-[#E7E0D2] bg-white text-[#53645D] hover:-translate-y-0.5 hover:border-[#CBB47E] hover:shadow-sm'" :aria-pressed="selectedCategory === category.slug" @click="selectedCategory = category.slug; selectedOccasion = ''">{{ category.name }}<span v-if="category.isSeasonal" class="rounded-full bg-[#F5EFDE] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#8A7448]">Seasonal</span><span v-if="selectedCategory === category.slug" aria-hidden="true" class="text-[#D9B879]">✦</span></button>
                    </div>
                    <button v-if="canScrollCategoriesForward" type="button" class="absolute right-1 top-1/2 z-20 grid size-9 -translate-y-1/2 place-items-center rounded-full border border-[#E7E0D2] bg-white/95 text-[#183E35] shadow-md transition hover:bg-[#183E35] hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35]" aria-label="Scroll to more categories" @click="scrollCategories(1)"><span aria-hidden="true">→</span></button>
                </div>
                <div class="grid grid-cols-2 items-stretch gap-4 md:grid-cols-4 md:gap-5">
                    <article v-for="gift in visibleGiftIdeas" :key="gift.id" class="group flex h-full min-w-0 flex-col">
                        <div class="listing-gallery relative aspect-[4/4.5] overflow-hidden rounded-2xl bg-[#F0E9D8]" data-listing-gallery="true" :data-listing-id="gift.id" :data-image-count="gift.images.length"><img class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105" :src="gift.images[imageIndexes[gift.id] || 0]" :alt="gift.name" loading="lazy" decoding="async" @error="handleImageError"><span class="absolute left-3 top-3 rounded-full bg-[#FAF7EF]/95 px-2.5 py-1.5 text-[10px] font-bold tracking-wide text-[#315D52] sm:text-xs">{{ categoryLabel(gift.category) }}</span><button v-if="canShop" class="absolute right-3 top-3 grid size-10 place-items-center rounded-full border border-white/70 bg-white/95 text-[#183E35] shadow-md backdrop-blur transition hover:scale-105 hover:bg-[#183E35] hover:text-white" type="button" :aria-pressed="wishlistedListingIds.has(gift.id)" :aria-label="wishlistedListingIds.has(gift.id) ? `Remove ${gift.name} from wishlist` : `Save ${gift.name} to wishlist`" title="Wishlist" @click="toggleWishlist($event, gift)"><svg class="size-[18px]" viewBox="0 0 24 24" :fill="wishlistedListingIds.has(gift.id) ? 'currentColor' : 'none'" aria-hidden="true"><path d="M20.8 8.7c0 4.1-8.8 10-8.8 10s-8.8-5.9-8.8-10A4.7 4.7 0 0 1 12 6.4a4.7 4.7 0 0 1 8.8 2.3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></button><span v-if="gift.images.length > 1" class="absolute bottom-2 right-2 rounded-full bg-[#183E35]/80 px-2 py-1 text-[9px] text-white">{{ (imageIndexes[gift.id] || 0) + 1 }} / {{ gift.images.length }}</span></div>
                        <div class="flex flex-1 flex-col px-0.5 pt-3"><p class="truncate text-[11px] font-medium text-[#89928b] sm:text-xs"><a :href="gift.sellerProfileUrl" class="hover:text-[#183E35] hover:underline">{{ gift.seller }}</a><button v-if="canShop" class="ml-2 font-semibold text-[#315D52] underline" type="button" @click="toggleFollow(gift)">{{ followedSellerIds.has(gift.sellerProfileId) ? 'Following' : 'Follow' }}</button></p><h3 class="mt-1 truncate text-sm font-semibold text-[#183E35] sm:text-base">{{ gift.name }}</h3><p class="mt-1 min-h-4 text-xs text-[#8A7448]"> <template v-if="gift.reviewCount">★ {{ Number(gift.rating).toFixed(1) }} <span class="text-[#89928B]">({{ gift.reviewCount }})</span></template></p><p class="mt-2 text-sm font-bold">{{ formatPrice(gift.price) }}</p>
                            <div class="mt-auto grid grid-cols-2 gap-2 pt-3">
                                <button v-if="gift.type === 'product' && gift.stockQuantity < 1" class="col-span-2 flex min-h-11 w-full cursor-not-allowed items-center justify-center rounded-full border border-[#DDD7C9] bg-[#F3F1E9] px-3 text-xs font-semibold text-[#73776F]" type="button" disabled aria-label="This product is sold out">Sold out</button>
                                <template v-else>
                                    <form class="min-w-0" method="post" :action="gift.cartUrl"><input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="buy_now" value="1"><button class="flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-full border border-[#D9B879] bg-[#F9F4E6] px-1.5 text-[9px] font-bold text-[#183E35] transition hover:bg-[#F0E5C9] sm:px-2 sm:text-[10px]" type="submit">Buy now</button></form>
                                    <form class="min-w-0" method="post" :action="gift.cartUrl" @submit.prevent="addToBag($event, gift)"><input type="hidden" name="_token" :value="csrfToken"><button class="flex min-h-11 w-full items-center justify-center gap-1 whitespace-nowrap rounded-full bg-[#183E35] px-1.5 text-[9px] font-bold text-white transition hover:bg-[#28584D] disabled:cursor-wait disabled:opacity-70 sm:px-2 sm:text-[10px]" :disabled="addingListingId === gift.id" type="submit"><span>{{ addingListingId === gift.id ? 'Adding…' : recentlyAddedListingId === gift.id ? 'Added' : 'Add to bag' }}</span><span aria-hidden="true">{{ addingListingId === gift.id ? '' : recentlyAddedListingId === gift.id ? '✓' : '+' }}</span></button></form>
                                </template>
                            </div>
                        </div>
                    </article>
                    <p v-if="visibleGiftIdeas.length === 0" class="col-span-full rounded-2xl border border-dashed border-[#DEDCCD] px-6 py-10 text-center text-sm leading-6 text-[#78847d]">{{ giftIdeas.length === 0 ? 'There are no products to show yet. Meet our sellers or browse their services while new listings are reviewed.' : 'No gifts match those filters. Try another search or clear the filters to see more.' }}</p>
                </div>
                <div class="mt-9 text-center"><a class="inline-flex items-center gap-2 rounded-full border border-[#cbd4ca] px-6 py-3 text-sm font-semibold text-[#315D52] transition hover:border-[#183E35] hover:bg-[#f3f5f0]" href="#services">Explore experiences too <span aria-hidden="true">→</span></a></div>
            </section>

            <section id="services" data-reveal class="bg-[#183E35] text-white">
                <div class="mx-auto grid max-w-7xl gap-10 px-5 py-16 lg:grid-cols-[0.8fr_1.2fr] lg:items-center lg:px-8 lg:py-20">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#D9B879]">Give more than a thing</p><h2 class="mt-3 max-w-md font-serif text-3xl leading-tight tracking-tight sm:text-4xl">Give them a day to remember.</h2><p class="mt-4 max-w-md text-sm leading-7 text-[#d1ddd5]">Browse services and experiences offered by Giftmi sellers, from event help to personal services. Each listing includes the details you need before you book.</p><a href="#how-it-works" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:-translate-y-0.5 hover:bg-[#E7C98F]">How booking works <span aria-hidden="true">→</span></a></div>
                    <div v-if="experiences.length" class="grid grid-cols-2 gap-3 sm:gap-4">
                        <article v-for="(experience, index) in experiences" :key="experience.id" class="overflow-hidden rounded-2xl bg-white/10" :class="{ 'mt-7 sm:mt-10': index === 1 }"><div class="listing-gallery relative" data-listing-gallery="true" :data-listing-id="experience.id" :data-image-count="experience.images.length"><img class="aspect-[1.3] w-full object-cover" :src="experience.images[imageIndexes[experience.id] || 0]" :alt="experience.alt" loading="lazy" decoding="async" @error="handleImageError"><button v-if="canShop" class="absolute right-3 top-3 grid size-9 place-items-center rounded-full bg-white/95 text-[#183E35]" type="button" :aria-pressed="wishlistedListingIds.has(experience.id)" :aria-label="wishlistedListingIds.has(experience.id) ? 'Remove from wishlist' : 'Save to wishlist'" @click="toggleWishlist($event, experience)"><svg class="size-4" viewBox="0 0 24 24" :fill="wishlistedListingIds.has(experience.id) ? 'currentColor' : 'none'" aria-hidden="true"><path d="M20.8 8.7c0 4.1-8.8 10-8.8 10s-8.8-5.9-8.8-10A4.7 4.7 0 0 1 12 6.4a4.7 4.7 0 0 1 8.8 2.3Z" stroke="currentColor" stroke-width="1.6"/></svg></button></div><div class="p-4 sm:p-5"><p class="text-xs font-medium text-[#bed0c4]"><a :href="experience.sellerProfileUrl" class="hover:text-white hover:underline">{{ experience.sellerName }}</a><button v-if="canShop" class="ml-2 text-[#D9B879] underline" type="button" @click="toggleFollow(experience)">{{ followedSellerIds.has(experience.sellerProfileId) ? 'Following' : 'Follow' }}</button> · {{ experience.description }}</p><h3 class="mt-1 font-serif text-lg sm:text-xl">{{ experience.name }}</h3><p class="mt-1 text-[11px] text-[#bed0c4]">{{ experience.durationMinutes }} min · {{ experience.serviceLocation }}</p><p v-if="experience.reviewCount" class="mt-1 text-xs text-[#D9B879]">★ {{ Number(experience.rating).toFixed(1) }} ({{ experience.reviewCount }})</p><p class="mt-2 text-sm font-semibold text-[#D9B879]">{{ formatPrice(experience.price) }}</p><div class="mt-4 grid grid-cols-2 gap-2"><form class="min-w-0" method="post" :action="experience.cartUrl"><input type="hidden" name="_token" :value="csrfToken"><input type="hidden" name="buy_now" value="1"><button class="flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-full bg-[#D9B879] px-1.5 text-[9px] font-bold text-[#183E35] transition hover:bg-[#E7C98F] sm:px-2 sm:text-[10px]" type="submit">Buy now</button></form><form class="min-w-0" method="post" :action="experience.cartUrl" @submit.prevent="addToBag($event, experience)"><input type="hidden" name="_token" :value="csrfToken"><button class="flex min-h-11 w-full items-center justify-center gap-1 whitespace-nowrap rounded-full border border-white/30 px-1.5 text-[9px] font-bold text-white transition hover:bg-white/10 disabled:cursor-wait disabled:opacity-70 sm:px-2 sm:text-[10px]" :disabled="addingListingId === experience.id" type="submit"><span>{{ addingListingId === experience.id ? 'Adding…' : recentlyAddedListingId === experience.id ? 'Added' : 'Add to bag' }}</span><span aria-hidden="true">{{ addingListingId === experience.id ? '' : recentlyAddedListingId === experience.id ? '✓' : '+' }}</span></button></form></div></div></article>
                    </div>
                    <div v-else class="rounded-2xl border border-white/15 bg-white/5 p-7 sm:p-9"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#D9B879]">Services from our sellers</p><h3 class="mt-3 font-serif text-2xl">{{ hasPublishedServices ? 'Find a service for the occasion.' : 'Useful help for a moment that matters.' }}</h3><p class="mt-2 max-w-md text-sm leading-6 text-[#d1ddd5]">{{ hasPublishedServices ? 'No services match these filters. Clear your search to see all published services.' : 'Our sellers have not published services yet. Browse gifts from approved sellers while new services are reviewed.' }}</p><button v-if="hasPublishedServices" type="button" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#E7C98F] underline underline-offset-4" @click="searchTerm = ''; selectedOccasion = ''">Show all services <span aria-hidden="true">→</span></button><a v-else href="#gifts" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#E7C98F] underline underline-offset-4">Browse gifts <span aria-hidden="true">→</span></a></div>
                </div>
            </section>

            <section id="how-it-works" data-reveal class="mx-auto max-w-7xl scroll-mt-24 px-5 py-16 lg:px-8 lg:py-20">
                <div class="mb-8 max-w-2xl"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">A clear, simple way to shop</p><h2 class="mt-2 font-serif text-3xl tracking-tight text-[#183E35] sm:text-4xl">How Giftmi works</h2><p class="mt-3 text-sm leading-7 text-[#78847d]">Shop for someone you love, or bring your own products and services to a new audience.</p></div>
                <div class="grid gap-5 lg:grid-cols-2">
                    <article class="overflow-hidden rounded-[1.75rem] border border-[#E7E0D2] bg-white p-6 sm:p-8">
                        <div class="flex items-center justify-between gap-4"><div><p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#8A7448]">For customers</p><h3 class="mt-2 font-serif text-2xl text-[#183E35]">Find it. Order it. Follow it home.</h3></div><span class="grid size-12 shrink-0 place-items-center rounded-full bg-[#F2EEDF] text-xl text-[#8A7448]" aria-hidden="true">♡</span></div>
                        <ol class="mt-7 space-y-5">
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#183E35] text-xs font-bold text-white">1</span><div><h4 class="text-sm font-semibold text-[#343A34]">Browse gifts, services and sellers</h4><p class="mt-1 text-xs leading-5 text-[#78847d]">Search or start with an occasion. Read each listing for price, options and delivery details.</p></div></li>
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#183E35] text-xs font-bold text-white">2</span><div><h4 class="text-sm font-semibold text-[#343A34]">Add to your bag and check out</h4><p class="mt-1 text-xs leading-5 text-[#78847d]">Add items before you sign in. At checkout, create or sign in to a customer account, enter your delivery details and pay securely with Paystack.</p></div></li>
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#183E35] text-xs font-bold text-white">3</span><div><h4 class="text-sm font-semibold text-[#343A34]">Track the order and confirm delivery</h4><p class="mt-1 text-xs leading-5 text-[#78847d]">Get your receipt by email, follow seller updates in your dashboard, then confirm when your order arrives.</p></div></li>
                        </ol>
                        <a :href="registerUrl" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#28584D]">Create a customer account <span aria-hidden="true">→</span></a>
                    </article>
                    <article class="overflow-hidden rounded-[1.75rem] border border-[#D9B879]/50 bg-[#183E35] p-6 text-white sm:p-8">
                        <div class="flex items-center justify-between gap-4"><div><p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#D9B879]">For sellers</p><h3 class="mt-2 font-serif text-2xl">Set up your shop on Giftmi.</h3></div><span class="grid size-12 shrink-0 place-items-center rounded-full bg-white/10 text-xl text-[#E7C98F]" aria-hidden="true">✦</span></div>
                        <ol class="mt-7 space-y-5">
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full border border-white/25 text-xs font-bold text-[#E7C98F]">1</span><div><h4 class="text-sm font-semibold">Create an account and apply</h4><p class="mt-1 text-xs leading-5 text-white/70">Tell us about your business and submit your details for Giftmi’s review.</p></div></li>
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full border border-white/25 text-xs font-bold text-[#E7C98F]">2</span><div><h4 class="text-sm font-semibold">Add your products or services</h4><p class="mt-1 text-xs leading-5 text-white/70">After approval, create listings. Giftmi reviews each one before it appears in the marketplace.</p></div></li>
                            <li class="flex gap-4"><span class="grid size-8 shrink-0 place-items-center rounded-full border border-white/25 text-xs font-bold text-[#E7C98F]">3</span><div><h4 class="text-sm font-semibold">Manage orders and delivery</h4><p class="mt-1 text-xs leading-5 text-white/70">Manage orders from your dashboard and deliver within five days. Request eligible earnings as soon as the customer confirms delivery. Giftmi can send the payout to Paystack once it is reviewed; Paystack processing determines when funds arrive.</p></div></li>
                        </ol>
                        <a :href="sellerApplicationUrl" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:-translate-y-0.5 hover:bg-[#E7C98F]">{{ isAdministrator ? 'Open admin dashboard' : (isAuthenticated ? 'Apply to sell' : 'Start a seller application') }} <span aria-hidden="true">→</span></a>
                    </article>
                </div>
                <p class="mt-5 text-xs leading-5 text-[#89928B]">Sellers arrange delivery for their own orders, which should arrive within five days. Delivery fees and service details are shown before you pay.</p>
            </section>

            <section data-reveal class="mx-auto max-w-7xl px-5 pb-16 lg:px-8 lg:pb-20">
                <div class="grid overflow-hidden rounded-[2rem] bg-[#F0E9D8] lg:grid-cols-2">
                    <div class="flex flex-col items-start justify-center p-7 sm:p-10 lg:p-14"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Discover the businesses on Giftmi</p><h2 class="mt-3 max-w-md font-serif text-3xl leading-tight tracking-tight text-[#183E35] sm:text-4xl">Get to know our sellers.</h2><p class="mt-4 max-w-md text-sm leading-7 text-[#6f7468]">Visit seller profiles to see their products and services, find their city and state, read customer reviews and follow shops you want to revisit.</p><a :href="sellersUrl" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#315D52] hover:text-[#8A7448]">Meet our sellers <span aria-hidden="true">→</span></a></div>
                    <div class="min-h-64 bg-[#ded0bd] sm:min-h-80"><img class="h-full min-h-64 w-full object-cover sm:min-h-80" :src="'/images/giftmi-personal-gift.jpg'" alt="A thoughtfully arranged gift of fragrance and flowers" loading="lazy" decoding="async" @error="handleImageError"></div>
                </div>
            </section>

            <section id="sellers" data-reveal class="border-y border-[#E7E0D2] bg-[#F2EEDF]"><div class="mx-auto grid max-w-7xl gap-8 px-5 py-14 sm:py-16 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8"><div class="max-w-2xl"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">For businesses ready to grow</p><h2 class="mt-2 font-serif text-3xl tracking-tight text-[#183E35] sm:text-4xl">Sell on Giftmi.</h2><p class="mt-3 text-sm leading-7 text-[#78847d]">Apply to join as a seller. Once approved, publish products or services, manage orders from your dashboard and request eligible earnings after the customer confirms delivery. Giftmi can send reviewed payouts to Paystack right away.</p></div><a :href="sellerApplicationUrl" class="inline-flex w-fit items-center gap-2 rounded-full bg-[#183E35] px-6 py-3.5 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#28584D]">{{ isAdministrator ? 'Admin dashboard' : (isAuthenticated ? 'Apply to sell' : 'Apply to sell') }} <span aria-hidden="true">→</span></a></div></section>

            <section data-reveal class="mx-auto max-w-7xl px-5 py-14 lg:px-8"><div class="grid gap-6 text-center sm:grid-cols-3 sm:gap-8"><div><span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F0E9D8] text-xl text-[#8A7448]" aria-hidden="true">♡</span><h3 class="mt-3 text-sm font-bold text-[#183E35]">Thoughtful finds</h3><p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#89928b]">Products and services to help you celebrate the people who matter.</p></div><div><span class="mx-auto grid size-12 place-items-center rounded-full bg-[#e8efe7] text-xl text-[#315D52]" aria-hidden="true">✦</span><h3 class="mt-3 text-sm font-bold text-[#183E35]">Clear order updates</h3><p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#89928b]">See seller delivery updates and keep your receipts in your account.</p></div><div><span class="mx-auto grid size-12 place-items-center rounded-full bg-[#f5efdc] text-xl text-[#8A7448]" aria-hidden="true">⌂</span><h3 class="mt-3 text-sm font-bold text-[#183E35]">Seller-led delivery</h3><p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#89928b]">See delivery information on the listing and at checkout.</p></div></div></section>
        </main>

        <footer class="bg-[#122D27] text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr] lg:px-8 lg:py-14">
                <div><a :href="homeUrl" class="inline-flex rounded-xl bg-[#FAF7EF] p-1" aria-label="Giftmi home"><img :src="logoUrl" alt="Giftmi — Make Every Moment Giftable" class="h-14 w-auto object-contain"></a><p class="mt-3 max-w-xs text-sm leading-6 text-[#bdc9c1]">Make every moment giftable. Thoughtful gifts and memorable experiences, made closer to home.</p></div>
                <div><h2 class="text-xs font-bold uppercase tracking-[0.14em] text-[#D9B879]">Discover</h2><ul class="mt-4 flex flex-col gap-3 text-sm text-[#d4ded8]"><li><a class="hover:text-white" href="#gifts">Shop gifts</a></li><li><a class="hover:text-white" href="#services">Experiences</a></li><li><a class="hover:text-white" href="#occasions">Occasions</a></li></ul></div>
                <div><h2 class="text-xs font-bold uppercase tracking-[0.14em] text-[#D9B879]">Your account</h2><ul class="mt-4 flex flex-col gap-3 text-sm text-[#d4ded8]"><li><a class="hover:text-white" :href="registerUrl">Create account</a></li><li><a class="hover:text-white" :href="loginUrl">Sign in</a></li><li><a class="hover:text-white" href="#sellers">Sell with us</a></li></ul></div>
                <div><h2 class="text-xs font-bold uppercase tracking-[0.14em] text-[#D9B879]">The Giftmi promise</h2><p class="mt-4 text-sm leading-6 text-[#d4ded8]">A little more thought. A lot more meaning. Made to celebrate the people who matter.</p></div>
            </div>
            <div class="border-t border-white/10"><div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-5 text-xs text-[#aabbb1] sm:flex-row sm:items-center sm:justify-between lg:px-8"><span>© {{ currentYear }} Giftmi. Make Every Moment Giftable.</span><span>Made with care in Nigeria.</span></div></div>
        </footer>
    </div>
</template>
