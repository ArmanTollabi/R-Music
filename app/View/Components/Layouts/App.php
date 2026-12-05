<?php

namespace App\View\Components\Layouts;

use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class App extends Component
{
    /** رنگ نوار مرورگر موبایل؛ برابر --bg در tokens.css. */
    public const THEME_COLOR = '#0a0a0a';

    public const DESCRIPTION_LIMIT = 160;

    /** سقف شماره‌ی صفحه برای عنوان و canonical؛ جلوی مقدارهای دلخواه و عجیب را می‌گیرد. */
    private const MAX_PAGE = 10000;

    public string $pageTitle;

    public string $pageDescription;

    public string $canonicalUrl;

    /** آدرس مطلق تصویر اشتراک‌گذاری (کاور صفحه، وگرنه تصویر پیش‌فرض برند). */
    public string $ogImageUrl;

    /** summary_large_image برای تصویر پیش‌فرض (۱۲۰۰×۶۳۰)، summary برای کاورهای مربعی. */
    public string $twitterCard;

    public string $themeColor = self::THEME_COLOR;

    /** @var list<string> بلوک‌های JSON-LD آماده‌ی چاپ (امن برای داخل تگ script). */
    public array $jsonLd;

    /**
     * @param  bool  $chrome  false یعنی بدون هدر و فوتر (مثل صفحه‌های ورود و ثبت‌نام)
     * @param  bool  $pjax  false یعنی صفحه با ناوبری PJAX عوض نشود (مثل داشبورد)؛ فقط صفحه‌های عمومی کامل true هستند
     * @param  list<array<string, mixed>>  $schema  بلوک‌های داده‌ی ساختاریافته (schema.org)
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $canonical = null,
        public string $robots = 'index,follow',
        public ?string $ogImage = null,
        public string $ogType = 'website',
        public bool $chrome = true,
        public bool $pjax = true,
        public array $schema = [],
    ) {
        $siteName = __('site.name');
        $page = $this->currentPage();

        // صفحه‌ی دوم به بعد عنوان جدا دارند تا موتور جستجو آن‌ها را تکراری نبیند.
        $suffix = $title && $page > 1 ? ' - '.__('seo.page', ['number' => Persian::digits($page)]) : '';

        $this->pageTitle = $title ? $title.$suffix.' | '.$siteName : $siteName;
        $this->pageDescription = $this->cleanDescription($description ?? __('site.description'));
        $this->canonicalUrl = $canonical ?? $this->selfCanonical($page);
        $this->ogImageUrl = $this->absoluteImage($ogImage);
        $this->twitterCard = $ogImage ? 'summary' : 'summary_large_image';
        $this->jsonLd = array_map(
            fn (array $block): string => (string) json_encode(
                $block,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
            ),
            $schema,
        );
        // بدون هدر و فوتر (ورود/ثبت‌نام/ادمین) هیچ‌وقت PJAX نیست.
        $this->pjax = $pjax && $chrome;
    }

    public function render(): View
    {
        return view('components.layouts.app');
    }

    /** شماره‌ی صفحه‌ی فهرست؛ مقدار نامعتبر یا کمتر از ۱ یعنی صفحه‌ی اول. */
    private function currentPage(): int
    {
        $raw = request()->query('page');

        if (! is_string($raw) || ! ctype_digit($raw)) {
            return 1;
        }

        return max(1, min((int) $raw, self::MAX_PAGE));
    }

    /** canonical خودارجاع: بدون پارامترهای اضافه، فقط ?page برای صفحه‌ی دوم به بعد. */
    private function selfCanonical(int $page): string
    {
        $url = url()->current();

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    private function cleanDescription(string $text): string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        return Str::limit($plain, self::DESCRIPTION_LIMIT);
    }

    private function absoluteImage(?string $image): string
    {
        if ($image === null || $image === '') {
            return asset('images/og-default.png');
        }

        return Str::startsWith($image, ['http://', 'https://']) ? $image : url($image);
    }
}
