<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ $page['csrfToken'] }}">
    <title>{{ $page['name'] }} | Merrivanta</title>
    <meta name="description" content="Discover {{ $page['name'] }} on Merrivanta, an independent maker of thoughtful gifts and experiences.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div id="seller-public-profile"></div>
    <script>window.merrivantaSellerProfilePage = {{ Illuminate\Support\Js::from($page) }};</script>
</body>
</html>
