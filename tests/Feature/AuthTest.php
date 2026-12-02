<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ], $overrides);
    }

    public function test_login_and_register_pages_render_for_guests(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_auth_pages_have_no_site_chrome_but_link_back_home(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('site-header', false)
                ->assertDontSee('site-footer', false)
                ->assertSee('back-link', false)
                ->assertSee(route('home'), false);
        }
    }

    public function test_password_fields_have_a_visibility_toggle(): void
    {
        $this->get('/login')->assertSee('data-password-toggle', false);

        $html = $this->get('/register')->getContent();

        $this->assertSame(2, substr_count($html, 'data-password-toggle'));
    }

    public function test_logout_form_asks_for_confirmation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')
            ->assertOk()
            ->assertSee('id="confirm-modal"', false)
            ->assertSee('data-confirm', false);
    }

    public function test_authenticated_user_is_redirected_away_from_auth_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect();
        $this->get('/register')->assertRedirect();
    }

    public function test_registration_creates_a_regular_user_and_logs_in(): void
    {
        $this->post('/register', $this->registrationData())->assertRedirect(route('home'));

        $user = User::query()->where('email', 'test@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(Role::User, $user->role);
    }

    public function test_registration_cannot_set_a_role(): void
    {
        $this->post('/register', $this->registrationData(['role' => 'creator']));

        $user = User::query()->where('email', 'test@example.test')->firstOrFail();

        $this->assertSame(Role::User, $user->role);
    }

    public function test_registration_validates_input(): void
    {
        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', $this->registrationData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->post('/register', $this->registrationData(['password_confirmation' => 'Different1234']))
            ->assertSessionHasErrors('password');
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'test@example.test']);

        $this->post('/register', $this->registrationData())->assertSessionHasErrors('email');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'Secret1234']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret1234'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'Secret1234']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        $user = User::factory()->create(['password' => 'Secret1234']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        // حتی با رمز درست، بعد از ۵ تلاش ناموفق باید قفل باشد.
        $this->post('/login', ['email' => $user->email, 'password' => 'Secret1234'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }
}
