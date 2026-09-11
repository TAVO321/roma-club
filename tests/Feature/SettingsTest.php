<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    #[Test]
    public function la_pagina_de_configuracion_responde(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.settings'))->assertOk();
    }

    #[Test]
    public function el_admin_puede_guardar_el_numero_y_nombre(): void
    {
        $this->actingAs($this->admin());

        $response = $this->patch(route('admin.settings.update'), [
            'whatsapp_number' => '+59163951262',
            'store_name' => 'Roma Club',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('+59163951262', Setting::get('whatsapp_number'));
        $this->assertSame('Roma Club', Setting::get('store_name'));
    }

    #[Test]
    public function valida_el_formato_del_numero(): void
    {
        $this->actingAs($this->admin());

        $response = $this->patch(route('admin.settings.update'), [
            'whatsapp_number' => 'no-soy-un-numero',
            'store_name' => 'X',
        ]);

        $response->assertSessionHasErrors('whatsapp_number');
        $this->assertNull(Setting::where('key', 'whatsapp_number')->first());
    }

    #[Test]
    public function el_numero_de_la_db_gana_al_config(): void
    {
        Setting::set('whatsapp_number', '+59170000000');

        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page
            ->where('whatsapp.number', '+59170000000'));
    }
}
