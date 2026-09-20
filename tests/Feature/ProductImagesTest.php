<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductImagesTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Artículo Galería',
            'price' => 120,
            'sizes' => ['40' => 5],
            'images' => [
                'https://picsum.photos/seed/a/600/400',
                'https://picsum.photos/seed/b/600/400',
            ],
        ];
    }

    #[Test]
    public function store_consolida_las_imagenes_en_la_tabla(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), $this->payload())
            ->assertRedirect();

        $product = Product::where('name', 'Artículo Galería')->first();

        $this->assertSame('https://picsum.photos/seed/a/600/400', $product->image);
        $this->assertCount(2, $product->images);
        $this->assertSame([0, 1], $product->images->pluck('position')->all());
        $this->assertSame('https://picsum.photos/seed/a/600/400', $product->images->first()->url);
    }

    #[Test]
    public function update_resincroniza_imagenes_y_la_portada(): void
    {
        $this->actingAs($this->admin());

        $product = Product::create([
            'name' => 'Artículo',
            'slug' => 'zapatilla-'.uniqid(),
            'price' => 100,
            'sizes' => ['40' => 5],
        ]);

        $this->patch(route('admin.products.update', $product), $this->payload())
            ->assertRedirect();

        $product->refresh();

        $this->assertSame('https://picsum.photos/seed/a/600/400', $product->image);
        $this->assertCount(2, $product->images);

        $this->patch(route('admin.products.update', $product), $this->payload([
            'images' => ['https://picsum.photos/seed/c/600/400'],
        ]))->assertRedirect();

        $product->refresh();

        $this->assertSame('https://picsum.photos/seed/c/600/400', $product->image);
        $this->assertCount(1, $product->images);
        $this->assertCount(0, ProductImage::where('product_id', $product->id)
            ->where('url', 'https://picsum.photos/seed/a/600/400')->get());
    }

    #[Test]
    public function store_guarda_varias_categorias_y_la_primera_como_principal(): void
    {
        $this->actingAs($this->admin());

        $catA = Category::create(['name' => 'Plomería']);
        $catB = Category::create(['name' => 'Herramientas']);

        $this->post(route('admin.products.store'), $this->payload([
            'category_ids' => [$catB->id, $catA->id],
        ]))->assertRedirect();

        $product = Product::where('name', 'Artículo Galería')->first();

        $this->assertSame($catB->id, $product->category_id);
        $this->assertEqualsCanonicalizing([$catA->id, $catB->id], $product->categories()->pluck('categories.id')->all());
    }

    #[Test]
    public function rechaza_urls_de_imagen_que_no_sean_http_ni_storage(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), $this->payload([
            'images' => [
                'blob:http://localhost:8000/producto/blob.jpg',
                'data:image/png;base64,iVBORw0KGgo',
            ],
        ]))->assertSessionHasErrors(['images.0', 'images.1']);

        $this->assertDatabaseCount('products', 0);
    }

    #[Test]
    public function acepta_urls_https_y_rutas_storage_relativas(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.products.store'), $this->payload([
            'images' => [
                'https://picsum.photos/seed/z/600/400',
                '/storage/productos/mi-imagen.jpg',
            ],
        ]))->assertRedirect();

        $product = Product::where('name', 'Artículo Galería')->first();

        $this->assertSame('https://picsum.photos/seed/z/600/400', $product->image);
        $this->assertCount(2, $product->images);
    }

    #[Test]
    public function update_sincroniza_categorias_y_precio_anterior(): void
    {
        $this->actingAs($this->admin());

        $catA = Category::create(['name' => 'Plomería']);
        $product = Product::create([
            'name' => 'Artículo',
            'slug' => 'con-categorias-'.uniqid(),
            'price' => 100,
            'sizes' => ['40' => 5],
        ]);

        $this->patch(route('admin.products.update', $product), $this->payload([
            'category_ids' => [$catA->id],
            'compare_at_price' => 120,
        ]))->assertRedirect();

        $product->refresh();

        $this->assertSame($catA->id, $product->category_id);
        $this->assertSame([$catA->id], $product->categories()->pluck('categories.id')->all());
        $this->assertSame('120.00', $product->compare_at_price);
    }

    #[Test]
    public function registrarse_crea_usuario_cliente_sin_cupon(): void
    {
        $this->seedCountry();
        $before = Coupon::count();

        $this->post('/register', [
            'name' => 'Nuevo Cliente',
            'country_code' => '+591',
            'phone_number' => '70000003',
            'email' => 'nuevo@roma.club',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('verification.code'));

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@roma.club',
            'role' => 'cliente',
            'phone' => '+59170000003',
        ]);

        $this->assertSame($before, Coupon::count(), 'El registro no debe crear ningún cupón.');

        $this->assertAuthenticated();
    }

    #[Test]
    public function home_no_envia_recientes_en_el_prop(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('featured')
                ->has('latest')
                ->has('stats')
                ->missing('recent'));
    }
}
