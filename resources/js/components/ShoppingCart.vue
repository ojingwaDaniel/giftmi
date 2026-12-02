<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ page: { type: Object, required: true } });
const items = ref(props.page.items.map((item) => ({ ...item, savedQuantity: item.quantity, isSaving: false, isRemoving: false })));
const subtotal = computed(() => items.value.reduce((total, item) => total + item.price * item.quantity, 0));
const itemCount = computed(() => items.value.reduce((total, item) => total + item.quantity, 0));
const feedback = ref(props.page.statusMessage || '');
const feedbackIsError = ref(false);
const quantityTimers = new Map();
let feedbackTimer;

function formatPrice(amount) {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN',
        maximumFractionDigits: 2,
    }).format(Number(amount));
}

function showFeedback(message, isError = false) {
    feedback.value = message;
    feedbackIsError.value = isError;
    window.clearTimeout(feedbackTimer);
    feedbackTimer = window.setTimeout(() => { feedback.value = ''; }, 3200);
}

function changeQuantity(item, difference) {
    if (!item.available) {
        return;
    }

    const nextQuantity = Math.min(item.stock, Math.max(1, item.quantity + difference));

    if (nextQuantity === item.quantity) {
        return;
    }

    item.quantity = nextQuantity;
    scheduleQuantitySave(item);
}

function scheduleQuantitySave(item) {
    window.clearTimeout(quantityTimers.get(item.listingId));
    quantityTimers.set(item.listingId, window.setTimeout(() => {
        quantityTimers.delete(item.listingId);
        void saveQuantity(item);
    }, 280));
}

async function saveQuantity(item) {
    if (item.isSaving || item.quantity === item.savedQuantity) {
        return;
    }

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

        if (!response.ok) {
            throw new Error(result.message || 'We couldn’t update that quantity. Please try again.');
        }

        item.savedQuantity = result.quantity;
        showFeedback('Your bag has been updated.');
    } catch (error) {
        if (item.quantity === submittedQuantity) {
            item.quantity = item.savedQuantity;
        }
        showFeedback(error instanceof Error ? error.message : 'We couldn’t update that quantity.', true);
    } finally {
        item.isSaving = false;

        if (item.quantity !== item.savedQuantity) {
            scheduleQuantitySave(item);
        }
    }
}

