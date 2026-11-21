{{--
    پیام‌های فلش سشن (success و error) را بالای صفحه نشان می‌دهد.
    استفاده در کنترلر: redirect()->...->with('success', 'متن پیام')   یا   ->with('error', '...')
    success بعد از چند ثانیه خودکار بسته می‌شود؛ error تا بسته‌شدن توسط کاربر می‌ماند. منطق در resources/js/modules/toast.js
--}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ], fn ($text) => is_string($text) && $text !== '');
@endphp

@if ($messages !== [])
    <div class="toasts">
        @foreach ($messages as $type => $text)
            <div
                class="toast toast--{{ $type }}"
                role="{{ $type === 'error' ? 'alert' : 'status' }}"
                data-toast
                @if ($type === 'success') data-toast-autohide @endif
            >
                <svg class="toast__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @if ($type === 'success')
                        <circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/>
                    @else
                        <circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/>
                    @endif
                </svg>
                <p class="toast__text">{{ $text }}</p>
                <button type="button" class="toast__close" data-toast-close aria-label="{{ __('ui.close') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        @endforeach
    </div>
@endif
