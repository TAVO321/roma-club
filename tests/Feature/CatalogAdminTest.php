<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
    public function no_elimina_una_marca_con_productos_y_el_aviso_llega_a_inertia(): void
    {
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => '3M']);
        Product::create(['name' => 'Cinta', 'slug' => 'cinta-'.uniqid(), 'brand_id' => $brand->id, 'price' => 10, 'sizes' => ['1 un' => 5]]);

        $this->delete(route('admin.catalog.brands.destroy', $brand))
            ->assertRedirect()
            ->assertSessionHas('error', 'No podés eliminar una marca que tiene productos.');

        $this->get(route('admin.products'))
            ->assertInertia(fn ($page) => $page
                ->where('flash.error', 'No podés eliminar una marca que tiene productos.'));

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

    #[Test]
    public function no_elimina_una_categoria_en_uso_por_productos(): void
    {
        $this->actingAs($this->admin());

        $category = Category::create(['name' => 'Botas', 'icon' => 'boot']);
        $product = Product::create([
            'name' => 'Bota de prueba',
            'slug' => 'bota-prueba-'.uniqid(),
            'brand' => 'Roma',
            'category' => 'Botas',
            'price' => 100.0,
            'image' => '/img/test.jpg',
            'active' => true,
        ]);
        $product->update(['category_id' => $category->id]);

        $this->delete(route('admin.catalog.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error', 'No podés eliminar una categoría que está en uso por productos.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    #[Test]
    public function agrega_una_categoria_con_icono(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.categories.store'), ['name' => 'Senderismo', 'icon' => 'mountain'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Senderismo', 'icon' => 'mountain']);
    }

    #[Test]
    public function actualiza_el_icono_de_una_categoria(): void
    {
        $this->actingAs($this->admin());

        $category = Category::create(['name' => 'Trekking', 'icon' => 'mountain']);

        $this->patch(route('admin.catalog.categories.update', $category), ['icon' => 'trail'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Trekking', 'icon' => 'trail']);
    }

    #[Test]
    public function renombra_una_marca(): void
    {
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => '3M']);

        $this->patch(route('admin.catalog.brands.update', $brand), ['name' => '3M Eléctrica'])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => '3M Eléctrica']);
    }

    #[Test]
    public function no_renombra_una_marca_a_un_nombre_repetido(): void
    {
        $this->actingAs($this->admin());

        Brand::create(['name' => 'Stanley']);
        $brand = Brand::create(['name' => 'DeWalt']);

        $this->patch(route('admin.catalog.brands.update', $brand), ['name' => 'Stanley'])
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => 'DeWalt']);
    }

    #[Test]
    public function sube_un_icono_propio_de_categoria(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $icon = UploadedFile::fake()->createWithContent('bota.png', $png);

        $response = $this->post(route('admin.catalog.categories.icon-upload'), ['icon' => $icon]);

        $response->assertOk();
        $path = 'iconos/'.basename($response->json('url'));
        $this->assertSame(Storage::disk('public')->url($path), $response->json('url'));

        Storage::disk('public')->assertExists($path);
    }

    #[Test]
    public function sube_un_logo_propio_de_marca(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $logo = UploadedFile::fake()->createWithContent('adidas.png', $png);

        $response = $this->post(route('admin.catalog.brands.logo-upload'), ['logo' => $logo]);

        $response->assertOk();
        $path = 'logos/'.basename($response->json('url'));
        $this->assertSame(Storage::disk('public')->url($path), $response->json('url'));

        Storage::disk('public')->assertExists($path);
    }

    #[Test]
    public function guarda_el_logo_al_crear_y_editar_una_marca(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.brands.store'), ['name' => 'Adidas', 'logo' => '/storage/logos/adidas.png'])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['name' => 'Adidas', 'logo' => '/storage/logos/adidas.png']);

        $brand = Brand::where('name', 'Adidas')->first();

        $this->patch(route('admin.catalog.brands.update', $brand), ['name' => 'Adidas', 'logo' => '/storage/logos/adidas-nuevo.png'])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'logo' => '/storage/logos/adidas-nuevo.png']);
    }

    #[Test]
    public function eliminar_una_marca_borra_su_logo_del_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('logos/logo-prueba.png', 'logo');
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => 'Adidas', 'logo' => $disk->url('logos/logo-prueba.png')]);
        $brand->delete();

        $disk->assertMissing('logos/logo-prueba.png');
        $this->assertDatabaseCount('brands', 0);
    }

    #[Test]
    public function eliminar_una_marca_sin_logo_no_toca_el_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('logos/intacto.png', 'ok');

        $brand = Brand::create(['name' => 'Nike']);
        $brand->delete();

        $disk->assertExists('logos/intacto.png');
        $this->assertDatabaseCount('brands', 0);
    }

    #[Test]
    public function guarda_el_orden_en_que_se_marcan_las_categorias(): void
    {
        $this->actingAs($this->admin());

        $bota = Category::create(['name' => 'Botas']);
        $trekking = Category::create(['name' => 'Trekking']);
        $altura = Category::create(['name' => 'Altura']);

        $this->post(route('admin.products.store'), [
            'name' => 'Bota de prueba',
            'price' => 100,
            'sizes' => ['40' => 2],
            'category_ids' => [$bota->id, $trekking->id, $altura->id],
        ])->assertRedirect();

        $product = Product::where('name', 'Bota de prueba')->firstOrFail();

        $this->assertSame([$bota->id, $trekking->id, $altura->id], $product->categories()->pluck('categories.id')->all());
        $this->assertSame(0, $product->categories()->first()?->pivot->position);
        $this->assertSame(1, $product->categories()->get()[1]->pivot->position);
        $this->assertSame(2, $product->categories()->get()[2]->pivot->position);
    }

    #[Test]
    public function el_orden_de_categorias_no_es_alfabetico(): void
    {
        $product = Product::create(['name' => 'Bota orden', 'slug' => 'bota-orden', 'price' => 100, 'sizes' => ['40' => 2]]);
        $bota = Category::create(['name' => 'Botas']);
        $trekking = Category::create(['name' => 'Trekking']);
        $altura = Category::create(['name' => 'Altura']);

        $product->categories()->sync([
            $trekking->id => ['position' => 0],
            $altura->id => ['position' => 1],
            $bota->id => ['position' => 2],
        ]);

        $product->refresh();

        $this->assertSame([$trekking->id, $altura->id, $bota->id], $product->categories()->pluck('categories.id')->all());
    }

    #[Test]
    public function agrega_un_color(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.colors.store'), ['name' => 'Turquesa'])
            ->assertRedirect();

        $this->assertDatabaseHas('colors', ['name' => 'Turquesa']);
    }

    #[Test]
    public function agrega_un_color_con_hex(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.colors.store'), ['name' => 'Turquesa', 'hex' => '#20ceb5'])
            ->assertRedirect();

        $this->assertDatabaseHas('colors', ['name' => 'Turquesa', 'hex' => '#20CEB5']);
    }

    #[Test]
    public function rechaza_un_hex_invalido(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.catalog.colors.store'), ['name' => 'Turquesa', 'hex' => 'turquesa'])
            ->assertRedirect()
            ->assertSessionHasErrors('hex');

        $this->assertDatabaseMissing('colors', ['name' => 'Turquesa']);
    }

    #[Test]
    public function actualiza_el_hex_de_un_color(): void
    {
        $this->actingAs($this->admin());

        $color = Color::create(['name' => 'Rojo']);

        $this->patch(route('admin.catalog.colors.update', $color), ['name' => 'Rojo', 'hex' => '#e0342b'])
            ->assertRedirect();

        $this->assertDatabaseHas('colors', ['id' => $color->id, 'hex' => '#E0342B']);
    }

    #[Test]
    public function no_agrega_un_color_repetido(): void
    {
        $this->actingAs($this->admin());

        Color::create(['name' => 'Rojo']);

        $this->post(route('admin.catalog.colors.store'), ['name' => 'Rojo'])
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Color::where('name', 'Rojo')->count());
    }

    #[Test]
    public function renombra_un_color(): void
    {
        $this->actingAs($this->admin());

        $color = Color::create(['name' => 'Rojo']);

        $this->patch(route('admin.catalog.colors.update', $color), ['name' => 'Rojo oscuro'])
            ->assertRedirect();

        $this->assertDatabaseHas('colors', ['id' => $color->id, 'name' => 'Rojo oscuro']);
    }

    #[Test]
    public function no_elimina_un_color_en_uso(): void
    {
        $this->actingAs($this->admin());

        $color = Color::create(['name' => 'Rojo']);
        Product::create(['name' => 'Bota roja', 'slug' => 'bota-roja', 'price' => 10, 'color_id' => $color->id, 'sizes' => ['40' => 3]]);

        $this->delete(route('admin.catalog.colors.destroy', $color))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('colors', ['name' => 'Rojo']);
    }

    #[Test]
    public function eliminar_una_categoria_borra_su_icono_del_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('iconos/icono-prueba.jpg', 'icono');
        $this->actingAs($this->admin());

        $category = Category::create(['name' => 'Senderismo', 'icon' => $disk->url('iconos/icono-prueba.jpg')]);
        $category->delete();

        $disk->assertMissing('iconos/icono-prueba.jpg');
        $this->assertDatabaseCount('categories', 0);
    }

    #[Test]
    public function eliminar_una_categoria_sin_icono_o_con_icono_externo_no_toca_el_storage(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('iconos/intacto.jpg', 'ok');

        $category = Category::create(['name' => 'Deportiva', 'icon' => 'https://picsum.photos/seed/cat/100/100']);
        $category->delete();

        $disk->assertExists('iconos/intacto.jpg');
        $this->assertDatabaseCount('categories', 0);
    }

    #[Test]
    public function reemplazar_el_logo_de_una_marca_borra_el_logo_anterior(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('logos/logo-viejo.png', 'viejo');
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => 'Adidas', 'logo' => $disk->url('logos/logo-viejo.png')]);

        $this->patch(route('admin.catalog.brands.update', $brand), ['name' => 'Adidas', 'logo' => $disk->url('logos/logo-nuevo.png')])
            ->assertRedirect();

        $disk->assertMissing('logos/logo-viejo.png');
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'logo' => $disk->url('logos/logo-nuevo.png')]);
    }

    #[Test]
    public function reemplazar_el_logo_de_una_marca_no_borra_el_logo_si_no_cambia(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('logos/logo-estable.png', 'estable');
        $this->actingAs($this->admin());

        $brand = Brand::create(['name' => 'Adidas', 'logo' => $disk->url('logos/logo-estable.png')]);

        $this->patch(route('admin.catalog.brands.update', $brand), ['name' => 'Adidas Rendimiento'])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => 'Adidas Rendimiento']);
        $disk->assertExists('logos/logo-estable.png');
    }

    #[Test]
    public function reemplazar_el_icono_de_una_categoria_borra_el_icono_anterior(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('iconos/icono-viejo.jpg', 'viejo');
        $this->actingAs($this->admin());

        $category = Category::create(['name' => 'Senderismo', 'icon' => $disk->url('iconos/icono-viejo.jpg')]);

        $this->patch(route('admin.catalog.categories.update', $category), ['name' => 'Senderismo', 'icon' => $disk->url('iconos/icono-nuevo.jpg')])
            ->assertRedirect();

        $disk->assertMissing('iconos/icono-viejo.jpg');
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'icon' => $disk->url('iconos/icono-nuevo.jpg')]);
    }
}
