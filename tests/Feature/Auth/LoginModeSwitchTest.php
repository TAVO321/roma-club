<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginModeSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCountry();
    }

    public function test_user_can_login_with_phone_even_with_remembered_email_cookie(): void
    {
        $user = User::factory()->create(['phone' => '+59170000555']);

        $response = $this->withCookie('remember_login', 'admin@roma.club')
            ->post('/login', [
                'mode' => 'phone',
                'country_code' => '+591',
                'phone_number' => '70000555',
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_login_screen_defaults_to_phone_without_remembered_cookie(): void
    {
        $this->get('/login')
            ->assertInertia(fn ($page) => $page
                ->where('rememberedLogin', null)
                ->where('rememberMe', false));
    }
}
