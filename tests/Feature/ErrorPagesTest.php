<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Route::get('/_test-abort/{code}', fn (int $code) => abort($code));
    }

    public function test_unknown_url_shows_the_custom_404_page(): void
    {
        $this->get('/there-is-no-such-page')
            ->assertNotFound()
            ->assertSee(__('errors.pages.404.title'))
            ->assertSee('۴۰۴')
            ->assertSee(__('errors.home'))
            ->assertSee('noindex', false);
    }

    public function test_forbidden_admin_page_shows_the_custom_403_page(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::User->value])->save();

        $this->actingAs($user)->get('/admin')
            ->assertForbidden()
            ->assertSee(__('errors.pages.403.title'));
    }

    #[DataProvider('codes')]
    public function test_each_error_code_has_a_persian_page(int $code): void
    {
        $this->get('/_test-abort/'.$code)
            ->assertStatus($code)
            ->assertSee(__('errors.pages.'.$code.'.title'))
            ->assertSee(__('errors.pages.'.$code.'.message'));
    }

    public static function codes(): array
    {
        return [[401], [403], [404], [405], [419], [429], [500], [503]];
    }

    public function test_retry_pages_offer_a_retry_button_and_others_a_back_button(): void
    {
        $this->get('/_test-abort/500')->assertSee(__('errors.retry'))->assertDontSee(__('errors.back'));
        $this->get('/_test-abort/404')->assertSee(__('errors.back'))->assertDontSee(__('errors.retry'));
    }

    public function test_json_requests_still_get_json_errors(): void
    {
        $this->getJson('/there-is-no-such-page')->assertNotFound()->assertJsonStructure(['message']);
    }
}
