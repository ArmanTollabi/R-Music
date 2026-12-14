<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeQueriesTest extends TestCase
{
    use RefreshDatabase;

    private function categoryWithSongs(int $songs, int $offsetMinutes = 0): Category
    {
        $category = Category::factory()->create();

        for ($i = 1; $i <= $songs; $i++) {
            $song = Song::factory()->create(['published_at' => now()->subMinutes($offsetMinutes + $i)]);
            $song->artists()->attach(Artist::factory()->create()->id, ['position' => 1]);
            $category->songs()->attach($song->id);
        }

        return $category;
    }

    private function homeQueryCount(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('home'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_home_query_count_does_not_grow_with_the_number_of_categories(): void
    {
        $this->categoryWithSongs(3);
        $this->categoryWithSongs(3);
        $few = $this->homeQueryCount();

        foreach (range(1, 3) as $i) {
            $this->categoryWithSongs(3);
        }

        $this->assertSame($few, $this->homeQueryCount());
    }

    public function test_latest_songs_are_the_newest_published_ones_limited_per_category(): void
    {
        $category = $this->categoryWithSongs(8);
        $expected = $category->songs()->published()->latestPublished()->limit(6)->pluck('songs.id')->all();

        $categories = Category::query()->whereKey($category->id)->get();
        Category::loadLatestSongs($categories, 6);

        $latest = $categories->first()->latestSongs;

        $this->assertSame($expected, $latest->pluck('id')->all());
        $this->assertCount(6, $latest);
        $this->assertTrue($latest->first()->relationLoaded('artists'));
    }

    public function test_unpublished_and_future_songs_are_left_out(): void
    {
        $category = Category::factory()->create();
        $live = Song::factory()->create(['published_at' => now()->subDay()]);
        $draft = Song::factory()->draft()->create();
        $future = Song::factory()->create(['published_at' => now()->addDay()]);
        $category->songs()->attach([$live->id, $draft->id, $future->id]);

        $categories = Category::query()->whereKey($category->id)->get();
        Category::loadLatestSongs($categories, 6);

        $this->assertSame([$live->id], $categories->first()->latestSongs->pluck('id')->all());
    }

    public function test_each_category_gets_its_own_songs_and_shared_songs_appear_in_both(): void
    {
        $a = Category::factory()->create();
        $b = Category::factory()->create();
        $empty = Category::factory()->create();
        $onlyA = Song::factory()->create(['published_at' => now()->subHour()]);
        $shared = Song::factory()->create(['published_at' => now()->subMinutes(5)]);
        $a->songs()->attach([$onlyA->id, $shared->id]);
        $b->songs()->attach([$shared->id]);

        $categories = Category::query()->whereIn('id', [$a->id, $b->id, $empty->id])->orderBy('id')->get();
        Category::loadLatestSongs($categories, 6);

        $this->assertSame([$shared->id, $onlyA->id], $categories[0]->latestSongs->pluck('id')->all());
        $this->assertSame([$shared->id], $categories[1]->latestSongs->pluck('id')->all());
        $this->assertCount(0, $categories[2]->latestSongs);
    }

    public function test_an_empty_list_of_categories_runs_no_queries(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Category::loadLatestSongs(Category::query()->whereKey(0)->get(), 6);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(1, $queries); // فقط خواندن خود دسته‌ها
    }
}
