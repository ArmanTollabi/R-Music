<?php

namespace Tests\Feature;

use App\Support\Seo\Robots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RobotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_static_robots_file_must_not_shadow_the_route(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_robots_is_plain_text_and_points_to_the_sitemap(): void
    {
        $response = $this->get('/robots.txt')->assertOk();

        $this->assertStringContainsString('text/plain', $response->headers->get('Content-Type'));
        $response->assertSee('User-agent: *', false)
            ->assertSee('Sitemap: '.route('sitemap.index'), false);
    }

    /** آیا مسیر با یکی از الگوهای Disallow بسته می‌شود؟ (* یعنی هر چیزی، الگو از ابتدای مسیر) */
    private function blocked(string $path): bool
    {
        foreach (Robots::DISALLOW as $pattern) {
            $regex = '#^'.str_replace('\*', '.*', preg_quote($pattern, '#')).'#';

            if (preg_match($regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    public function test_private_and_worthless_paths_are_blocked(): void
    {
        $paths = [
            route('admin.home', [], false),
            route('dashboard.profile', [], false),
            route('login', [], false),
            route('register', [], false),
            route('logout', [], false),
            route('search', [], false),
            route('search.results', [], false),
            route('radio.next', [], false),
            route('songs.download', ['song' => 'x', 'quality' => 128], false),
            route('songs.stream', ['song' => 'x', 'quality' => 320], false),
            route('songs.listens', ['song' => 'x'], false),
            route('albums.download', ['album' => 'x', 'quality' => 128], false),
            route('albums.tracks.download', ['album' => 'x', 'track' => 1, 'quality' => 128], false),
            route('songs.index', ['sort' => 'popular'], false),
        ];

        foreach ($paths as $path) {
            $this->assertTrue($this->blocked($path), "باید بسته باشد: {$path}");
        }
    }

    public function test_public_pages_are_never_blocked(): void
    {
        $paths = [
            route('home', [], false),
            route('songs.index', [], false),
            route('songs.show', ['song' => 'x'], false),
            route('albums.index', [], false),
            route('albums.show', ['album' => 'x'], false),
            route('artists.index', [], false),
            route('artists.show', ['artist' => 'x'], false),
            route('artists.songs', ['artist' => 'x'], false),
            route('categories.index', [], false),
            route('categories.show', ['category' => 'x'], false),
            route('playlists.index', [], false),
            route('playlists.show', ['playlist' => 'x'], false),
            route('radio', [], false),
            route('sitemap.index', [], false),
        ];

        foreach ($paths as $path) {
            $this->assertFalse($this->blocked($path), "نباید بسته باشد: {$path}");
        }
    }
}
