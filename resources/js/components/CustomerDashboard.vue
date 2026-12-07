<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ page: { type: Object, required: true } });
const firstName = computed(() => props.page.customerName?.trim().split(/\s+/)[0] || 'there');
const cartItems = ref(props.page.cartItems.map((item) => ({ ...item, savedQuantity: item.quantity, isSaving: false, isRemoving: false })));
const cartCount = computed(() => cartItems.value.reduce((sum, item) => sum + item.quantity, 0));
const cartTotal = computed(() => cartItems.value.reduce((sum, item) => sum + item.price * item.quantity, 0));
const followedSellers = ref([...(props.page.followedSellers ?? [])]);
const unfollowingSellerId = ref(null);
const feedback = ref('');
const feedbackError = ref(false);
const navigation = computed(() => [
    { label: 'Overview', href: '#overview', mark: '◫' },
    { label: 'My shopping bag', href: '#cart', mark: '▱', count: cartCount.value },
    { label: 'Wishlist', href: '#wishlist', mark: '♡', count: props.page.counts.wishlist },
    { label: 'Following', href: '#following', mark: '◇' },
    { label: 'Orders', href: '#orders', mark: '▤', count: props.page.counts.orders },
    { label: 'Support', href: '#support', mark: '?' },
    { label: props.page.sellerPortalLabel, href: props.page.sellerPortalUrl, mark: '◇' },
]);
const quantityTimers = new Map();
let feedbackTimer;

function formatPrice(price) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 }).format(Number(price));
}

function showFeedback(message, isError = false) {
    feedback.value = message;
    feedbackError.value = isError;
    window.clearTimeout(feedbackTimer);
    feedbackTimer = window.setTimeout(() => { feedback.value = ''; }, 3200);
}

async function unfollowSeller(seller) {
    if (unfollowingSellerId.value === seller.id) return;
    unfollowingSellerId.value = seller.id;

    try {
        const response = await fetch(seller.unfollowUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': props.page.csrfToken },
        });
        if (!response.ok) throw new Error('We couldn’t update your followed sellers. Please try again.');
        followedSellers.value = followedSellers.value.filter((followedSeller) => followedSeller.id !== seller.id);
        showFeedback(`You unfollowed ${seller.name}.`);
    } catch (error) {
        showFeedback(error instanceof Error ? error.message : 'We couldn’t update your followed sellers.', true);
    } finally {
        unfollowingSellerId.value = null;
    }
}

function changeQuantity(item, difference) {
    if (!item.available || item.isRemoving) return;
    const nextQuantity = Math.min(item.stock, Math.max(1, item.quantity + difference));
    if (nextQuantity === item.quantity) return;
    item.quantity = nextQuantity;
    scheduleQuantitySave(item);
}

function scheduleQuantitySave(item) {
    window.clearTimeout(quantityTimers.get(item.id));
    quantityTimers.set(item.id, window.setTimeout(() => {
        quantityTimers.delete(item.id);
        void saveQuantity(item);
    }, 280));
}

