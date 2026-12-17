<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CatalogAdminController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerNoteController;
use App\Http\Controllers\Admin\FestivityController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewAdminController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerCouponController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:global')->group(function () {
    Route::get('/', [StorefrontController::class, 'home'])->name('home');
    Route::get('/catalogo', [StorefrontController::class, 'index'])->name('products.index');
    Route::get('/catalogo/{product:slug}', [StorefrontController::class, 'show'])->name('products.show');
    Route::get('/talles', [SiteController::class, 'talles'])->name('talles');
    Route::get('/ayuda', [SiteController::class, 'ayuda'])->name('ayuda');
    Route::get('/favoritos', [SiteController::class, 'favorites'])->name('favorites');
    Route::get('/agotados', [StorefrontController::class, 'soldOut'])->name('sold-out');
    Route::get('/ofertas', [StorefrontController::class, 'offers'])->name('offers');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::middleware('throttle:api')->group(function () {
    Route::get('/api/favoritos', [SiteController::class, 'favoritesData']);
    Route::get('/api/recientes', [SiteController::class, 'recentData']);
    Route::post('/api/favoritos/{product}', [SiteController::class, 'toggleFavorite'])
        ->name('favorites.toggle')->middleware(['auth']);
});

Route::post('/catalogo/{product}/resenas', [ReviewController::class, 'store'])
    ->name('reviews.store')->middleware(['auth', 'approved', 'throttle:10,1']);

Route::prefix('carrito')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/', [CartController::class, 'store'])->name('store');
    Route::post('/cupon', [CartController::class, 'applyCoupon'])->name('coupon')->middleware(['auth', 'approved', 'throttle:10,1']);
    Route::delete('/cupon', [CartController::class, 'removeCoupon'])->name('coupon.remove');
    Route::patch('/items/{cartItem}', [CartController::class, 'update'])->name('update');
    Route::delete('/items/{cartItem}', [CartController::class, 'destroy'])->name('destroy');
});

Route::prefix('apartados')->name('orders.')->middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [OrderController::class, 'mine'])->name('mine');
    Route::post('/', [OrderController::class, 'createApartado'])->name('create');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
    Route::delete('/{order}', [OrderController::class, 'cancel'])->name('cancel');
});

