@props(['count' => 6])

{{-- ردیف‌های ساده (ترک‌های آلبوم، آهنگ‌های پلی‌لیست). --}}
<div class="skeleton__rows" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        <div class="skeleton__row">
            <span class="skeleton__thumb"></span>
            <span class="skeleton__lines">
                <span class="sk sk--text"></span>
                <span class="sk sk--text sk--short"></span>
            </span>
        </div>
    @endfor
</div>