async function saveQuantity(item) {
    if (item.isSaving || item.quantity === item.savedQuantity) return;
    item.isSaving = true;
    const submittedQuantity = item.quantity;
    try {
        const response = await fetch(item.updateUrl, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': props.page.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ quantity: submittedQuantity }),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'We couldn’t update your bag. Please try again.');
        item.savedQuantity = result.quantity;
        showFeedback('Your bag has been updated.');
    } catch (error) {
        if (item.quantity === submittedQuantity) item.quantity = item.savedQuantity;
        showFeedback(error instanceof Error ? error.message : 'We couldn’t update your bag.', true);
    } finally {
        item.isSaving = false;
        if (item.quantity !== item.savedQuantity) scheduleQuantitySave(item);
    }
}

async function removeItem(item) {
    window.clearTimeout(quantityTimers.get(item.id));
    quantityTimers.delete(item.id);
    item.isRemoving = true;
    try {
        const response = await fetch(item.deleteUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': props.page.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'We couldn’t remove that item. Please try again.');
        cartItems.value = cartItems.value.filter((cartItem) => cartItem.id !== item.id);
        showFeedback('Item removed from your bag.');
    } catch (error) {
        showFeedback(error instanceof Error ? error.message : 'We couldn’t remove that item.', true);
    } finally {
        item.isRemoving = false;
    }
}

onBeforeUnmount(() => {
    quantityTimers.forEach((timer) => window.clearTimeout(timer));
    window.clearTimeout(feedbackTimer);
});
</script>

<template>
    <div class="min-h-screen bg-[#FAF7EF] lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="bg-[#183E35] text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
            <div class="flex items-center justify-between px-5 py-4 lg:block lg:px-5 lg:py-7">
                <div>
                    <a :href="page.homeUrl" class="inline-flex items-center rounded-xl bg-[#FAF7EF] px-3 py-2 shadow-sm ring-1 ring-white/10" aria-label="Giftmi home">
                        <img :src="'/images/giftmi-wordmark.svg'" alt="Giftmi" class="h-9 w-[11.5rem] object-contain object-left">
                    </a>
                    <div class="mt-5 hidden items-center gap-3 lg:flex">
                        <span class="grid size-9 place-items-center rounded-xl border border-[#D9B879]/20 bg-white/5 text-lg text-[#D9B879]" aria-hidden="true">♡</span>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[.2em] text-white/40">Giftmi platform</p>
                            <p class="mt-0.5 text-xs font-semibold tracking-wide text-white/85">Customer account</p>
                        </div>
                    </div>
                </div>
                <form class="lg:hidden" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full border border-white/20 px-3 py-2 text-[11px] font-semibold text-white/85" type="submit">Sign out</button></form>
            </div>
            <p class="hidden px-6 pt-7 text-[10px] font-semibold uppercase tracking-[.2em] text-white/40 lg:block">Your account</p>
            <nav class="workspace-sidebar-nav flex gap-2 overflow-x-auto px-4 pb-4 lg:mt-3 lg:grid lg:flex-1 lg:auto-rows-min lg:content-start lg:overflow-x-hidden lg:overflow-y-auto lg:px-3 lg:pb-4" aria-label="Customer account">
                <a v-for="item in navigation" :key="item.label" :href="item.href" class="flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-3 text-sm text-white/70 transition hover:bg-white/10 hover:text-white lg:w-full"><span class="text-base text-[#D9B879]">{{ item.mark }}</span>{{ item.label }}<span v-if="item.count" class="ml-auto rounded-full bg-[#D9B879]/15 px-2 py-0.5 text-[10px] font-bold text-[#E8CC93]">{{ item.count }}</span></a>
            </nav>
            <div class="hidden border-t border-white/10 px-5 py-5 lg:mt-auto lg:block"><a :href="page.homeUrl" class="text-xs text-white/55 hover:text-white">Continue shopping ↗</a><form class="mt-4" method="post" :action="page.logoutUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="text-xs font-semibold text-white/75 hover:text-[#D9B879]" type="submit">Sign out →</button></form></div>
        </aside>

        <main id="overview" class="min-w-0 px-5 py-8 sm:px-8 lg:px-10 lg:py-10">
            <header class="flex flex-wrap items-end justify-between gap-5 border-b border-[#E7E0D2] pb-7">
                <div><p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#8A7448]">Your Giftmi account</p><h1 class="mt-3 font-serif text-4xl tracking-tight text-[#183E35] sm:text-5xl">Welcome back, {{ firstName }}.</h1><p class="mt-3 text-sm text-[#73776F]">Your saved finds, shopping bag, and orders—all in one place.</p></div>
                <a :href="page.homeUrl" class="rounded-full border border-[#DCD6C9] px-4 py-2 text-xs font-semibold text-[#183E35] hover:border-[#183E35]">Explore the marketplace →</a>
            </header>

            <p v-if="page.statusMessage" role="status" class="mt-6 rounded-2xl border border-[#C7D7C7] bg-[#EDF3EA] px-5 py-4 text-sm text-[#183E35]">{{ page.statusMessage }}</p>

            <section class="mt-7 grid gap-4 sm:grid-cols-3">
                <article v-for="stat in [{ label: 'In your bag', value: cartCount }, { label: 'Saved for later', value: page.counts.wishlist }, { label: 'Orders placed', value: page.counts.orders }]" :key="stat.label" class="rounded-2xl border border-[#E7E0D2] bg-white p-5"><p class="text-xs font-semibold text-[#73776F]">{{ stat.label }}</p><p class="mt-4 font-serif text-4xl text-[#183E35]">{{ stat.value }}</p></article>
            </section>

            <section id="cart" class="mt-9 scroll-mt-6 rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="flex items-end justify-between gap-4 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Ready when you are</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">My shopping bag</h2></div><span class="text-xs text-[#89928B]">{{ cartCount }} items</span></div>
                <div v-if="cartItems.length" class="divide-y divide-[#F0ECE4]">
                    <article v-for="item in cartItems" :key="item.id" class="grid gap-4 px-5 py-5 sm:grid-cols-[5rem_1fr_auto] sm:items-center sm:px-6">
                        <img :src="item.imageUrl" :alt="item.title" class="aspect-square w-20 rounded-xl bg-[#F2EEDF] object-cover">
                        <div><p class="text-[10px] font-semibold uppercase tracking-wide text-[#89928B]"><a v-if="item.sellerProfileUrl" :href="item.sellerProfileUrl" class="hover:text-[#183E35] hover:underline">{{ item.seller }}</a><span v-else>{{ item.seller }}</span></p><h3 class="mt-1 font-serif text-lg text-[#183E35]">{{ item.title }}</h3><p class="mt-1 text-sm font-semibold">{{ formatPrice(item.price) }}</p><p v-if="!item.available" class="mt-2 text-xs text-[#A33C32]">This item is no longer available in the catalog.</p></div>
                        <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                            <div v-if="item.available" class="inline-flex items-center rounded-full border border-[#DDD7C9] bg-[#FCFBF8] p-1" :aria-label="`Quantity controls for ${item.title}`">
                                <button type="button" class="grid size-9 place-items-center rounded-full text-[#183E35] transition hover:bg-[#F0EBDD] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35] disabled:cursor-not-allowed disabled:text-[#C9C8C0]" :disabled="item.quantity <= 1 || item.isRemoving" :aria-label="`Decrease ${item.title} quantity`" @click="changeQuantity(item, -1)"><svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></button>
                                <output class="min-w-9 px-1 text-center text-sm font-semibold tabular-nums text-[#242824]" :aria-label="`Quantity ${item.quantity}`" aria-live="polite">{{ item.quantity }}</output>
                                <button type="button" class="grid size-9 place-items-center rounded-full text-[#183E35] transition hover:bg-[#F0EBDD] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35] disabled:cursor-not-allowed disabled:text-[#C9C8C0]" :disabled="item.quantity >= item.stock || item.isRemoving" :aria-label="`Increase ${item.title} quantity`" @click="changeQuantity(item, 1)"><svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></button>
                            </div>
                            <span v-if="item.isSaving" class="text-[10px] text-[#89928B]" role="status">Saving…</span>
                            <span class="min-w-24 text-right text-sm font-bold tabular-nums text-[#183E35]">{{ formatPrice(item.price * item.quantity) }}</span>
                            <button class="rounded-full border border-[#E4D2CF] px-3 py-2 text-xs font-semibold text-[#A34434] transition hover:bg-[#FFF0EC] disabled:opacity-50" type="button" :disabled="item.isRemoving || item.isSaving" @click="removeItem(item)">{{ item.isRemoving ? 'Removing…' : 'Remove' }}</button>
                        </div>
                    </article>
                    <div class="flex items-center justify-between border-t border-[#EEE9DF] px-5 py-4 sm:px-6"><span class="text-xs font-semibold text-[#73776F]">Bag subtotal</span><span class="text-sm font-bold text-[#183E35]">{{ formatPrice(cartTotal) }}</span></div>
                </div>
                <div v-else class="px-6 py-10 text-center"><h3 class="font-serif text-xl text-[#183E35]">Your bag is waiting for something lovely.</h3><p class="mt-2 text-xs text-[#89928B]">Add a published product or experience from the marketplace and it will stay here for your next visit.</p><a :href="page.homeUrl" class="mt-5 inline-flex rounded-full bg-[#183E35] px-4 py-2.5 text-xs font-semibold text-white">Find a gift →</a></div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEE9DF] px-5 py-4 sm:px-6"><p class="text-[11px] text-[#89928B]">Your bag is saved to your account.</p><a v-if="cartItems.length" :href="page.checkoutUrl" class="rounded-full bg-[#183E35] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#28584D]">Continue to checkout →</a></div>
            </section>

            <section id="wishlist" class="mt-8 scroll-mt-6 rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="flex items-end justify-between gap-4 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">A little inspiration</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Wishlist</h2></div><span class="text-xs text-[#89928B]">{{ page.counts.wishlist }} saved</span></div>
                <div v-if="page.wishlistItems.length" class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3 sm:p-6">
                    <article v-for="item in page.wishlistItems" :key="item.id" class="overflow-hidden rounded-xl border border-[#EEE9DF]"><img :src="item.imageUrl" :alt="item.title" class="aspect-[1.5] w-full bg-[#F2EEDF] object-cover"><div class="p-4"><p class="text-[10px] text-[#89928B]"><a v-if="item.sellerProfileUrl" :href="item.sellerProfileUrl" class="hover:text-[#183E35] hover:underline">{{ item.seller }}</a><span v-else>{{ item.seller }}</span></p><h3 class="mt-1 font-serif text-lg text-[#183E35]">{{ item.title }}</h3><p class="mt-2 text-sm font-semibold">{{ formatPrice(item.price) }}</p><p v-if="!item.available" class="mt-2 text-xs text-[#A33C32]">Currently unavailable</p><div class="mt-4 flex gap-2"><form v-if="item.available && item.addToCartUrl" method="post" :action="item.addToCartUrl"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full bg-[#183E35] px-3 py-2 text-[10px] font-semibold text-white" type="submit">Add to bag</button></form><form method="post" :action="item.removeUrl"><input type="hidden" name="_token" :value="page.csrfToken"><input type="hidden" name="_method" value="DELETE"><button class="rounded-full border border-[#DCD6C9] px-3 py-2 text-[10px] font-semibold text-[#53645d]" type="submit">Remove</button></form></div></div></article>
                </div>
                <div v-else class="px-6 py-10 text-center"><h3 class="font-serif text-xl text-[#183E35]">Keep the gifts you love close.</h3><p class="mt-2 text-xs text-[#89928B]">Save a gift from the marketplace and it will appear here.</p></div>
            </section>

            <section id="orders" class="mt-8 scroll-mt-6 rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Your purchase history</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Orders I placed</h2><p class="mt-1 text-xs text-[#89928B]">Orders for your shop appear separately in Seller studio.</p></div>
                <div v-if="page.orders.length" class="divide-y divide-[#F0ECE4]">
                    <article v-for="order in page.orders" :key="order.id" class="px-5 py-5 sm:px-6"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-[10px] font-bold uppercase tracking-wide text-[#8A7448]">{{ order.id }} · {{ order.placedAt || 'Processing' }}</p><p class="mt-1 text-sm font-semibold text-[#343A34]">{{ order.items.map((item) => `${item.title} × ${item.quantity}`).join(', ') }}</p><p class="mt-1 text-xs text-[#89928B]">{{ order.status }} · Payment {{ order.paymentStatus }}<span v-if="order.requestedDeliveryDate"> · Arrival by {{ order.requestedDeliveryDate }}<span v-if="order.rushDelivery"> · Priority delivery</span></span></p><a v-if="order.receiptUrl" :href="order.receiptUrl" class="mt-3 inline-block text-xs font-semibold text-[#315D52] underline underline-offset-4">View receipt and delivery status →</a><a v-else-if="order.continueUrl" :href="order.continueUrl" class="mt-3 inline-flex rounded-full bg-[#183E35] px-4 py-2 text-xs font-semibold text-white">Continue to checkout →</a></div><p class="text-sm font-bold text-[#183E35]">{{ formatPrice(order.total) }}</p></div><div v-if="order.receiptUrl && order.deliveries.length" class="mt-4 grid gap-2 sm:grid-cols-2"><section v-for="delivery in order.deliveries" :key="delivery.id" class="rounded-xl bg-[#F7F5EF] p-3"><div class="flex justify-between gap-2 text-xs"><strong>{{ delivery.seller }}</strong><span>{{ delivery.deliveryMethod === 'shipbubble' ? delivery.courierStatus : delivery.status }}</span></div><a v-if="delivery.trackingUrl" :href="delivery.trackingUrl" target="_blank" rel="noopener" class="mt-2 inline-block text-xs font-semibold underline">Track courier ↗</a><form v-if="delivery.rawStatus === 'delivered' && !delivery.confirmed" method="post" :action="delivery.confirmUrl" class="mt-3" data-confirm-action data-confirm-title="Confirm delivery received?" data-confirm-message="Confirm you have received this seller’s delivery. This can only be confirmed once and will release the seller’s payout eligibility." data-confirm-button="Yes, confirm delivery" data-confirm-eyebrow="Delivery confirmation" data-confirm-icon="✓"><input type="hidden" name="_token" :value="page.csrfToken"><button class="rounded-full bg-[#183E35] px-3 py-2 text-[10px] font-semibold text-white">Confirm delivery</button></form><p v-else-if="delivery.confirmed" class="mt-2 text-[10px] font-semibold text-[#315D52]">Delivery confirmed</p><details v-if="delivery.reportUrl" class="mt-3 border-t border-[#E7E0D2] pt-3"><summary class="cursor-pointer text-[10px] font-semibold text-[#A34434]">Report an issue with this order</summary><form method="post" :action="delivery.reportUrl" class="mt-3 grid gap-2"><input type="hidden" name="_token" :value="page.csrfToken"><select name="reason" required class="rounded-lg border border-[#DDD7C9] bg-white px-3 py-2 text-xs"><option value="">Choose a reason</option><option value="damaged_item">Item arrived damaged</option><option value="wrong_or_missing_item">Wrong or missing item</option><option value="not_as_described">Item or service was not as described</option><option value="service_not_delivered">Service was not delivered</option><option value="delivery_problem">Delivery was late or not completed</option><option value="seller_communication">Seller communication or conduct</option><option value="other">Other issue with this order</option></select><textarea name="message" required minlength="10" maxlength="5000" rows="3" class="rounded-lg border border-[#DDD7C9] bg-white px-3 py-2 text-xs" placeholder="Tell us what happened with this order"></textarea><button class="w-fit rounded-full border border-[#D7B5AE] px-3 py-2 text-[10px] font-semibold text-[#A34434]">Send issue report</button></form></details></section></div><div v-if="order.receiptUrl" class="mt-4 grid gap-3 sm:grid-cols-2"> <section v-for="item in order.items.filter((line) => line.reviewUrl)" :key="item.title" class="rounded-xl border border-[#EEE9DF] p-3"><p class="text-xs font-semibold text-[#343A34]">{{ item.title }}</p><p v-if="item.reviewed" class="mt-2 text-xs text-[#315D52]">Your review: {{ item.rating }}/5 · {{ item.reviewBody }}</p><form v-else method="post" :action="item.reviewUrl" class="mt-3 grid gap-2"><input type="hidden" name="_token" :value="page.csrfToken"><label class="text-[10px] font-semibold text-[#53645D]">Your rating<select name="rating" required class="ml-2 rounded border border-[#DDD7C9] px-2 py-1"><option value="">Choose</option><option v-for="rating in [5,4,3,2,1]" :key="rating" :value="rating">{{ rating }} stars</option></select></label><textarea name="body" required minlength="10" maxlength="2000" rows="2" class="rounded-lg border border-[#DDD7C9] px-3 py-2 text-xs" placeholder="Share a helpful review"></textarea><button class="w-fit rounded-full bg-[#183E35] px-3 py-2 text-[10px] font-semibold text-white">Post review</button></form></section></div></article>
                </div>
                <div v-else class="px-6 py-10 text-center"><h3 class="font-serif text-xl text-[#183E35]">Your purchases will show up here.</h3><p class="mt-2 text-xs text-[#89928B]">Orders you place as a customer live here. Orders for your own shop are in Seller studio.</p></div>
            </section>

            <section id="following" class="mt-8 scroll-mt-6 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white"><div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><div><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Our sellers</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Sellers you follow</h2></div><span class="text-xs text-[#89928B]">{{ followedSellers.length }} {{ followedSellers.length === 1 ? 'seller' : 'sellers' }}</span></div><div v-if="followedSellers.length" class="grid gap-3 p-5 sm:grid-cols-2 sm:p-6"> <article v-for="seller in followedSellers" :key="seller.id" class="flex min-w-0 items-start gap-3 rounded-2xl border border-[#EEE9DF] bg-[#FCFBF8] p-4"><img v-if="seller.logoUrl" :src="seller.logoUrl" :alt="`${seller.name} logo`" class="size-12 shrink-0 rounded-xl bg-white object-cover"><span v-else class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#EAF0E9] font-serif text-xl text-[#315D52]">{{ seller.name.trim().charAt(0).toUpperCase() }}</span><div class="min-w-0 flex-1"><a v-if="seller.profileUrl" :href="seller.profileUrl" class="truncate font-semibold text-[#183E35] hover:underline">{{ seller.name }} <span aria-hidden="true">↗</span></a><p v-else class="truncate font-semibold text-[#53645D]">{{ seller.name }} <span class="ml-1 text-[9px] font-semibold uppercase tracking-wide text-[#A34434]">Unavailable</span></p><p class="mt-1 truncate text-[10px] font-semibold uppercase tracking-wide text-[#8A7448]">{{ seller.category }}</p><p class="mt-2 line-clamp-2 text-xs leading-5 text-[#73776F]">{{ seller.description }}</p><p class="mt-2 text-[10px] text-[#89928B]">{{ seller.listingCount }} published {{ seller.listingCount === 1 ? 'listing' : 'listings' }}</p><div class="mt-3 flex items-center gap-4"><a v-if="seller.profileUrl" :href="seller.profileUrl" class="text-[10px] font-semibold text-[#315D52] underline underline-offset-4">Visit storefront</a><button type="button" class="text-[10px] font-semibold text-[#A34434] underline underline-offset-4 disabled:opacity-50" :disabled="unfollowingSellerId === seller.id" @click="unfollowSeller(seller)">{{ unfollowingSellerId === seller.id ? 'Updating…' : 'Unfollow' }}</button></div></div></article></div><p v-else class="px-6 py-8 text-sm text-[#89928B]">Follow a seller from any product or service card, and their shop will be saved here for your next visit.</p></section>

            <section id="support" class="mt-8 scroll-mt-6 overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white">
                <div class="border-b border-[#EEE9DF] px-5 py-5 sm:px-6"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">We’re here to help</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">Customer support</h2></div>
                <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[.9fr_1.1fr]"><form method="post" :action="page.supportStoreUrl" class="grid gap-3"><input type="hidden" name="_token" :value="page.csrfToken"><p v-if="page.errors?.subject?.[0] || page.errors?.message?.[0] || page.errors?.order_id?.[0]" class="rounded-xl bg-[#FFF5F2] p-3 text-xs text-[#A34434]">{{ page.errors?.subject?.[0] || page.errors?.message?.[0] || page.errors?.order_id?.[0] }}</p><label class="text-xs font-semibold text-[#53645D]">Request type<select name="type" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-white px-3 py-3 text-sm"><option value="support">Ask for help</option><option value="feedback">Share feedback</option></select></label><label class="text-xs font-semibold text-[#53645D]">Related order <span class="font-normal text-[#89928B]">(optional)</span><select name="order_id" class="mt-2 w-full rounded-xl border border-[#DDD7C9] bg-white px-3 py-3 text-sm"><option value="">Not about an order</option><option v-for="order in page.orders" :key="order.databaseId" :value="order.databaseId">{{ order.id }}</option></select></label><label class="text-xs font-semibold text-[#53645D]">Subject<input name="subject" required maxlength="160" class="mt-2 w-full rounded-xl border border-[#DDD7C9] px-3 py-3 text-sm" placeholder="How can we help?"></label><label class="text-xs font-semibold text-[#53645D]">Tell us what happened<textarea name="message" required maxlength="5000" rows="4" class="mt-2 w-full rounded-xl border border-[#DDD7C9] px-3 py-3 text-sm"></textarea></label><button class="w-fit rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white">Send to Giftmi →</button></form><div><h3 class="text-xs font-bold uppercase tracking-wide text-[#8A7448]">Your requests</h3><div v-if="page.supportTickets.length" class="mt-3 space-y-3"><article v-for="ticket in page.supportTickets" :key="ticket.id" class="rounded-xl bg-[#F7F5EF] p-4"><div class="flex justify-between gap-3"><strong class="text-sm">{{ ticket.subject }}</strong><span class="text-[10px] font-semibold text-[#6D5B35]">{{ ticket.status }}</span></div><p class="mt-2 text-xs leading-5 text-[#73776F]">{{ ticket.message }}</p><p v-if="ticket.reply" class="mt-3 border-t border-[#E7E0D2] pt-3 text-xs leading-5 text-[#315D52]">Giftmi: {{ ticket.reply }}</p></article></div><p v-else class="mt-3 text-sm text-[#89928B]">Your support requests and replies will appear here.</p></div></div>
            </section>
        </main>
        <Transition name="toast"><div v-if="feedback" class="fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-3 rounded-2xl border bg-white px-4 py-3.5 text-sm shadow-[0_16px_50px_-20px_rgba(24,62,53,.45)]" :class="feedbackError ? 'border-[#E4D2CF] text-[#A34434]' : 'border-[#D7E4D6] text-[#183E35]'" role="status" aria-live="polite"><span class="grid size-8 shrink-0 place-items-center rounded-full" :class="feedbackError ? 'bg-[#FFF0EC]' : 'bg-[#EDF3EA]'" aria-hidden="true">{{ feedbackError ? '!' : '✓' }}</span>{{ feedback }}</div></Transition>
    </div>
</template>