Route::prefix('mis-cupones')->name('my-coupons.')->middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [CustomerCouponController::class, 'index'])->name('index');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/productos', [AdminController::class, 'products'])->name('products');
    Route::get('/productos/nuevo', [ProductController::class, 'create'])->name('products.create');
    Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
    Route::post('/productos/imagen', [ProductController::class, 'uploadImage'])->name('images.upload');
    Route::get('/productos/{product}/editar', [ProductController::class, 'edit'])->name('products.edit');
    Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::post('/productos/{product}/recargar', [ProductController::class, 'restock'])->name('products.restock');

    Route::get('/apartados', [AdminController::class, 'orders'])->name('orders');
    Route::patch('/apartados/{order}/estado', [AdminController::class, 'updateOrderStatus'])->name('orders.status');
    Route::patch('/apartados/{order}/renovar', [AdminController::class, 'renewOrder'])->name('orders.renew');
    Route::post('/apartados/expirar', [AdminController::class, 'expireOrders'])->name('orders.expire');

    Route::get('/cupones', [CouponController::class, 'index'])->name('coupons');
    Route::post('/cupones', [CouponController::class, 'store'])->name('coupons.store');
    Route::patch('/cupones/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
    Route::patch('/cupones/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('/cupones/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

    Route::get('/reporte', [AdminController::class, 'report'])->name('report');
    Route::get('/reporte/descarga.csv', [AdminController::class, 'reportExport'])->name('report.export');

    Route::get('/notas', [CustomerNoteController::class, 'index'])->name('customer-notes');
    Route::post('/notas', [CustomerNoteController::class, 'store'])->name('customer-notes.store');
    Route::patch('/notas/{note}', [CustomerNoteController::class, 'update'])->name('customer-notes.update');
    Route::delete('/notas/{note}', [CustomerNoteController::class, 'destroy'])->name('customer-notes.destroy');

    Route::post('/marcas', [CatalogAdminController::class, 'storeBrand'])->name('catalog.brands.store');
    Route::post('/marcas/logo', [CatalogAdminController::class, 'uploadBrandLogo'])->name('catalog.brands.logo-upload');
    Route::patch('/marcas/{brand}', [CatalogAdminController::class, 'updateBrand'])->name('catalog.brands.update');
    Route::delete('/marcas/{brand}', [CatalogAdminController::class, 'destroyBrand'])->name('catalog.brands.destroy');
    Route::post('/colores', [CatalogAdminController::class, 'storeColor'])->name('catalog.colors.store');
    Route::patch('/colores/{color}', [CatalogAdminController::class, 'updateColor'])->name('catalog.colors.update');
    Route::delete('/colores/{color}', [CatalogAdminController::class, 'destroyColor'])->name('catalog.colors.destroy');
    Route::post('/categorias', [CatalogAdminController::class, 'storeCategory'])->name('catalog.categories.store');
    Route::post('/categorias/icono', [CatalogAdminController::class, 'uploadCategoryIcon'])->name('catalog.categories.icon-upload');
    Route::patch('/categorias/{category}', [CatalogAdminController::class, 'updateCategory'])->name('catalog.categories.update');
    Route::delete('/categorias/{category}', [CatalogAdminController::class, 'destroyCategory'])->name('catalog.categories.destroy');

    Route::get('/usuarios', [UserAdminController::class, 'index'])->name('users');
    Route::patch('/usuarios/{user}', [UserAdminController::class, 'update'])->name('users.update');
    Route::delete('/usuarios/{user}', [UserAdminController::class, 'destroy'])->name('users.destroy');

    Route::get('/configuracion', [SettingController::class, 'index'])->name('settings');
    Route::patch('/configuracion', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/festividad', [FestivityController::class, 'index'])->name('festivity');
    Route::patch('/festividad', [FestivityController::class, 'update'])->name('festivity.update');
    Route::patch('/festividad/anio', [FestivityController::class, 'updateYear'])->name('festivity.year');
    Route::patch('/festividad/fechas', [FestivityController::class, 'updateSchedule'])->name('festivity.schedule');
    Route::post('/festividad/fechas-extra', [FestivityController::class, 'storeExtraDate'])->name('festivity.schedule.extra.store');
    Route::delete('/festividad/fechas-extra/{id}', [FestivityController::class, 'destroyExtraDate'])->name('festivity.schedule.extra.destroy');
    Route::post('/festividad/personalizadas', [FestivityController::class, 'storeCustomTheme'])->name('festivity.custom.store');
    Route::patch('/festividad/{theme}/nombre', [FestivityController::class, 'updateThemeName'])->name('festivity.name.update');
    Route::delete('/festividad/{theme}', [FestivityController::class, 'destroy'])->name('festivity.destroy');
    Route::post('/festividad/{theme}/imagenes/{slot}', [FestivityController::class, 'uploadImage'])->name('festivity.images.store');
    Route::get('/festividad/{theme}/imagenes/{slot}/descargar', [FestivityController::class, 'downloadImage'])->name('festivity.images.download');
    Route::delete('/festividad/{theme}/imagenes/{slot}', [FestivityController::class, 'deleteImage'])->name('festivity.images.destroy');

    Route::get('/resenas', [ReviewAdminController::class, 'index'])->name('reviews');
    Route::patch('/resenas/{review}', [ReviewAdminController::class, 'toggle'])->name('reviews.toggle');
    Route::delete('/resenas/{review}', [ReviewAdminController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/export/productos.csv', [AdminController::class, 'productsExport'])->name('export.products');
    Route::get('/export/apartados.csv', [AdminController::class, 'ordersExport'])->name('export.orders');
});

Route::get('/dashboard', function () {
    return redirect()->route('home');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
