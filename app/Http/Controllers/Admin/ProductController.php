<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private function options(): array
    {
        return [
            'brands' => Brand::orderBy('name')->pluck('name')->all(),
            'categories' => Category::orderBy('name')->pluck('name')->all(),
        ];
    }

    public function create(): Response
    {
        return Inertia::render('Admin/ProductForm', [
            'product' => null,
            ...$this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->normalized($request);
        $images = $request->has('images') ? ($data['images'] ?? []) : null;
        unset($data['images']);

        $product = Product::create($data + [
            'slug' => $this->uniqueSlug($request->input('name')),
        ]);

        if ($images !== null) {
            $this->syncImages($product, $images);
        }

        return redirect()->route('admin.products')->with('success', "{$product->name} creado.");
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Admin/ProductForm', [
            'product' => $product->load('images'),
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->normalized($request);
        $images = $request->has('images') ? ($data['images'] ?? []) : null;
        unset($data['images']);

        $product->update($data);

        if ($images !== null) {
            $this->syncImages($product, $images);
        }

        return redirect()->route('admin.products')->with('success', "{$product->name} actualizado.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products')->with('success', 'Producto eliminado.');
    }

    /**
     * Sube una imagen al almacenamiento local y devuelve su URL pública.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        $file = $request->file('image');
        $name = 'producto-'.Str::random(20).'.'.$file->guessExtension();
        $path = $file->storeAs('productos', $name, 'public');

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', 'string', 'in:hombre,mujer,unisex'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'url'],
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', 'url'],
            'gallery' => ['nullable', 'array'],
            'sizes' => ['nullable', 'array'],
            'active' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * Valida y resuelve marca/categoría por nombre, creándolas si no existen.
     */
    private function normalized(Request $request): array
    {
        $data = $this->validated($request);

        $data['brand_id'] = isset($data['brand']) && $data['brand'] !== null
            ? Brand::firstOrCreate(['name' => trim($data['brand'])])->id
            : null;

        $data['category_id'] = isset($data['category']) && $data['category'] !== null
            ? Category::firstOrCreate(['name' => trim($data['category'])])->id
            : null;

        unset($data['brand'], $data['category']);

        return $data;
    }

    /**
     * Consolida la galería del producto en la tabla product_images.
     * La primera imagen se mantiene sincronizada en la columna image.
     */
    private function syncImages(Product $product, array $urls): void
    {
        $urls = array_values(array_unique(array_filter(array_map(trim(...), $urls))));

        $old = $product->images()->pluck('url')->all();
        $product->images()->delete();

        foreach ($urls as $position => $url) {
            $product->images()->create(['url' => $url, 'position' => $position]);
        }

        $product->update(['image' => $urls[0] ?? null]);

        foreach ($this->removedLocalPaths($old, $urls) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Devuelve las rutas de archivos locales (storage/productos) que dejaron de usarse.
     */
    private function removedLocalPaths(array $old, array $urls): array
    {
        $localPrefix = Storage::disk('public')->url('productos');

        $pathOf = fn (string $url) => str_starts_with($url, $localPrefix)
            ? 'productos/'.substr($url, strlen($localPrefix) + 1)
            : null;

        $oldPaths = collect($old)->map($pathOf)->filter()->values()->all();
        $newUrls = collect($urls)->filter(fn ($url) => str_starts_with($url, $localPrefix))->all();

        return array_values(array_diff($oldPaths, collect($newUrls)->map($pathOf)->filter()->all()));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'producto';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
