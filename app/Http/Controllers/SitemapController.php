<?php

namespace App\Http\Controllers;

use App\Support\Seo\Sitemap;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(Sitemap $sitemap): Response
    {
        return $this->xml($sitemap->renderIndex());
    }

    public function section(Sitemap $sitemap, string $section, int $page): Response
    {
        $entries = $sitemap->entries($section, $page);

        abort_if($entries === null, 404);

        return $this->xml($sitemap->renderUrlset($entries));
    }

    /** خود فایل نقشه نباید در نتایج جستجو بیاید. */
    private function xml(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
