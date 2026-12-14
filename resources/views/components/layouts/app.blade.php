<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- نشانگر ناوبری PJAX (modules/pjax.js): فقط صفحه‌هایی که با 1 نشان داده شوند بدون بارگذاری کامل عوض می‌شوند. --}}
    <meta name="site-pjax" content="{{ $pjax ? '1' : '0' }}">

    <meta property="og:site_name" content="{{ __('site.name') }}">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:alt" content="{{ $pageTitle }}">

    <meta name="twitter:card" content="{{ $twitterCard }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">
    <meta name="theme-color" content="{{ $themeColor }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    @foreach ($jsonLd as $block)
        <script type="application/ld+json">{!! $block !!}</script>
    @endforeach

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="skip-link">{{ __('site.skip_to_content') }}</a>

    <x-alert />

    @if ($chrome)
        <x-site.header />
    @endif

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    @if ($chrome)
        <x-site.footer />
    @endif

    {{-- نوار پخش ثابت پایین؛ بیرون از <main> تا هنگام عوض شدن صفحه باقی بماند. فقط وقتی چیزی پخش شده دیده می‌شود. --}}
    @if ($chrome)
        <x-site.player-bar />
        <x-site.skeleton />
    @endif

    <x-confirm-modal />
    <x-notice-modal />

    {{-- ورود پاپ‌آپ برای مهمان‌ها (مثلاً هنگام پسندیدن)؛ بیرون از <main> تا موسیقی و صفحه قطع نشوند. --}}
    @if ($chrome)
        @guest
            <x-login-modal />
        @endguest
    @endif
</body>
</html>
