<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCountry();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'country_code' => '+591',
            'phone_number' => '70000001',
            'email' => 'test@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $this->assertDatabaseHas('users', [
            'phone' => '+59170000001',
            'role' => 'cliente',
            'is_approved' => true,
        ]);
    }

    public function test_registered_user_is_auto_approved_and_can_access_protected_routes(): void
    {
        $this->post('/register', [
            'name' => 'Auto Aprobado',
            'country_code' => '+591',
            'phone_number' => '70000009',
            'email' => 'auto@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->get('/apartados')->assertOk();
    }

    public function test_registration_rejects_non_permitted_email_domains(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'country_code' => '+591',
            'phone_number' => '70000002',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_requires_phone_number(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'country_code' => '+591',
            'email' => 'test@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('phone_number');
        $this->assertGuest();
    }
}