async function removeItem(item) {
    window.clearTimeout(quantityTimers.get(item.listingId));
    quantityTimers.delete(item.listingId);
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

        if (!response.ok) {
            throw new Error(result.message || 'We couldn’t remove that item. Please try again.');
        }

        window.clearTimeout(quantityTimers.get(item.listingId));
        quantityTimers.delete(item.listingId);
        items.value = items.value.filter((cartItem) => cartItem.listingId !== item.listingId);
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
    <div class="min-h-screen bg-[#FAF7EF]">
        <header class="border-b border-[#E7E0D2] bg-[#FAF7EF]/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-5 sm:px-8">
                <a :href="page.homeUrl" class="inline-flex items-center rounded-xl border border-[#E7E0D2] bg-white px-3 py-2 shadow-sm transition hover:border-[#D9B879]" aria-label="Giftmi home">
                    <img :src="'/images/giftmi-wordmark.svg'" alt="Giftmi" class="h-9 w-[11.5rem] object-contain object-left">
                </a>
                <a :href="`${page.homeUrl}#gifts`" class="inline-flex items-center gap-2 text-sm font-semibold text-[#315D52] transition hover:text-[#8A7448]"><span aria-hidden="true">←</span> Continue shopping</a>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-5 py-9 sm:px-8 sm:py-14">
            <div class="mb-8 border-b border-[#E7E0D2] pb-7 sm:mb-10 sm:flex sm:items-end sm:justify-between sm:gap-6">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#8A7448]">A thoughtful choice</p>
                    <h1 class="mt-2 font-serif text-4xl tracking-tight text-[#183E35] sm:text-5xl">Your shopping bag</h1>
                    <p class="mt-2 text-sm text-[#73776F]">{{ itemCount }} {{ itemCount === 1 ? 'item' : 'items' }} saved for your next special moment.</p>
                </div>
                <span v-if="itemCount" class="mt-4 inline-flex items-center gap-2 rounded-full border border-[#D9B879]/60 bg-[#FBF8EF] px-4 py-2 text-xs font-semibold text-[#6D5B35] sm:mt-0"><span class="size-1.5 rounded-full bg-[#B69759]"></span>{{ page.isCustomerAccount ? 'Your bag is saved to your account' : 'Your bag is saved in this browser' }}</span>
            </div>

            <p v-if="page.statusMessage" role="status" class="mb-6 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ page.statusMessage }}</p>

            <div v-if="items.length" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-8">
                <section class="overflow-hidden rounded-2xl border border-[#E7E0D2] bg-white" aria-label="Items in your shopping bag">
                    <TransitionGroup name="bag-item" tag="div" class="divide-y divide-[#F0ECE4]">
                        <article v-for="item in items" :key="item.listingId" class="grid gap-4 p-5 sm:grid-cols-[6rem_minmax(0,1fr)_auto] sm:items-center sm:p-6">
                            <img :src="item.imageUrl" :alt="item.title" class="aspect-square w-24 rounded-xl bg-[#F2EEDF] object-cover">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#8A7448]">{{ item.seller }} · {{ item.type }}</p>
                                <h2 class="mt-1 font-serif text-xl text-[#183E35]">{{ item.title }}</h2>
                                <p class="mt-1 text-xs text-[#89928B]">{{ item.category }}</p>
                                <p class="mt-2 text-sm font-semibold text-[#343A34]">{{ formatPrice(item.price) }} <span class="font-normal text-[#89928B]">each</span></p>
                                <p v-if="!item.available" class="mt-2 text-xs text-[#A34434]">This listing is no longer available.</p>
                            </div>
                            <div class="flex items-center justify-between gap-4 sm:justify-end">
                                <div class="inline-flex items-center rounded-full border border-[#DDD7C9] bg-[#FCFBF8] p-1" :aria-label="`Quantity controls for ${item.title}`">
                                    <button type="button" class="grid size-9 place-items-center rounded-full text-[#183E35] transition hover:bg-[#F0EBDD] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35] disabled:cursor-not-allowed disabled:text-[#C9C8C0]" :disabled="!item.available || item.quantity <= 1" :aria-label="`Decrease ${item.title} quantity`" @click="changeQuantity(item, -1)">
                                        <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                    </button>
                                    <output class="min-w-9 px-1 text-center text-sm font-semibold tabular-nums text-[#242824]" :aria-label="`Quantity ${item.quantity}`" aria-live="polite">{{ item.quantity }}</output>
                                    <button type="button" class="grid size-9 place-items-center rounded-full text-[#183E35] transition hover:bg-[#F0EBDD] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35] disabled:cursor-not-allowed disabled:text-[#C9C8C0]" :disabled="!item.available || item.quantity >= item.stock" :aria-label="`Increase ${item.title} quantity`" @click="changeQuantity(item, 1)">
                                        <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                    </button>
                                </div>
                                <div class="min-w-24 text-right">
                                    <p class="text-sm font-bold tabular-nums text-[#183E35]">{{ formatPrice(item.price * item.quantity) }}</p>
                                    <span v-if="item.isSaving" class="mt-1 block text-[10px] text-[#89928B]">Saving…</span>
                                    <button type="button" class="mt-1 text-[11px] font-semibold text-[#A34434] underline decoration-[#E4D2CF] underline-offset-4 transition hover:text-[#82372D] disabled:opacity-50" :disabled="item.isRemoving || item.isSaving" @click="removeItem(item)">{{ item.isRemoving ? 'Removing…' : 'Remove' }}</button>
                                </div>
                            </div>
                        </article>
                    </TransitionGroup>
                </section>

                <aside class="rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:p-6 lg:sticky lg:top-6">
                    <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">Order summary</p>
                    <h2 class="mt-1 font-serif text-2xl text-[#183E35]">A moment made meaningful</h2>
                    <div class="mt-6 flex items-center justify-between border-t border-[#EEE9DF] pt-4 text-sm"><span class="text-[#73776F]">Subtotal · {{ itemCount }} {{ itemCount === 1 ? 'item' : 'items' }}</span><span class="font-bold tabular-nums text-[#183E35]">{{ formatPrice(subtotal) }}</span></div>
                    <p class="mt-3 text-xs leading-5 text-[#89928B]">Delivery and payment options will be shown at secure checkout.</p>
                    <a :href="page.checkoutUrl" class="mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-[#183E35] px-5 py-3.5 text-sm font-semibold text-white shadow-[0_8px_22px_-12px_rgba(24,62,53,.8)] transition hover:bg-[#28584D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#183E35]">Continue to checkout <span aria-hidden="true">→</span></a>
                    <p class="mt-4 text-center text-[10px] text-[#89928B]">Thoughtfully found. Joyfully given.</p>
                </aside>
            </div>

            <section v-else class="rounded-2xl border border-dashed border-[#D8D2C5] bg-white px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F0E9D8] text-xl text-[#8A7448]" aria-hidden="true">▱</span>
                <h2 class="mt-4 font-serif text-2xl text-[#183E35]">Your bag is waiting for something lovely.</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#89928B]">Explore products and experiences from independent makers and save a few here for later.</p>
                <a :href="`${page.homeUrl}#gifts`" class="mt-6 inline-flex rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#28584D]">Explore the marketplace →</a>
            </section>
        </main>

        <Transition name="toast">
            <div v-if="feedback" class="fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-3 rounded-2xl border bg-white px-4 py-3.5 text-sm shadow-[0_16px_50px_-20px_rgba(24,62,53,.45)]" :class="feedbackIsError ? 'border-[#E4D2CF] text-[#A34434]' : 'border-[#D7E4D6] text-[#183E35]'" role="status" aria-live="polite">
                <span class="grid size-8 shrink-0 place-items-center rounded-full" :class="feedbackIsError ? 'bg-[#FFF0EC]' : 'bg-[#EDF3EA]'" aria-hidden="true">{{ feedbackIsError ? '!' : '✓' }}</span>{{ feedback }}
            </div>
        </Transition>
    </div>
</template>
