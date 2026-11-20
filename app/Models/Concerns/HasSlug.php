<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * اسلاگ یکتای فارسی‌پسند برای مدل‌ها.
 * - اگر اسلاگ خالی باشد از ستون منبع (پیش‌فرض title) ساخته می‌شود.
 * - اگر اسلاگ دستی عوض شود، تمیز و یکتا می‌شود.
 * - اسلاگ تکراری شماره می‌گیرد (نام-2).
 * - Route Model Binding با slug انجام می‌شود.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function (Model $model): void {
            $needsSlug = ! $model->exists
                || blank($model->getOriginal('slug'))
                || $model->isDirty('slug');

            if (! $needsSlug) {
                return;
            }

            $value = $model->getAttribute('slug');

            if (blank($value)) {
                $value = (string) $model->getAttribute($model->slugSourceColumn());
            }

            $model->setAttribute('slug', static::makeUniqueSlug((string) $value, $model));
        });
    }

    public function slugSourceColumn(): string
    {
        return 'title';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function normalizeSlug(string $value): string
    {
        $value = strtr($value, [
            "\u{200C}" => ' ',
            'ي' => 'ی',
            'ك' => 'ک',
        ]);

        $slug = trim(Str::slug($value, '-', null), '-');

        return trim(mb_substr($slug, 0, 120), '-');
    }

    protected static function makeUniqueSlug(string $value, Model $model): string
    {
        $base = static::normalizeSlug($value);

        if ($base === '') {
            $base = Str::lower(class_basename($model)).'-'.Str::lower(Str::random(6));
        }

        $slug = $base;
        $counter = 2;

        while (
            $model::query()
                ->where('slug', $slug)
                ->when($model->exists, fn ($query) => $query->whereKeyNot($model->getKey()))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
