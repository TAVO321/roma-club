<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResetStoreTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function store_reset_vacia_todo_y_deja_solo_admin(): void
    {
        User::factory()->count(3)->create();
        $product = Product::create([
            'name' => 'Test', 'slug' => 'test-'.uniqid(), 'brand' => 'X', 'category' => 'Y',
            'description' => '', 'price' => 100.0, 'image' => '/test.jpg', 'sizes' => [], 'active' => true,
        ]);

        $admin = User::create(['name' => 'Admin viejo', 'email' => 'admin@roma.club', 'password' => bcrypt('x'), 'role' => 'admin']);
        $order = Order::create([
            'code' => 'RC-'.uniqid(), 'user_id' => $admin->id, 'status' => Order::STATUS_ENTREGADO,
            'total' => 100.0, 'expires_at' => null,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'X', 'qty' => 1, 'price' => 100.0, 'size' => null]);
        Review::create(['product_id' => $product->id, 'user_id' => $admin->id, 'rating' => 5, 'approved' => true]);
        Coupon::create(['code' => 'PROMO', 'type' => 'percent', 'value' => 10, 'active' => true]);

        $exit = Artisan::call('store:reset', ['--password' => 'Roma!Qz72', '--force' => true]);
        $this->assertSame(0, $exit);

        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('users', ['email' => 'admin@roma.club', 'role' => 'admin']);
        $this->assertTrue(Hash::check('Roma!Qz72', User::where('email', 'admin@roma.club')->first()->password));

        $this->assertSame(0, Product::count());
        $this->assertSame(0, Order::count());
        $this->assertSame(0, Review::count());
        $this->assertSame(0, Coupon::count());
    }

    #[Test]
    public function no_corre_sin_force_fuera_de_production(): void
    {
        $exit = Artisan::call('store:reset', ['--password' => 'Roma!Qz72']);
        $this->assertSame(1, $exit);
    }
}
