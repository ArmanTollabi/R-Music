<?php

namespace App\Support\Seo;

/**
 * متن robots.txt. مسیرهای بسته‌شده همان‌هایی‌اند که برای موتور جستجو ارزشی ندارند:
 * پنل‌ها، ورود، جستجوی داخلی، دانلود/استریم فایل و فهرست‌های مرتب‌شده‌ی تکراری.
 * هر الگو در تست با مسیرهای واقعی سایت تطبیق داده می‌شود.
 */
class Robots
{
    /** @var list<string> */
    public const DISALLOW = [
        '/admin',
        '/dashboard',
        '/login',
        '/register',
        '/logout',
        '/search',
        '/radio/next',
        '/songs/*/download/',
        '/songs/*/stream/',
        '/songs/*/listens',
        '/albums/*/download/',
        '/albums/*/tracks/',
        '/*?*sort=',
    ];

    public static function render(string $sitemapUrl): string
    {
        $lines = ['User-agent: *'];

        foreach (self::DISALLOW as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.$sitemapUrl;

        return implode("\n", $lines)."\n";
    }
}
