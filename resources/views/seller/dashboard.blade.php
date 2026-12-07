<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Seller dashboard | Giftmi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div id="seller-dashboard" data-business-name="{{ $sellerProfile->business_name }}" data-business-category="{{ $sellerProfile->businessCategory?->name ?? str($sellerProfile->business_category)->replace('-', ' ')->headline() }}" data-owner-name="{{ auth()->user()->name }}" data-application-status="{{ $sellerProfile->status->value }}" data-rejected-listing-title="{{ $latestRejectedListing['title'] ?? '' }}" data-rejected-listing-type="{{ $latestRejectedListing['type'] ?? '' }}" data-rejected-listing-note="{{ $latestRejectedListing['reviewNotes'] ?? '' }}" data-out-of-stock-listings="{{ json_encode($outOfStockListings, JSON_HEX_APOS | JSON_HEX_QUOT) }}" data-listing-count="{{ $listingCount }}" data-published-listing-count="{{ $publishedListingCount }}" data-orders-count="{{ $ordersCount }}" data-new-orders-count="{{ $newOrdersCount }}" data-home-url="{{ route('home') }}" data-logout-url="{{ route('logout') }}" data-logo-url="{{ asset('images/giftmi-wordmark.svg') }}" data-dashboard-url="{{ route('seller.dashboard') }}" data-customer-orders-url="{{ route('customer.dashboard') }}#orders" data-listing-index-url="{{ $listingIndexUrl }}" data-orders-url="{{ $ordersUrl }}" data-payout-url="{{ $payoutUrl }}" data-profile-settings-url="{{ $profileSettingsUrl }}" data-public-profile-url="{{ $publicProfileUrl }}" data-application-url="{{ $applicationUrl }}" data-feedback-url="{{ route('seller.feedback.store') }}" data-status-message="{{ session('status') }}">
        <main class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Giftmi seller studio</p>
            <h1 class="mt-3 font-serif text-5xl text-[#183E35]">Welcome to your dashboard.</h1>
            <p class="mt-4 text-sm text-[#73776F]">Preparing your seller workspace…</p>
        </main>
    </div>
</body>
</html>
