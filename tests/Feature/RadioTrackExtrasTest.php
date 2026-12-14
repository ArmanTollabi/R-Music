<?php

namespace Tests\Feature;

use App\Models\Song;
use App\Models\User;
use App\Services\ImageVariants;
use App\Support\PlayerTrack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RadioTrackExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function playable(array $attributes = []): Song
    {
        $song = Song::factory()->create($attributes);
        $song->files()->create(['quality' => 320, 'path' => 'songs/'.$song->id.'/320.mp3', 'size_bytes' => 2048]);

        return $song;
    }

    public function test_thumb_is_null_without_a_cover(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);

        $this->assertNull(PlayerTrack::thumbUrl($song));
    }

    public function test_thumb_falls_back_to_the_original_cover_when_variants_are_missing(): void
    {
        $song = Song::factory()->create(['cover_path' => 'songs/covers/a.jpg']);

        $this->assertSame($song->coverUrl(), PlayerTrack::thumbUrl($song));
    }

    public function test_thumb_uses_the_160_variant_when_variants_exist(): void
    {
        $song = Song::factory()->create(['cover_path' => 'songs/covers/a.jpg']);
        Storage::disk('public')->put('songs/covers/a-320.webp', 'x');

        $this->assertStringEndsWith('songs/covers/a-160.webp', (string) PlayerTrack::thumbUrl($song));
        $this->assertTrue(app(ImageVariants::class)->has('songs/covers/a.jpg'));
    }

    public function test_radio_next_reports_thumb_and_liked_for_the_member(): void
    {
        $song = $this->playable(['cover_path' => 'songs/covers/a.jpg']);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson(route('radio.next'))->assertOk()
            ->assertJsonPath('id', $song->id)
            ->assertJsonPath('thumb', $song->coverUrl())
            ->assertJsonPath('liked', false);

        $user->likedSongs()->attach($song->getKey());

        $this->actingAs($user)->getJson(route('radio.next'))->assertOk()->assertJsonPath('liked', true);
    }

    public function test_radio_next_reports_liked_false_for_guests(): void
    {
        $this->playable();

        $this->getJson(route('radio.next'))->assertOk()->assertJsonPath('liked', false);
    }

    public function test_radio_next_gives_the_real_like_urls_that_work_with_the_slug_route_key(): void
    {
        $song = $this->playable();
        $user = User::factory()->create();

        $json = $this->actingAs($user)->getJson(route('radio.next'))->assertOk()
            ->assertJsonPath('like_url', route('songs.like', $song))
            ->assertJsonPath('unlike_url', route('songs.unlike', $song))
            ->json();

        $this->assertStringContainsString(rawurlencode((string) $song->getRouteKey()), $json['like_url']);
        $this->actingAs($user)->postJson($json['like_url'])->assertOk()->assertJsonPath('liked', true);
        $this->actingAs($user)->deleteJson($json['unlike_url'])->assertOk()->assertJsonPath('liked', false);
    }

    public function test_like_routes_used_by_the_radio_button_answer_json(): void
    {
        $song = $this->playable();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('songs.like', $song))->assertOk()->assertJsonPath('liked', true);
        $this->actingAs($user)->deleteJson(route('songs.unlike', $song))->assertOk()->assertJsonPath('liked', false);
        auth()->logout();
        $this->postJson(route('songs.like', $song))->assertUnauthorized();
    }
}
