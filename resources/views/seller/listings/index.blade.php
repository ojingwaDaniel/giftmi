<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Seller listings | Merrivanta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7EF] font-sans antialiased">
    <div id="seller-listings">
        <main class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8A7448]">Merrivanta seller studio</p>
            <h1 class="mt-3 font-serif text-5xl text-[#183E35]">Preparing your collection…</h1>
        </main>
    </div>
    <script>
        window.merrivantaListingsPage = {{ Illuminate\Support\Js::from($page) }};
    </script>
</body>
</html>
