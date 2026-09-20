<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCountry();
    }

    public function test_unapproved_user_is_redirected_to_verification_after_login(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'phone' => '+59170000100',
            'is_approved' => false,
            'approval_code' => '123456',
        ]);

        $response = $this->post('/login', [
            'mode' => 'phone',
            'country_code' => '+591',
            'phone_number' => '70000100',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.code', absolute: false));
    }

    public function test_user_can_verify_with_correct_code(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'is_approved' => false,
            'approval_code' => '123456',
        ]);

        $response = $this->actingAs($user)->post('/verificar-codigo', [
            'code' => '123456',
        ]);

        $response->assertRedirect(route('home', absolute: false));
        $this->assertTrue($user->fresh()->is_approved);
    }

    public function test_user_cannot_verify_with_incorrect_code(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'is_approved' => false,
            'approval_code' => '123456',
        ]);

        $response = $this->actingAs($user)->post('/verificar-codigo', [
            'code' => '000000',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->is_approved);
    }

    public function test_approved_user_is_redirected_away_from_verification_screen(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'is_approved' => true,
        ]);

        $this->actingAs($user)->get('/verificar-codigo')
            ->assertRedirect(route('home', absolute: false));
    }

    public function test_unapproved_user_cannot_access_protected_routes(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'is_approved' => false,
        ]);

        $this->actingAs($user)->get('/apartados')
            ->assertRedirect(route('verification.code', absolute: false));
    }

    public function test_admin_can_login_with_email_and_skips_verification(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_approved' => false,
        ]);

        $response = $this->post('/login', [
            'mode' => 'email',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }
}
