<?php

namespace App\View\Components\Layouts;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class App extends Component
{
    public string $pageTitle;

    public string $pageDescription;

    public string $canonicalUrl;

    /**
     * @param  bool  $chrome  false یعنی بدون هدر و فوتر (مثل صفحه‌های ورود و ثبت‌نام)
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $canonical = null,
        public string $robots = 'index,follow',
        public ?string $ogImage = null,
        public string $ogType = 'website',
        public bool $chrome = true,
    ) {
        $siteName = __('site.name');

        $this->pageTitle = $title ? $title.' | '.$siteName : $siteName;
        $this->pageDescription = $description ?? __('site.description');
        $this->canonicalUrl = $canonical ?? url()->current();
    }

    public function render(): View
    {
        return view('components.layouts.app');
    }
}
