@if ($url)
    <img src="{{ $url }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" width="{{ $size }}" height="{{ $size }}" @if ($lazy) loading="lazy" @endif decoding="async" draggable="false">
@else
    <span class="cover-art cover-art--{{ $kind }} cover-tone-{{ $tone }}" aria-hidden="true">
        <svg class="cover-art__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            @switch($kind)
                @case('album')
                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/>
                    @break
                @case('playlist')
                    <path d="M3 6h13"/><path d="M3 12h13"/><path d="M3 18h7"/><path d="M19 15V4l3 1"/><circle cx="17" cy="16" r="3"/>
                    @break
                @case('category')
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    @break
                @case('artist')
                    <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>
                    @break
                @default
                    <path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>
            @endswitch
        </svg>
    </span>
@endif
