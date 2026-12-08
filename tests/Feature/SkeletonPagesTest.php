<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkeletonPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** شناسه‌ی همه‌ی قالب‌هایی که skeleton-map.js برمی‌گرداند. */
    private function mappedIds(): array
    {
        $js = (string) file_get_contents(resource_path('js/modules/skeleton-map.js'));
        preg_match_all("/'(skeleton-[a-z]+)'/", $js, $matches);

        return array_values(array_unique($matches[1]));
    }

    public function test_every_template_the_map_can_return_exists_in_the_layout(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $ids = $this->mappedIds();

        $this->assertGreaterThanOrEqual(13, count($ids));

        foreach ($ids as $id) {
            $this->assertStringContainsString('<template id="'.$id.'">', $html, $id);
        }

        $this->assertStringContainsString('<template id="skeleton-panel">', $html);
    }

    public function test_templates_are_accessible_and_free_of_inline_style_and_script(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match_all('/<template id="skeleton-[a-z]+">(.*?)<\/template>/s', $html, $matches);

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $template) {
            $this->assertStringContainsString('role="status"', $template);
            $this->assertStringContainsString('class="sr-only"', $template);
            $this->assertStringNotContainsString('style=', $template);
            $this->assertStringNotContainsString('<script', $template);
            $this->assertStringNotContainsString('<a ', $template, 'اسکلت لینک نباید داشته باشد');
            // نشانه‌ی واقعی مسیر صفحه نباید در اسکلت‌ها باشد (SeoPageTest روی صفحه‌های فهرستی به آن حساس است).
            $this->assertStringNotContainsString('class="breadcrumbs"', $template);
        }
    }

    public function test_page_skeletons_reuse_the_real_layout_classes(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        foreach ([
            'skeleton-song' => ['song-hero card', 'song-hero__cover'],
            'skeleton-album' => ['track-list', 'track-item'],
            'skeleton-artists' => ['artist-tile__photo'],
            'skeleton-artist' => ['profile card', 'profile__photo'],
            'skeleton-categories' => ['cat-grid', 'cat-card__head'],
            'skeleton-category' => ['cat-hero'],
            'skeleton-songs' => ['sort-tabs', 'page-head--split', 'grid-list--songs'],
            'skeleton-home' => ['carousel__track', 'song-card__cover'],
            'skeleton-radio' => ['class="onair skeleton-radio"', 'onair__stage', 'onair__lists'],
        ] as $id => $classes) {
            preg_match('/<template id="'.$id.'">(.*?)<\/template>/s', $html, $match);
            $this->assertNotEmpty($match, $id);

            foreach ($classes as $class) {
                $this->assertStringContainsString($class, $match[1], "{$id} should contain {$class}");
            }
        }
    }

    public function test_skeleton_stylesheet_has_every_block_modifier_the_templates_use(): void
    {
        $css = (string) file_get_contents(resource_path('css/skeleton.css'));
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match_all('/<template id="skeleton-[a-z]+">(.*?)<\/template>/s', $html, $matches);

        preg_match_all('/class="([^"]*)"/', implode(' ', $matches[1]), $classes);
        $used = collect($classes[1])->flatMap(fn ($c) => preg_split('/\s+/', $c))
            ->filter(fn ($c) => str_starts_with($c, 'sk') || str_starts_with($c, 'skeleton-radio'))
            ->unique();

        foreach ($used as $class) {
            $this->assertStringContainsString('.'.$class, $css, "کلاس {$class} در skeleton.css نیست");
        }

        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}\b/', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }

    public function test_artists_without_a_photo_get_the_default_avatar_in_the_list(): void
    {
        Artist::factory()->create(['name' => 'بدون عکس', 'photo_path' => null]);
        Artist::factory()->create(['name' => 'با عکس', 'photo_path' => 'artists/p.jpg']);

        $html = $this->get(route('artists.index'))->assertOk()->getContent();

        $this->assertStringContainsString('cover-art--artist', $html);
        $this->assertSame(1, substr_count($html, 'cover-art--artist'));
        $this->assertStringContainsString('artists/p.jpg', $html);
    }

    public function test_categories_get_a_default_backdrop_when_they_have_no_cover(): void
    {
        $with = Category::factory()->create(['name' => 'دارای کاور', 'cover_path' => 'categories/c.jpg', 'parent_id' => null]);
        $without = Category::factory()->create(['name' => 'بدون کاور', 'cover_path' => null, 'parent_id' => null]);

        $html = $this->get(route('categories.index'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'cat-card__backdrop"'));
        $this->assertSame(1, substr_count($html, 'cover-art--category'));
        $this->assertStringContainsString('categories/c.jpg', $html);
        $this->assertStringContainsString('cover-tone-'.($without->getKey() % 8), $html);
        $this->assertNotNull($with);
    }

    public function test_category_cover_styles_exist(): void
    {
        $css = (string) file_get_contents(resource_path('css/cover.css'));

        $this->assertStringContainsString('.cat-card__backdrop', $css);
        $this->assertStringContainsString('.artist-tile__photo .cover-art', $css);
    }
}
