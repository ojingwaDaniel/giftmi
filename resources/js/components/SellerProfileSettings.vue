<script setup>
import SellerWorkspaceLayout from './SellerWorkspaceLayout.vue';

const props = defineProps({ page: { type: Object, required: true } });
const p = props.page;
const pendingReview = p.updateStatus === 'pending';
const rejected = p.updateStatus === 'rejected';
const values = { ...p.profile, ...(rejected ? p.pending || {} : {}), ...p.old };
const workspacePage = {
    homeUrl: p.urls.home, logoutUrl: p.urls.logout, logoUrl: '/images/giftmi-wordmark.svg',
    dashboardUrl: p.urls.dashboard, customerOrdersUrl: p.urls.customerOrders, listingIndexUrl: p.urls.listingIndex,
    ordersUrl: p.urls.orders, payoutUrl: p.urls.payout, profileSettingsUrl: p.urls.profileSettings,
    applicationUrl: p.urls.application, csrfToken: p.csrfToken, isSellerApproved: true,
};
</script>

<template>
    <SellerWorkspaceLayout :page="workspacePage" active="profile">
        <main class="mx-auto max-w-5xl px-5 py-9 sm:px-8 lg:px-10 lg:py-12">
            <p class="text-[11px] font-bold uppercase tracking-[.2em] text-[#8A7448]">Seller workspace · storefront</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4 border-b border-[#E7E0D2] pb-6">
                <div><h1 class="font-serif text-4xl text-[#183E35] sm:text-5xl">Profile settings</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-[#73776F]">Keep your public seller profile current. Giftmi reviews changes before they appear to shoppers.</p></div>
                <span class="rounded-full border border-[#D9DED5] bg-white px-4 py-2 text-xs font-semibold text-[#53645D]">{{ p.businessName }}</span>
            </div>

            <div v-if="p.statusMessage" class="mt-6 rounded-2xl border border-[#C8D9C7] bg-[#EEF5EC] px-5 py-4 text-sm leading-6 text-[#315C4D]" role="status">{{ p.statusMessage }}</div>
            <div v-if="p.errors?.length" class="mt-6 rounded-2xl border border-[#E4C7C1] bg-[#FFF5F2] px-5 py-4 text-sm text-[#8A392A]" role="alert"><p class="font-semibold">Please review these details:</p><ul class="mt-2 list-disc space-y-1 pl-5"><li v-for="error in p.errors" :key="error">{{ error }}</li></ul></div>

            <section v-if="pendingReview" class="mt-6 rounded-2xl border border-[#E4D2A9] bg-[#FBF7EA] p-5 sm:p-6" role="status"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#8A7448]">Profile update under review</p><h2 class="mt-2 font-serif text-2xl text-[#183E35]">Your current storefront is still live.</h2><p class="mt-2 text-sm leading-6 text-[#6D5B35]">We received your proposed changes{{ p.submittedAt ? ` on ${p.submittedAt}` : '' }}. You can edit them again after Giftmi completes its review.</p></section>
            <section v-else-if="rejected" class="mt-6 rounded-2xl border border-[#E4C7C1] bg-[#FFF5F2] p-5 sm:p-6" role="alert"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#A34434]">Changes need an update</p><h2 class="mt-2 font-serif text-2xl text-[#183E35]">Your approved profile remains visible.</h2><p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#7B4035]">{{ p.reviewNotes || 'Giftmi returned your proposed changes. Update them below and resubmit for review.' }}</p></section>

            <form v-if="!pendingReview" class="mt-7 space-y-6" method="post" :action="p.urls.update" enctype="multipart/form-data" data-confirm-action data-confirm-title="Submit profile changes?" data-confirm-message="Your public storefront will keep showing its currently approved details while Giftmi reviews this update. You can edit the proposed changes after the review is complete." data-confirm-button="Submit for review" data-confirm-eyebrow="Storefront update" data-confirm-icon="↗">
                <input type="hidden" name="_token" :value="p.csrfToken"><input type="hidden" name="_method" value="PUT">
                <section class="rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-7"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">01 · Storefront</p><div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold sm:col-span-2">Business name <span><input name="business_name" required maxlength="150" :value="values.business_name" class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal"></span></label>
                    <label class="grid gap-2 text-sm font-semibold sm:col-span-2">About your business<textarea name="business_description" required maxlength="3000" rows="4" class="rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal">{{ values.business_description }}</textarea></label>
                    <label class="grid gap-2 text-sm font-semibold">Category<select name="business_category" required class="rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 font-normal"><option v-for="category in p.categories" :key="category.slug" :value="category.slug" :selected="values.business_category === category.slug">{{ category.name }}</option></select></label>
                    <label class="grid gap-2 text-sm font-semibold">Offers<select name="business_type" required class="rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 font-normal"><option value="products" :selected="values.business_type === 'products'">Products</option><option value="services" :selected="values.business_type === 'services'">Services</option><option value="both" :selected="values.business_type === 'both'">Products and services</option></select></label>
                </div></section>
                <section class="rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-7"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">02 · Contact and location</p><p class="mt-2 text-xs leading-5 text-[#89928B]">City and state appear on your public profile. Your street address and phone remain private.</p><div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold">Business phone<input name="business_phone" required maxlength="30" :value="values.business_phone" class="rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal"></label>
                    <label class="grid gap-2 text-sm font-semibold">Registration number <span class="font-normal text-[#89928B]">(optional)</span><input name="business_registration_number" maxlength="100" :value="values.business_registration_number" class="rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal"></label>
                    <label class="grid gap-2 text-sm font-semibold">City<input name="business_city" required maxlength="100" :value="values.business_city" class="rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal"></label>
                    <label class="grid gap-2 text-sm font-semibold">State<select name="business_state" required class="rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 font-normal"><option v-for="state in p.states" :key="state" :value="state" :selected="values.business_state === state">{{ state }}</option></select></label>
                    <label class="grid gap-2 text-sm font-semibold sm:col-span-2">Business address<textarea name="business_address" required maxlength="500" rows="2" class="rounded-xl border border-[#DDD7C9] px-4 py-3 font-normal">{{ values.business_address }}</textarea></label>
                </div></section>
                <section class="rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-7"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#8A7448]">03 · Visual identity</p><p class="mt-2 text-xs leading-5 text-[#89928B]">Optional. Leave an upload empty to keep its currently approved image. New images are reviewed before they replace the public versions.</p>
                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        <div class="rounded-2xl bg-[#FAF7EF] p-4"><p class="text-sm font-semibold">Business logo <span class="font-normal text-[#89928B]">(optional · 512 × 512)</span></p><div class="mt-3 flex items-center gap-4"><img v-if="p.urls.pendingLogo || p.urls.activeLogo" :src="p.urls.pendingLogo || p.urls.activeLogo" alt="Current business logo" class="size-20 rounded-2xl border border-[#E7E0D2] bg-white object-contain"><span v-else class="grid size-20 place-items-center rounded-2xl border border-dashed border-[#D8D1C3] text-xs text-[#89928B]">No logo</span><label class="min-w-0 flex-1 text-xs font-medium text-[#53645D]">Upload replacement<input class="mt-2 block w-full text-xs file:mr-2 file:rounded-full file:border-0 file:bg-[#EDE8D9] file:px-3 file:py-2" type="file" name="business_logo" accept="image/jpeg,image/png,image/webp" data-image-profile="logo"></label></div></div>
                        <div class="rounded-2xl bg-[#FAF7EF] p-4"><p class="text-sm font-semibold">Business banner <span class="font-normal text-[#89928B]">(optional · 1600 × 600)</span></p><img v-if="p.urls.pendingBanner || p.urls.activeBanner" :src="p.urls.pendingBanner || p.urls.activeBanner" alt="Current business banner" class="mt-3 h-24 w-full rounded-xl border border-[#E7E0D2] bg-white object-cover"><div class="mt-3"><label class="text-xs font-medium text-[#53645D]">Upload replacement<input class="mt-2 block w-full text-xs file:mr-2 file:rounded-full file:border-0 file:bg-[#EDE8D9] file:px-3 file:py-2" type="file" name="business_banner" accept="image/jpeg,image/png,image/webp" data-image-profile="banner"></label></div></div>
                    </div>
                </section>
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E7E0D2] bg-white p-5"><p class="max-w-xl text-xs leading-5 text-[#89928B]">Payout details and verification documents aren’t part of storefront settings. Changes here require Giftmi review.</p><button class="rounded-full bg-[#183E35] px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-[#285647]" type="submit">Submit changes for review →</button></div>
            </form>
        </main>
    </SellerWorkspaceLayout>
</template>
