<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apply to sell | Giftmi</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f5ee] font-sans text-[#183b32] antialiased">
    <header class="border-b border-[#e9e4da] bg-[#fffdf9]"><div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4"><a class="font-serif text-2xl font-semibold" href="{{ route('home') }}">Giftmi</a><a class="text-sm font-semibold text-[#315c4d]" href="{{ route('home') }}">← Back to home</a></div></header>
    <main class="mx-auto max-w-3xl px-5 py-10 sm:py-14">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#c76e50]">Seller community</p>
        <h1 class="mt-2 font-serif text-4xl tracking-tight sm:text-5xl">{{ $sellerProfile ? 'Update your application and reapply' : 'Tell us about your business' }}</h1>
        <p class="mt-4 max-w-2xl text-sm leading-7 text-[#78847d]">@if ($sellerProfile)Update the details Giftmi asked you to review, then send your application back to our team.@else Tell us about what you make or the experiences you offer. Our team reviews each application before a seller can publish on Giftmi.@endif</p>
        @if (session('status'))
            <p role="status" class="mt-6 rounded-2xl border border-[#D9B879]/60 bg-[#F7F0DF] px-5 py-4 text-sm leading-6 text-[#5B4B2B]">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-2xl border border-[#edc2b8] bg-[#fff0ec] px-5 py-4 text-sm text-[#8a392a]">Please review the highlighted fields and try again.</div>
        @endif
        @if ($sellerProfile?->review_notes)<div class="mt-6 rounded-2xl border border-[#E4D2CF] bg-[#FFF5F2] px-5 py-4 text-sm leading-6 text-[#8A392A]"><p class="font-semibold">Previous review notes from Giftmi</p><p class="mt-1 whitespace-pre-line">{{ $sellerProfile->review_notes }}</p></div>@endif
        <form class="mt-8 space-y-8 rounded-3xl border border-[#e9e4da] bg-white p-5 shadow-sm sm:p-8" method="post" action="{{ route('seller.application.store') }}" enctype="multipart/form-data" data-confirm-action data-confirm-title="{{ $sellerProfile ? 'Resubmit your seller application?' : 'Submit your seller application?' }}" data-confirm-message="After submission, you cannot edit your application again until Giftmi has completed its review. Check your details before continuing." data-confirm-button="{{ $sellerProfile ? 'Resubmit for review' : 'Submit for review' }}" data-confirm-eyebrow="Seller application" data-confirm-icon="✓">
            @csrf
            <p class="text-xs text-[#89928b]"><span class="font-bold text-[#A34434]">*</span> Required fields. Optional fields are labelled.</p>
            <section class="space-y-5">
                <div><h2 class="font-serif text-2xl">Your business</h2><p class="mt-1 text-xs text-[#89928b]">Give shoppers a clear picture of who you are and what you do.</p></div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold" for="business_name"><span class="inline-flex items-center gap-1">Business name <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                        <input class="rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_name" name="business_name" value="{{ old('business_name', $sellerProfile?->business_name) }}" required maxlength="150">
                        @error('business_name') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-semibold" for="business_category"><span class="inline-flex items-center gap-1">Business category <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                        <select class="rounded-xl border border-[#d9ded5] bg-white px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_category" name="business_category" required>
                            <option value="">Choose your category</option>
                            @foreach ($businessCategories as $category)
                                <option value="{{ $category->slug }}" @selected(old('business_category', $sellerProfile?->business_category) === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('business_category') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label class="grid gap-2 text-sm font-semibold" for="business_description"><span class="inline-flex items-center gap-1">Tell us about your business <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                    <textarea class="min-h-32 rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_description" name="business_description" required maxlength="3000">{{ old('business_description', $sellerProfile?->business_description) }}</textarea>
                    @error('business_description') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                </label>
                <label class="grid gap-2 text-sm font-semibold" for="business_type"><span class="inline-flex items-center gap-1">What do you offer? <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                    <select class="rounded-xl border border-[#d9ded5] bg-white px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_type" name="business_type" required>
                        <option value="">Choose one</option>
                        <option value="products" @selected(old('business_type', $sellerProfile?->business_type) === 'products')>Physical products</option>
                        <option value="services" @selected(old('business_type', $sellerProfile?->business_type) === 'services')>Services and experiences</option>
                        <option value="both" @selected(old('business_type', $sellerProfile?->business_type) === 'both')>Both products and services</option>
                    </select>
                    @error('business_type') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                </label>
            </section>
            <section class="space-y-5 border-t border-[#eee8dd] pt-7">
                <div><h2 class="font-serif text-2xl">Contact and location</h2><p class="mt-1 text-xs text-[#89928b]">Your city and state appear on your public Giftmi seller profile. Your street address and phone are kept private.</p></div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold" for="business_phone"><span class="inline-flex items-center gap-1">Business phone <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                        <input class="rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_phone" name="business_phone" value="{{ old('business_phone', $sellerProfile?->business_phone) }}" required autocomplete="tel" maxlength="30">
                        @error('business_phone') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-semibold" for="business_registration_number"><span class="inline-flex items-center gap-2">Business registration number <span class="font-normal text-[#89928b]">(optional)</span></span>
                        <input class="rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_registration_number" name="business_registration_number" value="{{ old('business_registration_number', $sellerProfile?->business_registration_number) }}" maxlength="100">
                        @error('business_registration_number') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold" for="business_city"><span class="inline-flex items-center gap-1">Business city <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                        <input class="rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_city" name="business_city" value="{{ old('business_city', $sellerProfile?->business_city) }}" required maxlength="100" autocomplete="address-level2">
                        @error('business_city') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-semibold" for="business_state"><span class="inline-flex items-center gap-1">Business state <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                        <select class="rounded-xl border border-[#d9ded5] bg-white px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_state" name="business_state" required autocomplete="address-level1">
                            <option value="">Choose your state</option>
                            @foreach ($states as $state)
                                <option value="{{ $state }}" @selected(old('business_state', $sellerProfile?->business_state) === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                        @error('business_state') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label class="grid gap-2 text-sm font-semibold" for="business_address"><span class="inline-flex items-center gap-1">Business address <span class="text-[#A34434]" aria-hidden="true">*</span><span class="sr-only">required</span></span>
                    <textarea class="min-h-24 rounded-xl border border-[#d9ded5] px-4 py-3 font-normal outline-none focus:border-[#315c4d] focus:ring-2 focus:ring-[#315c4d]/15" id="business_address" name="business_address" required maxlength="500">{{ old('business_address', $sellerProfile?->business_address) }}</textarea>
                    @error('business_address') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                </label>
            </section>
            <section class="space-y-5 border-t border-[#eee8dd] pt-7">
                <div><h2 class="font-serif text-2xl">A little visual identity</h2><p class="mt-1 text-xs text-[#89928b]">Optional. Add your logo or a banner to help us understand your brand.@if ($sellerProfile) Your current logo and banner stay in place if you leave these blank.@endif</p></div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-semibold" for="business_logo"><span class="inline-flex items-center gap-2">Business logo <span class="font-normal text-[#89928b]">(optional)</span></span><span class="text-xs font-normal text-[#89928b]">PNG, JPG or WebP; normalized to a square</span>
                        <input class="rounded-xl border border-[#d9ded5] p-3 text-xs font-normal file:mr-3 file:rounded-full file:border-0 file:bg-[#edf1eb] file:px-3 file:py-2 file:font-semibold file:text-[#315c4d]" id="business_logo" name="business_logo" type="file" accept="image/jpeg,image/png,image/webp" data-image-profile="logo">
                        @error('business_logo') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                    <label class="grid gap-2 text-sm font-semibold" for="business_banner"><span class="inline-flex items-center gap-2">Business banner <span class="font-normal text-[#89928b]">(optional)</span></span><span class="text-xs font-normal text-[#89928b]">PNG, JPG or WebP; normalized to a wide banner</span>
                        <input class="rounded-xl border border-[#d9ded5] p-3 text-xs font-normal file:mr-3 file:rounded-full file:border-0 file:bg-[#edf1eb] file:px-3 file:py-2 file:font-semibold file:text-[#315c4d]" id="business_banner" name="business_banner" type="file" accept="image/jpeg,image/png,image/webp" data-image-profile="banner">
                        @error('business_banner') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label class="grid gap-2 text-sm font-semibold" for="verification_documents"><span class="inline-flex items-center gap-2">Verification documents <span class="font-normal text-[#89928b]">(optional)</span></span><span class="text-xs font-normal text-[#89928b]">Up to 5 files; PDF, JPG or PNG; 10 MB each</span>
                    <input class="rounded-xl border border-[#d9ded5] p-3 text-xs font-normal file:mr-3 file:rounded-full file:border-0 file:bg-[#edf1eb] file:px-3 file:py-2 file:font-semibold file:text-[#315c4d]" id="verification_documents" name="verification_documents[]" type="file" accept="application/pdf,image/jpeg,image/png" multiple>
                    @error('verification_documents') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                    @error('verification_documents.*') <span class="text-xs font-normal text-red-700">{{ $message }}</span> @enderror
                </label>
            </section>
            <div class="border-t border-[#eee8dd] pt-6">
                <p class="text-xs leading-5 text-[#89928b]">Your application and uploaded documents are stored privately and are only accessible to authorized reviewers.</p>
                <button class="mt-5 w-full rounded-full bg-[#183b32] px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-[#285647] sm:w-auto" type="submit">{{ $sellerProfile ? 'Resubmit for review' : 'Submit for review' }} <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </main>
</body>
</html>
