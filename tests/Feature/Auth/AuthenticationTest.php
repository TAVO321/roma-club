<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_session_lifetime_is_one_hour(): void
    {
        $this->assertSame(60, (int) config('session.lifetime'));
    }

    public function test_remember_me_duration_is_thirty_days(): void
    {
        $this->assertSame(43200, (int) config('auth.guards.web.remember'));
    }

    public function test_remember_checkbox_stores_the_recaller_cookie_and_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_email_is_remembered_when_remember_checkbox_is_used(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $response->assertCookie('remember_email', $user->email);
    }

    public function test_email_cookie_is_forgotten_when_remember_checkbox_is_not_used(): void
    {
        $user = User::factory()->create();

        $this->withCookie('remember_email', $user->email)
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertCookieExpired('remember_email');
    }

    public function test_login_screen_prefills_the_remembered_email(): void
    {
        $user = User::factory()->create();

        $this->withCookie('remember_email', $user->email)
            ->get('/login')
            ->assertInertia(fn ($page) => $page
                ->where('rememberedEmail', $user->email)
                ->where('rememberMe', true));
    }

    public function test_login_screen_leaves_remember_unchecked_without_a_remembered_email(): void
    {
        $this->get('/login')
            ->assertInertia(fn ($page) => $page
                ->where('rememberedEmail', null)
                ->where('rememberMe', false));
    }
}
