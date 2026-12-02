<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ $page['csrfToken'] }}">
    <title>Your shopping bag | Merrivanta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div id="shopping-cart"></div>
    <script>window.merrivantaCartPage = {{ Illuminate\Support\Js::from($page) }};</script>
</body>
</html>
