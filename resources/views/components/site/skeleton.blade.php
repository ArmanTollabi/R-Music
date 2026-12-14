{{--
    قالب‌های اسکلت برای ناوبری PJAX (modules/pjax.js آن‌ها را هنگام کندی پاسخ در <main> می‌گذارد).
    هر نوع صفحه اسکلت مخصوص خودش را دارد و از همان کلاس‌های چیدمان واقعی استفاده می‌کند تا هنگام جایگزینی، صفحه نپرد.
    نگاشت آدرس ← قالب در modules/skeleton-map.js است. داخل <template> هستند، پس تا وقتی لازم نشوند چیزی نمایش داده نمی‌شود.
--}}

{{-- پیش‌فرض: عنوان و شبکه‌ی کارت. --}}
<template id="skeleton-grid">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head />
        <x-site.skeleton.cards :count="6" />
    </div>
</template>

{{-- بخش محتوای داشبورد. --}}
<template id="skeleton-panel">
    <div class="skeleton skeleton--panel" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <div class="skeleton__head" aria-hidden="true">
            <span class="skeleton__bar skeleton__bar--title"></span>
        </div>
        <x-site.skeleton.rows :count="4" />
    </div>
</template>

{{-- خانه: چند بخش کاروسل. --}}
<template id="skeleton-home">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.section />
        <x-site.skeleton.section />
        <x-site.skeleton.section />
    </div>
</template>

{{-- همه‌ی آهنگ‌ها: سربرگ با شمارنده، تب‌های مرتب‌سازی، شبکه. --}}
<template id="skeleton-songs">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head :split="true" />
        <x-site.skeleton.tabs />
        <x-site.skeleton.cards />
    </div>
</template>

{{-- فهرست ساده: آلبوم‌ها، آهنگ‌های یک خواننده، نتایج جستجو. --}}
<template id="skeleton-listing">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head />
        <x-site.skeleton.cards />
    </div>
</template>

{{-- پلی‌لیست‌ها: سربرگ، تب‌ها، شبکه. --}}
<template id="skeleton-playlists">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head />
        <x-site.skeleton.tabs />
        <x-site.skeleton.cards />
    </div>
</template>

{{-- صفحه‌ی آهنگ: کارت اصلی (کاور، عنوان، خواننده، دکمه‌ها، پخش، دانلود)، متن آهنگ، مرتبط. --}}
<template id="skeleton-song">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.crumbs />

        <section class="song-hero card" aria-hidden="true">
            <div class="song-hero__cover"><span class="sk sk--fill"></span></div>
            <div class="song-hero__body sk-stack">
                <span class="sk sk--title sk--title-lg"></span>
                <span class="sk sk--lead"></span>
                <span class="sk sk--text sk--meta"></span>
                <div class="sk-row">
                    <span class="sk sk--btn"></span>
                    <span class="sk sk--btn"></span>
                </div>
                <div class="sk-row">
                    <span class="sk sk--pill"></span>
                    <span class="sk sk--pill"></span>
                    <span class="sk sk--pill"></span>
                </div>
                <span class="sk sk--btn sk--btn-wide"></span>
                <div class="sk-row">
                    <span class="sk sk--btn"></span>
                    <span class="sk sk--btn"></span>
                </div>
            </div>
        </section>

        <section class="card prose-block sk-stack" aria-hidden="true">
            <span class="sk sk--heading"></span>
            <span class="sk sk--text"></span>
            <span class="sk sk--text"></span>
            <span class="sk sk--text sk--short"></span>
        </section>

        <x-site.skeleton.section :count="5" />
    </div>
</template>

{{-- صفحه‌ی آلبوم: کارت اصلی و فهرست ترک‌ها با دکمه‌های دانلود. --}}
<template id="skeleton-album">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.crumbs />

        <section class="song-hero card" aria-hidden="true">
            <div class="song-hero__cover"><span class="sk sk--fill"></span></div>
            <div class="song-hero__body sk-stack">
                <span class="sk sk--title sk--title-lg"></span>
                <span class="sk sk--lead"></span>
                <span class="sk sk--text sk--meta"></span>
                <div class="sk-row">
                    <span class="sk sk--pill"></span>
                    <span class="sk sk--pill"></span>
                </div>
                <div class="sk-row">
                    <span class="sk sk--btn"></span>
                    <span class="sk sk--btn"></span>
                </div>
            </div>
        </section>

        <section class="card prose-block sk-stack" aria-hidden="true">
            <span class="sk sk--heading"></span>
            <ol class="track-list" role="list">
                @for ($i = 0; $i < 6; $i++)
                    <li class="track-item">
                        <span class="track-item__name">
                            <span class="sk sk--no"></span>
                            <span class="sk sk--text sk--grow"></span>
                        </span>
                        <span class="track-item__downloads">
                            <span class="sk sk--btn sk--btn-sm"></span>
                            <span class="sk sk--btn sk--btn-sm"></span>
                        </span>
                    </li>
                @endfor
            </ol>
        </section>
    </div>
</template>

{{-- صفحه‌ی پلی‌لیست: کارت اصلی با سازنده و آهنگ‌ها. --}}
<template id="skeleton-playlist">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.crumbs />

        <section class="song-hero card" aria-hidden="true">
            <div class="song-hero__cover"><span class="sk sk--fill"></span></div>
            <div class="song-hero__body sk-stack">
                <span class="sk sk--title sk--title-lg"></span>
                <div class="sk-row sk-row--center">
                    <span class="sk sk--avatar"></span>
                    <span class="sk sk--text sk--grow"></span>
                </div>
                <span class="sk sk--lead"></span>
                <span class="sk sk--text sk--meta"></span>
                <div class="sk-row">
                    <span class="sk sk--btn"></span>
                    <span class="sk sk--btn"></span>
                </div>
            </div>
        </section>

        <section class="card prose-block sk-stack" aria-hidden="true">
            <span class="sk sk--heading"></span>
            <x-site.skeleton.rows :count="6" />
        </section>
    </div>
