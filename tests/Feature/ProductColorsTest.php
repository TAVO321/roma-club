<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductColorsTest extends TestCase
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

    private function makeProduct(array $overrides = []): Product
    {
        return Product::create($overrides + [
            'name' => 'Artículo Color',
            'slug' => 'producto-'.uniqid(),
            'price' => 50,
            'sizes' => ['40' => 5],
            'active' => true,
        ]);
    }

    #[Test]
    public function store_guarda_varios_colores_y_usa_el_primero_como_principal(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), [
            'name' => 'Bota multicolor',
            'price' => 120,
            'sizes' => ['40' => 3],
            'colors' => ['Rojo', 'Azul', 'Rojo'],
        ])->assertRedirect();

        $product = Product::where('name', 'Bota multicolor')->first();

        $this->assertSame(['Rojo', 'Azul'], $product->colors);
        $this->assertSame(Color::where('name', 'Rojo')->value('id'), $product->color_id);
        $this->assertSame(2, $product->colorsRel()->count());
    }

    #[Test]
    public function update_reemplaza_los_colores_asignados(): void
    {
        $this->actingAs($this->admin());

        $product = $this->makeProduct();
        $product->colorsRel()->sync([
            Color::create(['name' => 'Rojo'])->id,
            Color::create(['name' => 'Azul'])->id,
        ]);

        $this->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => 50,
            'sizes' => ['40' => 5],
            'colors' => ['Verde'],
        ])->assertRedirect();

        $product->refresh();

        $this->assertSame(['Verde'], $product->colors);
        $this->assertSame(Color::where('name', 'Verde')->value('id'), $product->color_id);
        $this->assertSame(1, $product->colorsRel()->count());
    }

    #[Test]
    public function el_filtro_del_catalogo_incluye_los_colores_secundarios(): void
    {
        $product = $this->makeProduct(['name' => 'Zapatilla filtro']);
        $product->colorsRel()->sync(Color::create(['name' => 'Rojo'])->id);
        $product->colorsRel()->attach(Color::create(['name' => 'Azul'])->id);
        $product->update(['color_id' => Color::where('name', 'Rojo')->value('id')]);

        $this->get(route('products.index', ['color' => 'Azul']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Index')
                ->where('products.data.0.name', 'Zapatilla filtro'));

        $this->get(route('products.index', ['color' => 'Verde']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Index')
                ->where('products.data', []));
    }

    #[Test]
    public function la_ficha_del_producto_expone_todos_los_colores(): void
    {
        $product = $this->makeProduct(['name' => 'Campera colores']);
        $product->colorsRel()->sync([
            Color::create(['name' => 'Rojo'])->id,
            Color::create(['name' => 'Azul'])->id,
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Show')
                ->where('product.colors', ['Rojo', 'Azul']));
    }

    #[Test]
    public function expone_los_swatches_con_hex_y_orden_principal_primero(): void
    {
        $product = $this->makeProduct(['name' => 'Zapatilla swatches']);
        $rojo = Color::create(['name' => 'Rojo', 'hex' => '#DC2626']);
        $azul = Color::create(['name' => 'Azul']);
        $product->colorsRel()->sync([$rojo->id, $azul->id]);
        $product->update(['color_id' => $azul->id]);

        $this->assertSame([
            ['name' => 'Azul', 'hex' => null],
            ['name' => 'Rojo', 'hex' => '#DC2626'],
        ], $product->color_swatches);
    }
}
