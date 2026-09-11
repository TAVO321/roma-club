<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CatalogAdminTest extends TestCase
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
    public function agrega_una_marcas(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.brands.store'), ['name' => 'Stanley'])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['name' => 'Stanley']);
    }

    #[Test]
    public function no_agrega_una_marca_repetida(): void
    {
        $this->actingAs($this->admin());

        Brand::create(['name' => '3M']);

        $this->post(route('admin.catalog.brands.store'), ['name' => '3M'])
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Brand::where('name', '3M')->count());
    }

    #[Test]
    public function no_elimina_una_marca_con_productos(): void
    {
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => '3M']);
        Product::create(['name' => 'Cinta', 'slug' => 'cinta-'.uniqid(), 'brand_id' => $brand->id, 'price' => 10, 'sizes' => ['1 un' => 5]]);

        $this->delete(route('admin.catalog.brands.destroy', $brand))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('brands', ['name' => '3M']);
    }

    #[Test]
    public function agrega_y_elimina_una_categoria_sin_uso(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.categories.store'), ['name' => 'Seguridad'])
            ->assertRedirect();

        $category = Category::where('name', 'Seguridad')->first();
        $this->assertNotNull($category);

        $this->delete(route('admin.catalog.categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['name' => 'Seguridad']);
    }
}
