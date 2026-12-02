<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Find thoughtful gifts and memorable experiences from independent Nigerian makers and service providers.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Merrivanta — Make Every Moment Giftable</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div id="app">
        <main class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#c76e50]">Merrivanta</p>
            <h1 class="mt-3 font-serif text-5xl">Make every moment giftable.</h1>
            <p class="mt-4 text-sm text-[#78847d]">Preparing your storefront…</p>
        </main>
    </div>
    <noscript><p class="p-8 text-center">Please enable JavaScript to browse Merrivanta.</p></noscript>
    <script>
        window.merrivantaPage = {{ Illuminate\Support\Js::from($page) }};
    </script>
</body>
</html>
