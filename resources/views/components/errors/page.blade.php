@props(['code'])

{{--
    صفحه‌ی خطای مستقل. عمداً از layout اصلی استفاده نمی‌کند تا برای خطای ۵۰۰ (مثلاً قطعی دیتابیس) هم بدون هیچ کوئری و سشنی بالا بیاید.
    اگر به‌جای دکمه‌ی «صفحه‌ی قبلی» لینک بازگشت مناسبی در دسترس نبود، فقط «صفحه‌ی اصلی» کافی است.
--}}
@php
    $page = __('errors.pages.'.$code);
    $retry = ($page['action'] ?? 'back') === 'retry';
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('errors.page_title', ['code' => \App\Support\Persian::digits($code)]) }} | {{ $page['title'] }}</title>
    <meta name="robots" content="noindex,nofollow">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col">
    <main class="error-page" id="main">
        <a href="{{ url('/') }}" class="brand error-page__brand">
            <span class="brand__mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </span>
            <span>R Music</span>
        </a>

        <div class="error-page__card card">
            <p class="error-page__code" aria-hidden="true">{{ \App\Support\Persian::digits($code) }}</p>
            <h1 class="error-page__title">{{ $page['title'] }}</h1>
            <p class="error-page__message">{{ $page['message'] }}</p>

            <div class="error-page__actions">
                <a href="{{ url('/') }}" class="btn btn-primary">{{ __('errors.home') }}</a>

                @if ($retry)
                    <a href="{{ url()->current() }}" class="btn btn-secondary">{{ __('errors.retry') }}</a>
                @else
                    <a href="{{ url()->previous(url('/')) }}" class="btn btn-secondary">{{ __('errors.back') }}</a>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
