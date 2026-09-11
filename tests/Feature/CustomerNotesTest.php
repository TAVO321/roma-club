<?php

namespace Tests\Feature;

use App\Models\CustomerNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerNotesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    #[Test]
    public function el_admin_puede_listar_crear_actualizar_y_eliminar_notas(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.customer-notes'))->assertOk();

        $this->post(route('admin.customer-notes.store'), [
            'item' => 'Teflón 1/2',
            'brand' => 'Tigre',
            'quantity' => '3 rollos',
            'contact' => '59163951262',
            'note' => 'Pidió para el martes.',
        ])->assertRedirect();

        $this->assertDatabaseHas('customer_notes', [
            'item' => 'Teflón 1/2',
            'brand' => 'Tigre',
            'status' => CustomerNote::STATUS_PENDIENTE,
        ]);

        $note = CustomerNote::firstOrFail();
        $this->assertSame(CustomerNote::STATUS_PENDIENTE, $note->status);

        $patch = $this->patch(route('admin.customer-notes.update', $note), ['status' => CustomerNote::STATUS_COMPRADO])
            ->assertRedirect();
        $patch->assertSessionHasNoErrors();
        $this->assertSame(CustomerNote::STATUS_COMPRADO, $note->fresh()->status);

        $this->delete(route('admin.customer-notes.destroy', $note))->assertRedirect();
        $this->assertDatabaseMissing('customer_notes', ['id' => $note->id]);
    }

    #[Test]
    public function el_item_es_obligatorio_y_el_estado_invalido_se_rechaza(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.customer-notes.store'), ['item' => ''])
            ->assertSessionHasErrors('item');

        $note = CustomerNote::factory()->create();
        $this->patch(route('admin.customer-notes.update', $note), ['status' => 'inventado'])
            ->assertSessionHasErrors('status');
    }

    #[Test]
    public function un_cliente_no_puede_administrar_notas(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.customer-notes.store'), ['item' => 'Caño 1/2'])
            ->assertForbidden();
        $this->get(route('admin.customer-notes'))->assertForbidden();
    }
}
