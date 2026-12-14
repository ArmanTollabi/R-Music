<?php

namespace App\Support\Seo;

use Illuminate\Support\Str;

/** ابزارهای کوچک مشترک سئو: خلاصه‌ی متن و آدرس مطلق. */
final class Meta
{
    /** متن را از تگ‌ها پاک می‌کند، فاصله‌ها را فشرده می‌کند و به طول مشخص می‌رساند. */
    public static function excerpt(?string $text, int $limit): string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return Str::limit($plain, $limit);
    }

    /** آدرس مطلق؛ آدرس کامل همان‌طور می‌ماند، مسیر نسبی با دامنه‌ی سایت کامل می‌شود. */
    public static function absoluteUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : url($path);
    }
}
