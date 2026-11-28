<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/logo_kemhan.png">
    <title inertia>{{ config('app.name', 'Aplikasi Manajemen Servis Hardware') }}</title>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead
</head>
<body class="bg-[#F4F6F9] text-slate-900 antialiased selection:bg-red-900 selection:text-white">
    @inertia
</body>
</html>
