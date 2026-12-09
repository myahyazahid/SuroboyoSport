<!DOCTYPE html>
<html lang="id" class="th-light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="Cek slot kosong lapangan futsal, badminton, mini soccer, dan padel di Surabaya, lalu booking langsung.">

    @include('partials.theme-init')

    <meta name="theme-color" content="#836EF9">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Suroboyo Sport">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-bg text-ink antialiased">
    <div class="relative mx-auto min-h-dvh w-full max-w-[480px] bg-bg pb-[84px] sm:border-x sm:border-line">
        {{ $slot }}

        @include('partials.bottom-nav')
    </div>

    @livewireScripts
</body>
</html>
