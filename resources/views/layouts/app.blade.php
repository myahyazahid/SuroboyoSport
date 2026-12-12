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
    <link rel="icon" href="{{ asset('icons/favicon.svg') }}?v=3" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}?v=3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Suroboyo Sport">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-bg text-ink antialiased">
    @php $withNav = ! request()->routeIs('notifications.*'); /* Notifikasi: halaman turunan dari lonceng, tanpa menu bawah. */ @endphp
    <div @class(['relative mx-auto min-h-dvh w-full max-w-[480px] bg-bg sm:border-x sm:border-line', 'pb-[84px]' => $withNav])>
        {{ $slot }}

        @if ($withNav)
            @include('partials.bottom-nav')
        @endif
    </div>

    @livewireScripts
</body>
</html>
