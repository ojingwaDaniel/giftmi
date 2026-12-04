<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profile settings | Giftmi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
<div id="seller-profile-settings"></div>
<script>window.giftmiSellerProfileSettingsPage = @json([
    'profile' => $profile->only(['business_name','business_description','business_category','business_type','business_address','business_city','business_state','business_phone','business_registration_number']),
    'old' => collect(['business_name','business_description','business_category','business_type','business_address','business_city','business_state','business_phone','business_registration_number'])->mapWithKeys(fn ($field) => [$field => old($field)])->all(),
    'pending' => $profile->pending_profile_changes,
    'updateStatus' => $profile->profile_update_status,
    'reviewNotes' => $profile->profile_update_notes,
    'submittedAt' => $profile->profile_update_submitted_at?->format('M j, Y · g:i a'),
    'categories' => $categories->map(fn ($category) => ['name' => $category->name, 'slug' => $category->slug])->values(),
    'states' => $states,
    'urls' => ['dashboard' => $dashboardUrl, 'profileSettings' => $profileSettingsUrl, 'listingIndex' => $listingIndexUrl, 'orders' => $ordersUrl, 'payout' => $payoutUrl, 'customerOrders' => $customerOrdersUrl, 'application' => $applicationUrl, 'home' => $homeUrl, 'logout' => $logoutUrl, 'update' => route('seller.profile.update'), 'activeLogo' => $profile->business_logo_path ? route('seller.profile.asset', 'logo') : null, 'activeBanner' => $profile->business_banner_path ? route('seller.profile.asset', 'banner') : null, 'pendingLogo' => data_get($profile->pending_profile_changes, 'business_logo_path') ? route('seller.profile.asset', 'pending-logo') : null, 'pendingBanner' => data_get($profile->pending_profile_changes, 'business_banner_path') ? route('seller.profile.asset', 'pending-banner') : null],
    'businessName' => $profile->business_name,
    'csrfToken' => csrf_token(),
    'statusMessage' => session('status'),
    'errors' => $errors->all(),
])</script>
</body>
</html>
