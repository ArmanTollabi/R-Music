{{--
    قالب‌های اسکلت برای ناوبری PJAX (modules/pjax.js آن‌ها را هنگام کندی پاسخ در <main> می‌گذارد).
    داخل <template> هستند، پس تا وقتی لازم نشوند هیچ‌چیز نمایش یا خوانده نمی‌شود.
--}}
<template id="skeleton-grid">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>

        <div class="skeleton__head" aria-hidden="true">
            <span class="skeleton__bar skeleton__bar--title"></span>
            <span class="skeleton__bar skeleton__bar--lead"></span>
        </div>

        <div class="skeleton__grid" aria-hidden="true">
            @for ($i = 0; $i < 6; $i++)
                <div class="skeleton__card">
                    <span class="skeleton__cover"></span>
                    <span class="skeleton__bar"></span>
                    <span class="skeleton__bar skeleton__bar--short"></span>
                </div>
            @endfor
        </div>
    </div>
</template>

<template id="skeleton-panel">
    <div class="skeleton skeleton--panel" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>

        <div class="skeleton__head" aria-hidden="true">
            <span class="skeleton__bar skeleton__bar--title"></span>
        </div>

        <div class="skeleton__rows" aria-hidden="true">
            @for ($i = 0; $i < 4; $i++)
                <div class="skeleton__row">
                    <span class="skeleton__thumb"></span>
                    <span class="skeleton__lines">
                        <span class="skeleton__bar"></span>
                        <span class="skeleton__bar skeleton__bar--short"></span>
                    </span>
                </div>
            @endfor
        </div>
    </div>
</template>
