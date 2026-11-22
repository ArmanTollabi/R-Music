@props(['user', 'size' => 'sm', 'sync' => false])

{{-- دایره‌ی آواتار: عکس یا حرف اول نام. با sync، بعد از آپلود ایجکسی خودکار به‌روز می‌شود. --}}
<span class="mini-avatar mini-avatar--{{ $size }}" aria-hidden="true">
    <img
        src="{{ $user->avatarUrl() }}"
        alt=""
        width="40"
        height="40"
        @if ($sync) data-user-avatar @endif
        @if (! $user->avatarUrl()) hidden @endif
    >
    <span @if ($sync) data-user-initial @endif @if ($user->avatarUrl()) hidden @endif>{{ mb_substr($user->name, 0, 1) }}</span>
</span>
