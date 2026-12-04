<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Seller profile updates | Giftmi Admin</title>@fonts @vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-[#f8f5ee] font-sans text-[#183b32] antialiased">
<div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
    @include('admin.partials.sidebar', ['active' => 'profile-updates'])
    <main class="mx-auto w-full max-w-7xl min-w-0 px-5 py-10 sm:px-8 sm:py-14">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#8A7448]">Storefront moderation</p><h1 class="mt-2 font-serif text-4xl sm:text-5xl">Seller profile updates</h1><p class="mt-3 max-w-3xl text-sm leading-6 text-[#78847d]">Review proposed storefront changes. The current approved details remain public until you approve an update.</p>
        @if (session('status'))<div class="mt-6 rounded-2xl border border-[#c8d9c7] bg-[#eef5ec] px-5 py-4 text-sm text-[#315c4d]">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mt-6 rounded-2xl border border-[#e4c7c1] bg-[#fff5f2] px-5 py-4 text-sm text-[#8a392a]">{{ $errors->first() }}</div>@endif
        <div class="mt-8 grid gap-5">
            @forelse ($profiles as $profile)
                @php($changes = $profile->pending_profile_changes ?? [])
                @php($labels = ['business_name' => 'Business name', 'business_description' => 'About', 'business_category' => 'Category', 'business_type' => 'Offers', 'business_address' => 'Business address', 'business_city' => 'City', 'business_state' => 'State', 'business_phone' => 'Phone', 'business_registration_number' => 'Registration number'])
                <article class="overflow-hidden rounded-3xl border border-[#e7e0d2] bg-white">
                    <header class="flex flex-wrap items-start justify-between gap-4 border-b border-[#eee8dd] px-5 py-5 sm:px-7"><div><p class="text-[10px] font-bold uppercase tracking-[.15em] text-[#8A7448]">{{ $profile->profile_update_submitted_at?->format('M j, Y · g:i a') }}</p><h2 class="mt-1 font-serif text-2xl text-[#183E35]">{{ $profile->business_name }}</h2><p class="mt-1 text-xs text-[#78847d]">{{ $profile->user?->name }} · {{ $profile->user?->email }} · {{ $profile->business_city }}, {{ $profile->business_state }}</p></div><span class="rounded-full bg-[#FBF7EA] px-3 py-2 text-xs font-bold text-[#765F32]">Awaiting review</span></header>
                    <div class="grid gap-6 p-5 sm:p-7 xl:grid-cols-[1fr_.8fr]">
                        <section><h3 class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Proposed changes</h3><dl class="mt-3 divide-y divide-[#eee8dd] rounded-2xl border border-[#eee8dd]">
                            @foreach ($labels as $field => $label)
                                @if (array_key_exists($field, $changes) && $changes[$field] !== $profile->{$field})<div class="grid gap-1 px-4 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4"><dt class="text-xs font-semibold text-[#78847d]">{{ $label }}</dt><dd class="whitespace-pre-line break-words text-sm text-[#343a34]">{{ $changes[$field] ?: '—' }}</dd></div>@endif
                            @endforeach
                        </dl>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            @foreach (['logo' => 'Business logo', 'banner' => 'Business banner'] as $asset => $label)
                                @php($field = $asset === 'logo' ? 'business_logo_path' : 'business_banner_path')
                                @if (!empty($changes[$field]))<figure class="overflow-hidden rounded-2xl border border-[#e7e0d2] bg-[#faf7ef]"><figcaption class="px-3 py-2 text-[10px] font-bold uppercase tracking-wide text-[#78847d]">Proposed {{ $label }}</figcaption><img class="{{ $asset === 'logo' ? 'mx-auto h-40 w-40 object-contain p-3' : 'h-40 w-full object-cover' }}" src="{{ route('admin.seller-profile-updates.assets.preview', [$profile, $asset]) }}" alt="Proposed {{ strtolower($label) }} for {{ $profile->business_name }}"></figure>@endif
                            @endforeach
                        </div></section>
                        <section class="rounded-2xl bg-[#faf8f2] p-4 sm:p-5"><h3 class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Currently public</h3><p class="mt-1 text-sm text-[#78847d]">This approved profile stays visible while changes are reviewed.</p><div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @if ($profile->business_logo_path)<figure class="overflow-hidden rounded-xl border border-[#e7e0d2] bg-white"><figcaption class="px-3 py-2 text-[10px] font-semibold text-[#78847d]">Current logo</figcaption><img class="mx-auto h-28 w-28 object-contain p-2" src="{{ route('marketplace.sellers.asset', [$profile, 'logo']) }}" alt="Current seller logo"></figure>@endif
                            @if ($profile->business_banner_path)<figure class="overflow-hidden rounded-xl border border-[#e7e0d2] bg-white"><figcaption class="px-3 py-2 text-[10px] font-semibold text-[#78847d]">Current banner</figcaption><img class="h-28 w-full object-cover" src="{{ route('marketplace.sellers.asset', [$profile, 'banner']) }}" alt="Current seller banner"></figure>@endif
                        </div>
                        <form class="mt-5 space-y-3" method="post" action="{{ route('admin.seller-profile-updates.approve', $profile) }}" data-confirm-action data-confirm-title="Approve storefront changes?" data-confirm-message="The proposed profile and brand images will replace the current public details for {{ $profile->business_name }}." data-confirm-button="Approve changes" data-confirm-eyebrow="Seller profile review" data-confirm-icon="✓">@csrf<label class="grid gap-2 text-xs font-semibold text-[#53645D]">Review note <span class="font-normal text-[#89928b]">(optional)</span><textarea class="min-h-20 rounded-xl border border-[#ddd7c9] bg-white px-3 py-3 text-sm font-normal" name="review_notes" maxlength="1000" placeholder="Share a brief note with the seller"></textarea></label><button class="rounded-full bg-[#183E35] px-5 py-3 text-xs font-semibold text-white" type="submit">Approve and publish</button></form>
                        <form class="mt-5 space-y-3 border-t border-[#e7e0d2] pt-5" method="post" action="{{ route('admin.seller-profile-updates.reject', $profile) }}" data-confirm-action data-confirm-title="Return these profile changes?" data-confirm-message="The approved storefront remains unchanged. The seller will see your feedback and can update and resubmit these proposed changes." data-confirm-button="Return with feedback" data-confirm-eyebrow="Seller profile review" data-confirm-icon="!">@csrf<label class="grid gap-2 text-xs font-semibold text-[#53645D]">What should the seller change?<textarea class="min-h-20 rounded-xl border border-[#ddd7c9] bg-white px-3 py-3 text-sm font-normal" name="review_notes" required maxlength="1000" placeholder="Give clear, actionable feedback"></textarea></label><button class="rounded-full border border-[#d7a49b] px-5 py-3 text-xs font-semibold text-[#a34434]" type="submit">Return for changes</button></form>
                        </section>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-[#e7e0d2] bg-white px-6 py-16 text-center"><p class="font-serif text-3xl text-[#183E35]">No profile changes to review</p><p class="mt-2 text-sm text-[#78847d]">New seller storefront submissions will appear here.</p></div>
            @endforelse
        </div>
        <div class="mt-6">{{ $profiles->links() }}</div>
    </main>
</div>
</body></html>
