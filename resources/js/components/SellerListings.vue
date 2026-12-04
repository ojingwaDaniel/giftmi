<script setup>
import { computed, ref } from 'vue';
import SellerWorkspaceLayout from './SellerWorkspaceLayout.vue';

const props = defineProps({ page: { type: Object, required: true } });
const form = ref({ ...(props.page.values ?? {}) });
const categories = computed(() => (props.page.categories ?? []).filter((category) => category.categoryType === 'both' || category.categoryType === form.value.type));
const selectedOccasionIds = ref((props.page.selectedOccasionIds ?? []).map(Number));
const isService = computed(() => form.value.type === 'service');
const title = computed(() => props.page.mode === 'form'
    ? props.page.isEdit ? 'Refine your listing' : 'Create a listing'
    : props.page.mode === 'import' ? 'Import listings' : 'Your listings');

function errorFor(field) {
    return props.page.errors?.[field]?.[0] ?? '';
}

function formatPrice(price) {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN',
        maximumFractionDigits: 2,
    }).format(Number(price));
}

function statusLabel(status) {
    if (status === 'pending_review') return 'Under review';

    return status.replaceAll('_', ' ').replace(/\b\w/g, (character) => character.toUpperCase());
}

</script>

<template>
    <SellerWorkspaceLayout :page="page" active="listings">
        <main class="mx-auto max-w-7xl px-5 py-10 sm:py-14 lg:px-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <a :href="page.dashboardUrl" class="text-xs font-semibold text-[#6D786F] hover:text-[#183E35]">← Seller dashboard</a>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-[#8A7448]">Your storefront collection</p>
                    <h1 class="mt-2 font-serif text-4xl tracking-tight text-[#183E35] sm:text-5xl">{{ title }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-[#73776F]">{{ page.mode === 'import' ? 'Upload multiple products or services at once using the Excel-compatible CSV template.' : 'Products and services are reviewed by Giftmi before they appear to shoppers.' }}</p>
                </div>
                <div v-if="page.mode === 'index'" class="flex flex-wrap gap-2"><a :href="page.importUrl" class="inline-flex w-fit items-center gap-2 rounded-full border border-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35]">Import spreadsheet</a><a :href="page.createUrl" class="inline-flex w-fit items-center gap-2 rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#28584D]">Add a listing <span aria-hidden="true">+</span></a></div>
                <a v-else-if="page.mode === 'import'" :href="page.templateUrl" class="inline-flex w-fit items-center gap-2 rounded-full border border-[#D9B879] px-5 py-3 text-sm font-semibold text-[#183E35]">Download template ↓</a>
            </div>

            <p v-if="page.statusMessage" role="status" class="mt-6 rounded-2xl border border-[#C7D7C7] bg-[#EDF3EA] px-5 py-4 text-sm text-[#183E35]">{{ page.statusMessage }}</p>

            <section v-if="page.mode === 'index'" class="mt-8 grid gap-4">
                <article v-for="listing in page.listings" :key="listing.id" class="grid gap-4 rounded-3xl border border-[#E7E0D2] bg-white p-4 sm:grid-cols-[7rem_1fr_auto] sm:items-center sm:p-5">
                    <div class="aspect-square overflow-hidden rounded-2xl bg-[#F2EEDF]">
                        <img v-if="listing.imageUrl" :src="listing.imageUrl" :alt="listing.title" class="h-full w-full object-cover">
                        <div v-else class="grid h-full place-items-center font-serif text-3xl text-[#8A7448]">{{ listing.type === 'service' ? '✦' : '♡' }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#F2EEDF] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[#6D5B35]">{{ listing.type }}</span>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide" :class="listing.status === 'published' ? 'bg-[#EAF2E9] text-[#315D52]' : listing.status === 'rejected' ? 'bg-[#FFF0EC] text-[#A33C32]' : 'bg-[#FBF5E4] text-[#7A622E]'">{{ statusLabel(listing.status) }}</span>
                            <span v-if="listing.needsRestock" class="rounded-full bg-[#FFF0EC] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[#A33C32]">Sold out · restock for review</span>
                        </div>
                        <h2 class="mt-2 truncate font-serif text-xl text-[#183E35]">{{ listing.title }}</h2>
                        <p class="mt-1 text-xs text-[#89928B]">{{ listing.category }} · {{ formatPrice(listing.price) }}</p>
                        <p v-if="listing.type === 'product'" class="mt-1 text-xs" :class="listing.needsRestock ? 'font-semibold text-[#A33C32]' : 'text-[#73776F]'">Available quantity: {{ listing.stockQuantity ?? 0 }}</p>
                        <p v-if="listing.reviewNotes" class="mt-2 rounded-xl bg-[#FFF8F4] px-3 py-2 text-xs leading-5 text-[#8A4E43]">Review note: {{ listing.reviewNotes }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                        <a v-if="listing.canEdit" :href="listing.editUrl" class="rounded-full border border-[#DCD6C9] px-4 py-2 text-xs font-semibold text-[#183E35] transition hover:border-[#183E35]">{{ listing.needsRestock ? 'Restock & submit' : 'Edit' }}</a>
                        <form v-if="listing.canDelete" method="post" :action="listing.deleteUrl" data-confirm-action data-confirm-title="Delete this listing?" :data-confirm-message="`Delete ‘${listing.title}’? This removes the draft from your seller workspace.`" data-confirm-button="Delete listing" data-confirm-eyebrow="Listing removal" data-confirm-icon="!">
                            <input type="hidden" name="_token" :value="page.csrfToken">
                            <input type="hidden" name="_method" value="DELETE">
                            <button class="rounded-full px-3 py-2 text-xs font-semibold text-[#A33C32] hover:bg-[#FFF0EC]" type="submit">Delete</button>
                        </form>
                    </div>
                </article>

                <nav v-if="page.pagination?.lastPage > 1" class="flex items-center justify-between rounded-2xl border border-[#E7E0D2] bg-white px-5 py-4 text-xs font-semibold text-[#52655B]" aria-label="Listing pages">
                    <a :href="page.pagination.previousUrl || undefined" :aria-disabled="!page.pagination.previousUrl" class="hover:text-[#8A7448]" :class="{ 'pointer-events-none opacity-40': !page.pagination.previousUrl }">← Previous</a>
                    <span>Page {{ page.pagination.currentPage }} of {{ page.pagination.lastPage }}</span>
                    <a :href="page.pagination.nextUrl || undefined" :aria-disabled="!page.pagination.nextUrl" class="hover:text-[#8A7448]" :class="{ 'pointer-events-none opacity-40': !page.pagination.nextUrl }">Next →</a>
                </nav>

                <div v-if="page.listings.length === 0" class="rounded-[1.75rem] border border-dashed border-[#D8D2C5] bg-white/70 px-6 py-14 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F2EEDF] font-serif text-2xl text-[#8A7448]">✦</span>
                    <h2 class="mt-4 font-serif text-2xl text-[#183E35]">Your collection starts here.</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#73776F]">Add your first product or service, then send it to our team for review.</p>
                    <a :href="page.createUrl" class="mt-6 inline-flex rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white hover:bg-[#28584D]">Create your first listing</a>
                </div>
            </section>

            <form v-else-if="page.mode === 'form'" method="post" :action="page.formAction" enctype="multipart/form-data" class="mt-8 grid gap-6 lg:grid-cols-[1fr_19rem]" data-confirm-action :data-confirm-title="page.isEdit ? 'Submit listing changes for review?' : 'Submit this listing for review?'" :data-confirm-message="page.isEdit ? 'Your updated listing will be sent to Giftmi for review before it appears in the marketplace.' : 'This product or service will be sent to Giftmi for review before it appears in the marketplace.'" :data-confirm-button="page.isEdit ? 'Submit changes' : 'Submit listing'" data-confirm-eyebrow="Seller listing review" data-confirm-icon="✓">
                <input type="hidden" name="_token" :value="page.csrfToken">
                <input v-if="page.formMethod !== 'POST'" type="hidden" name="_method" :value="page.formMethod">
                <section class="grid gap-6 rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-8">
                    <div>
                        <label for="type" class="mb-2 block text-sm font-semibold text-[#343A34]">What are you listing?</label>
                        <select id="type" v-model="form.type" name="type" required class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10">
                            <option value="product">A physical product</option>
                            <option value="service">A service or experience</option>
                        </select>
                        <p v-if="errorFor('type')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('type') }}</p>
                    </div>

                    <div>
                        <label for="title" class="mb-2 block text-sm font-semibold text-[#343A34]">Listing name</label>
                        <input id="title" v-model="form.title" name="title" required maxlength="180" class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10" placeholder="A name shoppers will remember">
                        <p v-if="errorFor('title')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('title') }}</p>
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-semibold text-[#343A34]">Description</label>
                        <textarea id="description" v-model="form.description" name="description" required maxlength="5000" rows="6" class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm leading-6 outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10" placeholder="Share what makes this special."></textarea>
                        <p v-if="errorFor('description')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('description') }}</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="category" class="mb-2 block text-sm font-semibold text-[#343A34]">Category</label>
                            <select id="category" v-model="form.category" name="category" required class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10">
                                <option value="">Choose a category</option>
                                <option v-if="form.category && !categories.some((category) => category.value === form.category)" :value="form.category">{{ form.category.replaceAll('-', ' ').replaceAll('_', ' ') }}</option>
                                <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}{{ category.isSeasonal ? ' · Seasonal' : '' }}</option>
                            </select>
                            <p v-if="errorFor('category')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('category') }}</p>
                        </div>
                        <div>
                            <label for="price" class="mb-2 block text-sm font-semibold text-[#343A34]">Price (NGN)</label>
                            <input id="price" v-model="form.price" name="price" type="number" min="0.01" max="999999999.99" step="0.01" required class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10" placeholder="25000">
                            <p v-if="errorFor('price')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('price') }}</p>
                        </div>
                    </div>

                    <div v-if="!isService" class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="sku" class="mb-2 block text-sm font-semibold text-[#343A34]">SKU <span class="font-normal text-[#89928B]">(optional)</span></label>
                            <input id="sku" v-model="form.sku" name="sku" maxlength="64" class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10">
                            <p v-if="errorFor('sku')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('sku') }}</p>
                        </div>
                        <div>
                            <label for="stock_quantity" class="mb-2 block text-sm font-semibold text-[#343A34]">Available quantity</label>
                            <input id="stock_quantity" v-model="form.stock_quantity" name="stock_quantity" type="number" min="0" max="1000000" required class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10">
                            <p v-if="errorFor('stock_quantity')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('stock_quantity') }}</p>
                        </div>
                    </div>

                    <section v-if="!isService" class="grid gap-4 rounded-2xl bg-[#F7F5EF] p-5 sm:grid-cols-2">
                        <div class="sm:col-span-2"><h3 class="font-semibold text-[#183E35]">Delivery details</h3><p class="mt-1 text-xs leading-5 text-[#73776F]">Add package measurements to offer Shipbubble courier rates. <a :href="page.pickupAddressesUrl" class="font-semibold underline">Manage pickup addresses</a></p></div>
                        <label class="text-sm">Weight (kg)<input v-model="form.weight_kg" name="weight_kg" type="number" min="0.001" step="0.001" class="mt-1 w-full rounded-xl border border-[#DDD7C9] p-3"></label>
                        <label class="text-sm">Shipping category<select v-model="form.shipping_category_id" name="shipping_category_id" class="mt-1 w-full rounded-xl border border-[#DDD7C9] p-3"><option value="">Select package category</option><option v-for="category in page.shippingCategories || []" :key="category.id" :value="category.id">{{ category.name }}</option><option v-if="form.shipping_category_id && !(page.shippingCategories || []).some((category) => String(category.id) === String(form.shipping_category_id))" :value="form.shipping_category_id">Previously selected category</option></select></label>
                        <label v-for="dimension in [['package_length_cm','Length (cm)'],['package_width_cm','Width (cm)'],['package_height_cm','Height (cm)']]" :key="dimension[0]" class="text-sm">{{ dimension[1] }}<input v-model="form[dimension[0]]" :name="dimension[0]" type="number" min="0.1" step="0.1" class="mt-1 w-full rounded-xl border border-[#DDD7C9] p-3"></label>
                        <label class="text-sm">Preparation time (minutes)<input v-model="form.preparation_minutes" name="preparation_minutes" type="number" min="0" class="mt-1 w-full rounded-xl border border-[#DDD7C9] p-3"></label>
                        <div class="flex flex-wrap gap-5 text-sm sm:col-span-2"><label class="flex items-center gap-2"><input v-model="form.eligible_delivery_methods" type="checkbox" name="eligible_delivery_methods[]" value="shipbubble"> Shipbubble courier</label><label class="flex items-center gap-2"><input v-model="form.eligible_delivery_methods" type="checkbox" name="eligible_delivery_methods[]" value="seller"> Seller delivery</label><label class="flex items-center gap-2"><input v-model="form.eligible_delivery_methods" type="checkbox" name="eligible_delivery_methods[]" value="pickup"> Customer pickup</label><label class="flex items-center gap-2"><input v-model="form.is_fragile" type="checkbox" name="is_fragile" value="1"> Fragile</label><label class="flex items-center gap-2"><input v-model="form.is_perishable" type="checkbox" name="is_perishable" value="1"> Perishable</label></div>
                        <p v-if="errorFor('weight_kg') || errorFor('package_length_cm')" class="text-xs text-[#A33C32] sm:col-span-2">{{ errorFor('weight_kg') || errorFor('package_length_cm') }}</p>
                    </section>

                    <div v-else class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="duration_minutes" class="mb-2 block text-sm font-semibold text-[#343A34]">Duration (minutes)</label>
                            <input id="duration_minutes" v-model="form.duration_minutes" name="duration_minutes" type="number" min="1" max="1440" required class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10">
                            <p v-if="errorFor('duration_minutes')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('duration_minutes') }}</p>
                        </div>
                        <div>
                            <label for="service_location" class="mb-2 block text-sm font-semibold text-[#343A34]">Service location</label>
                            <input id="service_location" v-model="form.service_location" name="service_location" maxlength="150" required class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10" placeholder="Lagos or online">
                            <p v-if="errorFor('service_location')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('service_location') }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="availability_notes" class="mb-2 block text-sm font-semibold text-[#343A34]">Availability notes <span class="font-normal text-[#89928B]">(optional)</span></label>
                            <textarea id="availability_notes" v-model="form.availability_notes" name="availability_notes" maxlength="2000" rows="3" class="w-full rounded-xl border border-[#DDD7C9] px-4 py-3 text-sm outline-none focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10" placeholder="Tell customers how to arrange a booking."></textarea>
                            <p v-if="errorFor('availability_notes')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('availability_notes') }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="images" class="mb-2 block text-sm font-semibold text-[#343A34]">Listing photos <span class="font-normal text-[#89928B]">(up to five; refined to consistent square images)</span></label>
                        <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" data-image-profile="product" class="w-full rounded-xl border border-[#DDD7C9] p-3 text-xs file:mr-3 file:rounded-full file:border-0 file:bg-[#F2EEDF] file:px-4 file:py-2 file:font-semibold file:text-[#183E35]">
                        <div v-if="page.listing?.imageUrls?.length" class="mt-3 flex flex-wrap gap-2"><img v-for="(imageUrl, index) in page.listing.imageUrls" :key="imageUrl" :src="imageUrl" :alt="`${form.title || 'Listing'} photo ${index + 1}`" class="size-20 rounded-xl border border-[#E7E0D2] object-cover"></div>
                        <p v-if="page.listing?.imageUrl" class="mt-2 text-xs text-[#73776F]">Choose new photos to replace the current gallery. Leave empty to keep these photos.</p>
                        <p v-if="errorFor('images') || errorFor('images.0')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('images') || errorFor('images.0') }}</p>
                    </div>

                    <fieldset v-if="page.occasions?.length" class="grid gap-3 border-t border-[#EEE9DF] pt-5">
                        <legend class="text-sm font-semibold text-[#343A34]">Moments this listing is perfect for <span class="font-normal text-[#89928B]">(optional)</span></legend>
                        <p class="text-xs leading-5 text-[#89928B]">Choose up to eight occasions. Administrators keep these moments current for the marketplace.</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label v-for="occasion in page.occasions" :key="occasion.id" class="flex items-center gap-3 rounded-xl border border-[#EEE9DF] px-3 py-2.5 text-xs font-medium text-[#52655B]"><input v-model="selectedOccasionIds" type="checkbox" name="occasions[]" :value="occasion.id" class="size-4 accent-[#183E35]"><span>{{ occasion.icon || '✳' }} {{ occasion.name }}</span></label>
                        </div>
                        <p v-if="errorFor('occasions') || errorFor('occasions.0')" class="text-xs text-[#A33C32]">Choose no more than eight active occasions.</p>
                    </fieldset>
                </section>

                <aside class="h-fit rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-6">
                    <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#8A7448]">Ready when you are</p>
                    <h2 class="mt-3 font-serif text-2xl text-[#183E35]">A clear, thoughtful listing</h2>
                    <p class="mt-2 text-xs leading-5 text-[#73776F]">Save privately as a draft, or submit it for our team to review before it appears in the marketplace.</p>
                    <div class="mt-6 grid gap-3">
                        <button class="rounded-full border border-[#CFC9BA] px-5 py-3 text-sm font-semibold text-[#183E35] transition hover:bg-[#F7F5EF]" type="submit">Save draft</button>
                        <button class="rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#28584D]" type="submit" name="submit_for_review" value="1">Submit for review <span aria-hidden="true">→</span></button>
                        <a :href="page.indexUrl" class="py-2 text-center text-xs font-semibold text-[#73776F] hover:text-[#183E35]">Cancel</a>
                    </div>
                </aside>
            </form>
            <form v-else method="post" :action="page.importUrl" enctype="multipart/form-data" class="mt-8 max-w-3xl rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:p-8" data-confirm-action data-confirm-title="Import these listings for review?" data-confirm-message="The uploaded file will create seller listings and submit them to Giftmi for review. Check the file and row count before continuing." data-confirm-button="Import listings" data-confirm-eyebrow="Bulk listing import" data-confirm-icon="↑">
                <input type="hidden" name="_token" :value="page.csrfToken">
                <p class="text-sm leading-6 text-[#53645D]">The template opens in Excel. Keep the column names as provided, add one listing per row, then save as CSV before uploading. Products need a stock quantity; services need a duration and service location. Use an active category slug and upload no more than 100 listings at a time.</p>
                <div v-if="page.availableCategories?.length" class="mt-4 rounded-xl bg-[#F7F5EF] p-4"><p class="text-xs font-bold uppercase tracking-wide text-[#8A7448]">Available category slugs</p><div class="mt-2 flex flex-wrap gap-2"><span v-for="category in page.availableCategories" :key="category.slug" class="rounded-full bg-white px-3 py-1.5 text-xs text-[#53645D]">{{ category.name }} · <code>{{ category.slug }}</code></span></div></div>
                <a :href="page.templateUrl" class="mt-4 inline-flex rounded-full border border-[#D9B879] px-4 py-2.5 text-xs font-semibold text-[#183E35]">Download Excel-compatible template ↓</a>
                <label class="mt-6 block text-sm font-semibold text-[#343A34]">Completed CSV file<input type="file" name="file" accept=".csv,text/csv" required class="mt-2 block w-full rounded-xl border border-[#DDD7C9] p-3 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-[#F2EEDF] file:px-4 file:py-2 file:font-semibold file:text-[#183E35]"></label>
                <p v-if="errorFor('file')" class="mt-2 text-xs text-[#A33C32]">{{ errorFor('file') }}</p>
                <p class="mt-3 text-xs leading-5 text-[#89928B]">Imported listings are sent for review automatically. Add photos to listings from the listings page after import.</p>
                <div class="mt-6 flex flex-wrap gap-3"><button class="rounded-full bg-[#183E35] px-5 py-3 text-sm font-semibold text-white" type="submit">Upload and submit for review →</button><a :href="page.listingIndexUrl" class="rounded-full border border-[#DCD6C9] px-5 py-3 text-sm font-semibold text-[#183E35]">Cancel</a></div>
            </form>
        </main>
    </SellerWorkspaceLayout>
</template>
