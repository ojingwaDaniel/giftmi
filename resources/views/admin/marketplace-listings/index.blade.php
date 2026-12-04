<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Listing review | Giftmi Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'listings'])
        <main class="mx-auto w-full max-w-6xl min-w-0 px-5 py-10 sm:py-14">
        <div class="mt-9"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Marketplace review</p><h1 class="mt-2 font-serif text-4xl text-[#183E35]">Listings awaiting review</h1><p class="mt-2 text-sm text-[#78847d]">Review product and service listings before they reach shoppers.</p></div>

        @if (session('status'))
            <p role="status" class="mt-6 rounded-2xl border border-[#C7D7C7] bg-[#EDF3EA] px-5 py-4 text-sm text-[#183E35]">{{ session('status') }}</p>
        @endif

        <div class="mt-8 grid gap-5">
            @forelse ($listings as $listing)
                <article class="grid gap-5 rounded-3xl border border-[#E7E0D2] bg-white p-5 sm:grid-cols-[10rem_1fr] sm:p-6">
                    <div class="aspect-square overflow-hidden rounded-2xl bg-[#F2EEDF]">
                        @if ($listing->image_path)
                            <img class="h-full w-full object-cover" src="{{ $listing->imageUrl() }}" alt="{{ $listing->title }}">
                        @else
                            <div class="grid h-full place-items-center font-serif text-4xl text-[#8A7448]">✦</div>
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-[#F2EEDF] px-3 py-1 text-[10px] font-bold uppercase tracking-wide text-[#6D5B35]">{{ $listing->type->value }}</span><span class="text-xs text-[#89928B]">{{ str($listing->category)->replace('_', ' ')->headline() }}</span></div>
                        <h2 class="mt-3 font-serif text-2xl text-[#183E35]">{{ $listing->title }}</h2>
                        <p class="mt-1 text-sm font-semibold">₦{{ number_format((float) $listing->price, 2) }}</p>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-[#62685F]">{{ $listing->description }}</p>
                        @if ($listing->type->value === 'product')
                            <p class="mt-3 text-xs text-[#73776F]">Available quantity: {{ $listing->stock_quantity }}{{ $listing->sku ? ' · SKU '.$listing->sku : '' }}</p>
                        @else
                            <p class="mt-3 text-xs text-[#73776F]">{{ $listing->duration_minutes }} minutes · {{ $listing->service_location }}</p>
                            @if ($listing->availability_notes) <p class="mt-1 text-xs text-[#73776F]">{{ $listing->availability_notes }}</p> @endif
                        @endif
                        <p class="mt-4 border-t border-[#EEE9DF] pt-4 text-xs text-[#89928B]">Submitted by <span class="font-semibold text-[#343A34]">{{ $listing->sellerProfile->business_name }}</span> · {{ $listing->sellerProfile->user->name }} · {{ $listing->submitted_at?->diffForHumans() }}</p>
                        @if ($listing->previous_submission !== null)
                            <section class="mt-5 overflow-hidden rounded-2xl border border-[#D9B879]/50 bg-[#FBF8EF]" aria-label="Changes since previous submission">
                                <div class="border-b border-[#E7E0D2] px-4 py-3">
                                    <h3 class="text-sm font-bold text-[#183E35]">Changes since the previous review</h3>
                                    <p class="mt-1 text-xs leading-5 text-[#73776F]">Field-by-field comparison with the last version reviewed by Giftmi.</p>
                                </div>
                                @if ($listing->submission_changes !== [])
                                    <div class="divide-y divide-[#E7E0D2]">
                                        @foreach ($listing->submission_changes as $change)
                                            <div class="grid gap-2 px-4 py-3 sm:grid-cols-[9rem_1fr_1fr] sm:gap-4">
                                                <p class="text-xs font-semibold text-[#53645D]">{{ $change['label'] }}</p>
                                                <p class="min-w-0 whitespace-pre-wrap break-words text-xs leading-5 text-[#8A4E43]"><span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-[#89928B]">Previous</span>{{ $change['previous'] }}</p>
                                                <p class="min-w-0 whitespace-pre-wrap break-words text-xs leading-5 text-[#183E35]"><span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-[#89928B]">Resubmitted</span>{{ $change['current'] }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="px-4 py-4 text-xs text-[#73776F]">No listing field changes were detected in this submission.</p>
                                @endif
                            </section>
                        @else
                            <p class="mt-5 rounded-xl border border-[#E7E0D2] bg-[#FAF7EF] px-4 py-3 text-xs leading-5 text-[#73776F]">First submission: there is no earlier reviewed version to compare.</p>
                        @endif
                        <form class="mt-5 grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end" method="post" action="{{ route('admin.marketplace-listings.review', $listing) }}" data-confirm-action>
                            @csrf
                            <label class="grid gap-2 text-xs font-semibold text-[#343A34]" for="review_notes_{{ $listing->id }}">Review note <span class="font-normal text-[#89928B]">(required when returning a listing)</span>
                                <textarea class="min-h-16 rounded-xl border border-[#DDD7C9] px-3 py-2 text-sm font-normal outline-none focus:border-[#183E35] focus:ring-2 focus:ring-[#183E35]/10" id="review_notes_{{ $listing->id }}" name="review_notes" maxlength="1000" placeholder="Share a helpful reason if changes are needed."></textarea>
                            </label>
                            <button class="rounded-full border border-[#D8C7BF] px-5 py-3 text-xs font-semibold text-[#8A4E43] transition hover:bg-[#FFF0EC]" type="submit" name="decision" value="reject" data-confirm-title="Return this listing to the seller?" data-confirm-message="This listing will stay off the marketplace. The seller will receive your review note and can submit it again after making changes." data-confirm-button="Return listing" data-confirm-eyebrow="Listing review" data-confirm-icon="↩">Return to seller</button>
                            <button class="rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white transition hover:bg-[#28584D]" type="submit" name="decision" value="publish" data-confirm-title="Approve and publish this listing?" data-confirm-message="‘{{ $listing->title }}’ will become visible to marketplace customers as soon as it is approved." data-confirm-button="Approve & publish" data-confirm-eyebrow="Listing review" data-confirm-icon="✓">Approve & publish</button>
                        </form>
                        @error('decision') <p class="mt-2 text-xs text-[#A33C32]">{{ $message }}</p> @enderror
                        @error('review_notes') <p class="mt-2 text-xs text-[#A33C32]">{{ $message }}</p> @enderror
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-[#D8D2C5] bg-white px-6 py-14 text-center"><span class="mx-auto grid size-12 place-items-center rounded-full bg-[#F2EEDF] font-serif text-2xl text-[#8A7448]">✓</span><h2 class="mt-4 font-serif text-2xl text-[#183E35]">You’re all caught up.</h2><p class="mt-2 text-sm text-[#89928B]">There are no product or service listings waiting for review.</p></div>
            @endforelse
        </div>
        <div class="mt-5">{{ $listings->links() }}</div>
        </main>
    </div>
</body>
</html>
