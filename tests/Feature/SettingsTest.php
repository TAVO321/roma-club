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
    public function el_admin_puede_guardar_codigo_numero_y_nombre(): void
    {
        $this->actingAs($this->admin());

        $response = $this->patch(route('admin.settings.update'), [
            'whatsapp_code' => '+591',
            'whatsapp_number' => '63951262',
            'store_name' => "ROM'A CLUB",
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('+591', Setting::get('whatsapp_code'));
        $this->assertSame('63951262', Setting::get('whatsapp_number'));
        $this->assertSame("ROM'A CLUB", Setting::get('store_name'));
        $this->assertSame('59163951262', Setting::whatsappNumber());
    }

    #[Test]
    public function whatsapp_number_no_duplica_el_codigo_cuando_el_numero_lo_incluye(): void
    {
        Setting::set('whatsapp_code', '+591');
        Setting::set('whatsapp_number', '59163951262');

        $this->assertSame('59163951262', Setting::whatsappNumber());
    }

    #[Test]
    public function valida_el_formato_del_numero(): void
    {
        $this->actingAs($this->admin());

        $response = $this->patch(route('admin.settings.update'), [
            'whatsapp_code' => '+591',
            'whatsapp_number' => 'no-soy-un-numero',
            'store_name' => 'X',
        ]);

        $response->assertSessionHasErrors('whatsapp_number');
        $this->assertNull(Setting::where('key', 'whatsapp_number')->first());
    }

    #[Test]
    public function migra_el_valor_antiguo_combinado_a_codigo_y_numero(): void
    {
        Setting::set('whatsapp_number', '+59163951262');

        $this->assertSame('59163951262', Setting::whatsappNumber());
        $this->assertSame('+591', Setting::get('whatsapp_code'));
        $this->assertSame('63951262', Setting::get('whatsapp_number'));
    }

    #[Test]
    public function el_numero_de_la_db_gana_al_config(): void
    {
        Setting::set('whatsapp_code', '+591');
        Setting::set('whatsapp_number', '70000000');

        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page
            ->where('whatsapp.number', '59170000000'));
    }

    #[Test]
    public function al_guardar_limpia_el_codigo_repetido_del_numero(): void
    {
        $this->actingAs($this->admin());

        $this->patch(route('admin.settings.update'), [
            'whatsapp_code' => '+591',
            'whatsapp_number' => '59163951262',
            'store_name' => "ROM'A CLUB",
        ])->assertSessionHasNoErrors();

        $this->assertSame('63951262', Setting::get('whatsapp_number'));
        $this->assertSame('59163951262', Setting::whatsappNumber());
    }

    #[Test]
    public function la_pagina_muestra_el_numero_sin_el_codigo_repetido(): void
    {
        Setting::set('whatsapp_code', '+591');
        Setting::set('whatsapp_number', '59163951262');

        $this->actingAs($this->admin());
        $this->get(route('admin.settings'))->assertInertia(fn ($page) => $page
            ->where('whatsapp_code', '+591')
            ->where('whatsapp_number', '63951262'));
    }
}
