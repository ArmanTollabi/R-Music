<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginModalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_get_the_login_modal_on_public_pages(): void
    {
        $this->get(route('radio'))
            ->assertOk()
            ->assertSee('id="login-modal"', false)
            ->assertSee('data-login-action="'.route('login').'"', false)
            ->assertSee(__('auth.modal.like_title'))
            ->assertSee('data-auth-form', false);
    }

    public function test_members_do_not_get_the_login_modal(): void
    {
        $this->actingAs(User::factory()->create())->get(route('radio'))
            ->assertOk()
            ->assertDontSee('id="login-modal"', false);
    }

    public function test_auth_pages_without_the_site_chrome_do_not_get_the_modal(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('id="login-modal"', false);
        $this->get('/register')->assertOk()->assertDontSee('id="login-modal"', false);
    }

    public function test_site_login_and_register_links_open_the_modal(): void
    {
        $html = $this->get(route('home'))->getContent();

        $this->assertStringContainsString('data-auth-open="login"', $html);
        $this->assertStringContainsString('data-auth-open="register"', $html);
        // href می‌ماند تا بدون جاوااسکریپت هم کار کند.
        $this->assertStringContainsString('href="'.route('login').'" class="btn btn-primary btn-compact auth-combined" data-auth-open="login"', $html);
    }

    public function test_members_do_not_get_the_auth_links(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-auth-open', false);
    }

    public function test_the_modal_has_no_inline_style_or_script(): void
    {
        $html = $this->get(route('home'))->getContent();
        preg_match('#<dialog\s+id="login-modal".*?</dialog>#s', $html, $match);

        $this->assertNotEmpty($match);
        $this->assertStringNotContainsString('style=', $match[0]);
        $this->assertStringNotContainsString('<script', $match[0]);
        $this->assertStringNotContainsString('<style', $match[0]);
    }

    public function test_ajax_login_returns_json_without_redirect(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['ok', 'csrf']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_ajax_login_failure_is_a_422_with_the_email_error(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_the_modal_contains_the_register_form(): void
    {
        $this->get(route('radio'))
            ->assertOk()
            ->assertSee('data-register-action="'.route('register').'"', false)
            ->assertSee('data-login-step="register"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_ajax_register_creates_and_logs_in_without_redirect(): void
    {
        $this->postJson(route('register'), [
            'name' => 'نمونه', 'email' => 'new@example.com', 'password' => 'Secret1234', 'password_confirmation' => 'Secret1234',
        ])->assertOk()->assertJson(['ok' => true])->assertJsonStructure(['ok', 'csrf']);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_ajax_register_validation_errors_are_422(): void
    {
        $this->postJson(route('register'), ['name' => '', 'email' => 'bad', 'password' => '1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_the_normal_form_post_still_redirects(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertRedirect(route('home'));
    }
}