</template>

{{-- خواننده‌ها: کاشی‌های گرد. --}}
<template id="skeleton-artists">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head :lead="false" />
        <ul class="grid-list" role="list" aria-hidden="true">
            @for ($i = 0; $i < 12; $i++)
                <li>
                    <div class="artist-tile">
                        <span class="artist-tile__photo"><span class="sk sk--fill"></span></span>
                        <span class="sk sk--text sk--tile-name"></span>
                    </div>
                </li>
            @endfor
        </ul>
    </div>
</template>

{{-- پروفایل خواننده: عکس، نام، اطلاعات، بیوگرافی، آثار. --}}
<template id="skeleton-artist">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.crumbs />

        <section class="profile card" aria-hidden="true">
            <div class="profile__photo"><span class="sk sk--fill"></span></div>
            <div class="profile__body sk-stack">
                <span class="sk sk--title sk--title-lg"></span>
                <div class="sk-row">
                    <span class="sk sk--text sk--fact"></span>
                    <span class="sk sk--text sk--fact"></span>
                </div>
                <span class="sk sk--heading"></span>
                <span class="sk sk--text"></span>
                <span class="sk sk--text"></span>
                <span class="sk sk--text"></span>
                <span class="sk sk--text sk--short"></span>
            </div>
        </section>

        <x-site.skeleton.section />
    </div>
</template>

{{-- همه‌ی دسته‌بندی‌ها: کارت‌های دسته با سربرگ و چیپ زیردسته. --}}
<template id="skeleton-categories">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.head />
        <ul class="cat-grid" role="list" aria-hidden="true">
            @for ($i = 0; $i < 6; $i++)
                <li>
                    <article class="cat-card">
                        <div class="cat-card__head">
                            <span class="sk sk--icon"></span>
                            <span class="cat-card__title">
                                <span class="sk sk--text sk--cat-name"></span>
                                <span class="sk sk--text sk--cat-count"></span>
                            </span>
                        </div>
                        <div class="cat-card__body">
                            <span class="sk sk--text sk--cat-count"></span>
                            <div class="sk-row">
                                <span class="sk sk--pill"></span>
                                <span class="sk sk--pill"></span>
                            </div>
                        </div>
                    </article>
                </li>
            @endfor
        </ul>
    </div>
</template>

{{-- صفحه‌ی یک دسته: هدر دسته با زیردسته‌ها و شبکه‌ی آهنگ‌ها. --}}
<template id="skeleton-category">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>
        <x-site.skeleton.crumbs />

        <header class="cat-hero" aria-hidden="true">
            <div class="cat-hero__row">
                <span class="sk sk--icon"></span>
                <div class="sk-stack sk-stack--tight">
                    <span class="sk sk--title"></span>
                    <span class="sk sk--text sk--cat-count"></span>
                </div>
            </div>
            <div class="cat-hero__sub">
                <span class="sk sk--text sk--cat-count"></span>
                <div class="sk-row">
                    <span class="sk sk--pill"></span>
                    <span class="sk sk--pill"></span>
                    <span class="sk sk--pill"></span>
                </div>
            </div>
        </header>

        <x-site.skeleton.cards />
    </div>
</template>

{{-- رادیو: همان قاب «ایستگاه زنده»؛ سربرگ، صفحه‌ی فرکانس، کاور، اطلاعات، کنترل‌ها و دو فهرست. --}}
<template id="skeleton-radio">
    <div class="container-page page-stack skeleton" role="status">
        <span class="sr-only">{{ __('ui.loading') }}</span>

        <section class="onair skeleton-radio" aria-hidden="true">
            <header class="onair__head skeleton-radio__head">
                <span class="sk sk--pill sk--badge"></span>
                <span class="sk sk--title sk--title-xl"></span>
                <span class="sk sk--lead"></span>
            </header>

            <span class="sk skeleton-radio__dial"></span>

            <div class="onair__stage">
                <span class="sk skeleton-radio__art"></span>

                <div class="skeleton-radio__panel">
                    <span class="sk sk--text sk--cat-count"></span>
                    <span class="sk sk--title sk--title-lg"></span>
                    <span class="sk sk--text sk--cat-name"></span>
                    <span class="sk skeleton-radio__eq"></span>
                    <span class="sk skeleton-radio__seek"></span>
                    <div class="onair__controls skeleton-radio__controls">
                        <span class="sk sk--circle sk--circle-sm"></span>
                        <span class="sk sk--circle sk--circle-sm"></span>
                        <span class="sk sk--circle sk--circle-lg"></span>
                        <span class="sk sk--circle sk--circle-sm"></span>
                        <span class="sk sk--circle sk--circle-sm"></span>
                    </div>
                </div>
            </div>

            <div class="onair__lists">
                @for ($i = 0; $i < 2; $i++)
                    <div class="skeleton-radio__block">
                        <span class="sk sk--text sk--cat-count"></span>
                        <div class="skeleton-radio__item">
                            <span class="sk skeleton-radio__mini"></span>
                            <span class="skeleton__lines">
                                <span class="sk sk--text"></span>
                                <span class="sk sk--text sk--short"></span>
                            </span>
                        </div>
                    </div>
                @endfor
            </div>
        </section>
    </div>
</template>
