<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sellerProfile->business_name }} | Giftmi Admin</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f5ee] font-sans text-[#183b32] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'applications'])
        <main class="mx-auto w-full max-w-4xl min-w-0 px-5 py-10 sm:py-14">
        <a class="text-sm font-semibold text-[#315c4d]" href="{{ route('admin.seller-applications.index') }}">← All applications</a>
        <a class="ml-5 text-sm font-semibold text-[#8A7448]" href="{{ route('admin.sellers.index') }}">Seller directory</a>
        @if (session('status')) <div role="status" class="mt-5 rounded-xl border border-[#b8d1bd] bg-[#e8f2e9] px-4 py-3 text-sm text-[#285647]">{{ session('status') }}</div> @endif
        <section class="mt-6 rounded-3xl border border-[#e9e4da] bg-white p-6 sm:p-9">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#c76e50]">{{ str($sellerProfile->status->value)->headline() }} application</p>
            <h1 class="mt-2 font-serif text-4xl">{{ $sellerProfile->business_name }}</h1>
            <p class="mt-2 text-sm text-[#78847d]">Submitted by {{ $sellerProfile->user->name }} ({{ $sellerProfile->user->email }})</p>
            <dl class="mt-8 grid gap-5 sm:grid-cols-2">
                <div><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Business type</dt><dd class="mt-1 text-sm">{{ str($sellerProfile->business_type)->headline() }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Category</dt><dd class="mt-1 text-sm">{{ $sellerProfile->businessCategory?->name ?? str($sellerProfile->business_category)->replace('_', ' ')->headline() }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Business phone</dt><dd class="mt-1 text-sm">{{ $sellerProfile->business_phone }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Business city and state</dt><dd class="mt-1 text-sm">{{ $sellerProfile->business_city ?: 'City not provided' }}{{ $sellerProfile->business_state ? ', '.$sellerProfile->business_state : ' · State not provided' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Registration number</dt><dd class="mt-1 text-sm">{{ $sellerProfile->business_registration_number ?: 'Not provided' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Business address</dt><dd class="mt-1 text-sm leading-6">{{ $sellerProfile->business_address }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-[#89928b]">About the business</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6">{{ $sellerProfile->business_description }}</dd></div>
            </dl>
            <div class="mt-8 border-t border-[#eee8dd] pt-6"><h2 class="font-serif text-xl">Brand assets</h2><p class="mt-1 text-xs text-[#89928b]">Private previews are visible to authorized marketplace reviewers only.</p><div class="mt-4 grid gap-4 sm:grid-cols-2">
                @forelse ($brandAssets as $asset)
                    <article class="overflow-hidden rounded-2xl border border-[#e9e4da] bg-[#fcfbf8]"><div class="border-b border-[#e9e4da] px-4 py-3"><h3 class="text-sm font-semibold text-[#183b32]">{{ $asset['label'] }}</h3><p class="mt-1 text-[10px] uppercase tracking-wide text-[#89928b]">{{ $asset['mimeType'] ?? 'File missing' }}</p></div>@if ($asset['available'])<div class="grid min-h-40 place-items-center bg-[#f3f0e8] p-4"><img class="max-h-72 max-w-full rounded-xl object-contain" src="{{ $asset['previewUrl'] }}" alt="{{ $asset['label'] }} for {{ $sellerProfile->business_name }}"></div>@else<p class="px-4 py-6 text-sm text-[#a34434]">This image upload is missing from app storage.</p>@endif</article>
                @empty
                    <p class="text-sm text-[#89928b] sm:col-span-2">No logo or banner was uploaded.</p>
                @endforelse
            </div>
            </div>
            <div class="mt-8 border-t border-[#eee8dd] pt-6"><h2 class="font-serif text-xl">Business verification documents</h2><p class="mt-1 text-xs text-[#89928b]">Only documents submitted for verification appear here. Logo and banner uploads are shown above.</p>
                @forelse ($verificationDocuments as $file)
                    <article class="mt-5 overflow-hidden rounded-2xl border border-[#e9e4da] bg-[#fcfbf8]">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e9e4da] px-4 py-3">
                            <div><h3 class="text-sm font-semibold text-[#183b32]">{{ str($file['document']->document_type)->replace('_', ' ')->headline() }}</h3><p class="mt-1 text-[10px] uppercase tracking-wide text-[#89928b]">{{ $file['mimeType'] }} · {{ $file['statusLabel'] }}</p></div>
                            @if ($file['available'])<a class="rounded-full border border-[#d9ded5] bg-white px-3 py-2 text-xs font-semibold text-[#315c4d] hover:border-[#315c4d]" href="{{ $file['downloadUrl'] }}">Download ↓</a>@endif
                        </div>
                        @if (! $file['available'])
                            <p class="px-4 py-6 text-sm text-[#a34434]">This upload is missing from app storage. Restore it from a backup or upload it again.</p>
                        @elseif (str_starts_with($file['mimeType'], 'image/'))
                            <div class="grid min-h-40 place-items-center bg-[#f3f0e8] p-4"><img class="max-h-96 max-w-full rounded-xl object-contain" src="{{ $file['previewUrl'] }}" alt="{{ str($file['document']->document_type)->replace('_', ' ')->headline() }} submitted by {{ $sellerProfile->business_name }}" loading="lazy"></div>
                        @elseif ($file['mimeType'] === 'application/pdf')
                            <iframe class="h-[34rem] w-full bg-white" src="{{ $file['previewUrl'] }}" title="{{ str($file['document']->document_type)->replace('_', ' ')->headline() }} preview for {{ $sellerProfile->business_name }}" loading="lazy"></iframe>
                        @else
                            <p class="px-4 py-6 text-sm text-[#78847d]">Preview isn’t available for this file type. Use Download to review it.</p>
                        @endif
                    </article>
                @empty
                    <p class="mt-4 text-sm text-[#89928b]">No verification documents were uploaded.</p>
                @endforelse
            </div>
            @if ($sellerProfile->status->value === 'pending')
                <div class="mt-8 grid gap-6 border-t border-[#eee8dd] pt-6 sm:grid-cols-2">
                    <form method="post" action="{{ route('admin.seller-applications.approve', $sellerProfile) }}" data-confirm-action data-confirm-title="Approve this seller?" data-confirm-message="{{ $sellerProfile->business_name }} will gain access to seller tools and can publish listings after review." data-confirm-button="Approve seller" data-confirm-eyebrow="Seller application" data-confirm-icon="✓">@csrf
                        <label class="grid gap-2 text-sm font-semibold" for="approve-notes">Review notes <span class="font-normal text-[#89928b]">(optional)</span><textarea class="min-h-24 rounded-xl border border-[#d9ded5] px-4 py-3 font-normal" id="approve-notes" name="review_notes" maxlength="1000"></textarea></label>
                        <button class="mt-3 rounded-full bg-[#183b32] px-5 py-3 text-sm font-semibold text-white hover:bg-[#285647]" type="submit">Approve seller</button>
                    </form>
                    <form method="post" action="{{ route('admin.seller-applications.reject', $sellerProfile) }}" data-confirm-action data-confirm-title="Reject this seller application?" data-confirm-message="The applicant will be notified with the reason entered here. They will not be able to use seller tools." data-confirm-button="Reject application" data-confirm-eyebrow="Seller application" data-confirm-icon="!">@csrf
                        <label class="grid gap-2 text-sm font-semibold" for="reject-notes">Reason for rejection<textarea class="min-h-24 rounded-xl border border-[#d9ded5] px-4 py-3 font-normal" id="reject-notes" name="review_notes" required maxlength="1000"></textarea></label>
                        @error('review_notes') <span class="mt-2 block text-xs text-red-700">{{ $message }}</span> @enderror
                        <button class="mt-3 rounded-full border border-[#b75442] px-5 py-3 text-sm font-semibold text-[#a34434] hover:bg-[#fff0ec]" type="submit">Reject application</button>
                    </form>
                </div>
            @elseif ($sellerProfile->review_notes)
                <div class="mt-8 border-t border-[#eee8dd] pt-6"><h2 class="text-xs font-bold uppercase tracking-wide text-[#89928b]">Review notes</h2><p class="mt-2 whitespace-pre-line text-sm leading-6">{{ $sellerProfile->review_notes }}</p></div>
            @endif
            @if ($sellerProfile->status->value === 'approved')
                <form class="mt-8 border-t border-[#eee8dd] pt-6" method="post" action="{{ route('admin.sellers.suspend', $sellerProfile) }}" data-confirm-action data-confirm-title="Suspend this seller?" data-confirm-message="{{ $sellerProfile->business_name }} and its listings will be suspended from the marketplace. The reason entered below will be recorded." data-confirm-button="Suspend seller" data-confirm-eyebrow="Seller account change" data-confirm-icon="!">@csrf
                    <h2 class="font-serif text-xl text-[#183b32]">Seller account controls</h2>
                    <label class="mt-3 grid gap-2 text-sm font-semibold" for="suspension-notes">Reason for suspension<textarea id="suspension-notes" name="review_notes" required maxlength="1000" class="min-h-24 rounded-xl border border-[#d9ded5] px-4 py-3 font-normal" placeholder="Explain why the seller account should be suspended."></textarea></label>
                    <button class="mt-3 rounded-full bg-[#a34434] px-5 py-3 text-sm font-semibold text-white hover:bg-[#82372d]" type="submit">Suspend seller</button>
                </form>
            @elseif ($sellerProfile->status->value === 'suspended')
                <form class="mt-8 border-t border-[#eee8dd] pt-6" method="post" action="{{ route('admin.sellers.reinstate', $sellerProfile) }}" data-confirm-action data-confirm-title="Reinstate this seller?" data-confirm-message="This restores approved seller access for {{ $sellerProfile->business_name }} and makes its eligible listings visible again." data-confirm-button="Reinstate seller" data-confirm-eyebrow="Seller account change" data-confirm-icon="✓">@csrf<h2 class="font-serif text-xl text-[#183b32]">Seller account controls</h2><p class="mt-2 text-sm text-[#78847d]">This seller is suspended and their listings are hidden. Reinstate to restore approved seller access.</p><button class="mt-3 rounded-full bg-[#183b32] px-5 py-3 text-sm font-semibold text-white hover:bg-[#285647]" type="submit">Reinstate seller</button></form>
            @endif
        </section>
        </main>
    </div>
</body>
</html>
