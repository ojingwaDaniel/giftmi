<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin studio | Merrivanta</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAF7EF] font-sans text-[#242824] antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        @include('admin.partials.sidebar', ['active' => 'overview'])
        <div id="admin-dashboard" class="min-w-0"></div>
    </div>
    <script>window.merrivantaAdminPage = {{ Illuminate\Support\Js::from($page) }};</script>
</body>
</html>
