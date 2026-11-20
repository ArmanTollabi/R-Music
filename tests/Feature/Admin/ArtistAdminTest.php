<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    public function test_author_can_create_an_artist_with_jalali_dates(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', [
            'name' => 'خواننده نمونه',
            'birth_date_year' => '1350',
            'birth_date_month' => '5',
            'birth_date_day' => '12',
            'death_date_year' => '1395',
            'death_date_month' => '1',
            'death_date_day' => '1',
        ])->assertRedirect(route('admin.artists.index'));

        $artist = Artist::query()->where('name', 'خواننده نمونه')->firstOrFail();

        $this->assertSame('1971-08-03', $artist->birth_date->format('Y-m-d'));
        $this->assertSame('2016-03-20', $artist->death_date->format('Y-m-d'));
        $this->assertSame('خواننده-نمونه', $artist->slug);
    }

    public function test_dates_are_optional(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', ['name' => 'بدون تاریخ'])->assertSessionHasNoErrors();

        $artist = Artist::query()->where('name', 'بدون تاریخ')->firstOrFail();
        $this->assertNull($artist->birth_date);
        $this->assertNull($artist->death_date);
    }

    public function test_nonexistent_jalali_date_is_rejected(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', [
            'name' => 'تاریخ اشتباه',
            'birth_date_year' => '1402',
            'birth_date_month' => '12',
            'birth_date_day' => '30',
        ])->assertSessionHasErrors('birth_date');
    }

    public function test_partial_date_is_rejected(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', [
            'name' => 'تاریخ ناقص',
            'birth_date_year' => '1350',
        ])->assertSessionHasErrors('birth_date');
    }

    public function test_death_must_not_be_before_birth(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', [
            'name' => 'ترتیب غلط',
            'birth_date_year' => '1380',
            'birth_date_month' => '1',
            'birth_date_day' => '1',
            'death_date_year' => '1370',
            'death_date_month' => '1',
            'death_date_day' => '1',
        ])->assertSessionHasErrors('death_date');
    }

    public function test_birth_date_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/artists', [
            'name' => 'آینده',
            'birth_date_year' => '2000',
            'birth_date_month' => '1',
            'birth_date_day' => '1',
        ])->assertSessionHasErrors('birth_date');
    }

    public function test_edit_form_shows_the_saved_jalali_date(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        $artist = Artist::factory()->create(['birth_date' => '2001-03-21']);

        $this->get(route('admin.artists.edit', $artist))
            ->assertOk()
            ->assertSee('<option value="1380" selected>', false)
            ->assertSee('<option value="1" selected>', false);
    }

    public function test_regular_user_cannot_create_and_author_cannot_delete(): void
    {
        $this->actingAs($this->userWith(Role::User));
        $this->post('/admin/artists', ['name' => 'x'])->assertForbidden();

        $this->actingAs($this->userWith(Role::Author));
        $artist = Artist::factory()->create();
        $this->delete(route('admin.artists.destroy', $artist))->assertForbidden();
        $this->assertModelExists($artist);
    }

    public function test_creator_can_delete_an_artist(): void
    {
        $this->actingAs($this->userWith(Role::Creator));
        $artist = Artist::factory()->create();

        $this->delete(route('admin.artists.destroy', $artist))->assertRedirect(route('admin.artists.index'));
        $this->assertModelMissing($artist);
    }
}
