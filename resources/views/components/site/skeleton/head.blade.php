@props(['split' => false, 'lead' => true])

{{-- سربرگ صفحه‌های فهرستی: عنوان و توضیح (و شمارنده در حالت split). --}}
@if ($split)
    <header class="page-head page-head--split" aria-hidden="true">
        <div class="page-head__text">
            <span class="sk sk--title"></span>
            <span class="sk sk--lead"></span>
        </div>
        <span class="sk sk--pill"></span>
    </header>
@else
    <header class="page-head" aria-hidden="true">
        <span class="sk sk--title"></span>
        @if ($lead)
            <span class="sk sk--lead"></span>
        @endif
    </header>
@endif
