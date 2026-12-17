<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Services\ImageOptimizer;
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
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $colors = Color::orderBy('name')->get();

        return [
            'brands' => $brands->pluck('name')->all(),
            'categories' => $categories->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'icon' => $c->icon])->all(),
            'colors' => $colors->map(fn (Color $c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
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
        $categoryIds = $data['category_ids'] ?? [];
        $colorIds = $data['color_ids'] ?? [];
        unset($data['category_ids'], $data['color_ids'], $data['images']);

        $product = Product::create($data + [
            'slug' => $this->uniqueSlug($request->input('name')),
        ]);
        $product->categories()->sync($this->categorySyncPayload($categoryIds));
        $product->colorsRel()->sync($colorIds);

        if ($request->has('images')) {
            $this->syncImages($product, $request->input('images', []));
        }

        return redirect()->route('admin.products')->with('success', "{$product->name} creado.");
    }

    public function edit(Product $product): Response
    {
        $product->setAttribute('category_ids', $product->categories()->pluck('categories.id')->all() ?: array_filter([$product->category_id]));

        $product->load(['images', 'brandRel', 'colorRel', 'colorsRel']);
        $product->setAppends(['brand', 'color', 'colors']);
        $product->makeVisible('purchase_price');
        $product->images->each->setAppends([]);

        return Inertia::render('Admin/ProductForm', [
            'product' => $product,
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->normalized($request);
        $categoryIds = $data['category_ids'] ?? [];
        $colorIds = $data['color_ids'] ?? [];
        unset($data['category_ids'], $data['color_ids'], $data['images']);

        $product->update($data);
        $product->categories()->sync($this->categorySyncPayload($categoryIds));
        $product->colorsRel()->sync($colorIds);

        if ($request->has('images')) {
            $this->syncImages($product, $request->input('images', []));
        }

        return redirect()->route('admin.products')->with('success', "{$product->name} actualizado.");
    }

    /**
     * Construye el payload de sync de categorías conservando el orden en que
     * el admin las marcó en el formulario (la primera seleccionada va primero).
     *
     * @param  array<int>  $categoryIds
     * @return array<int, array{position: int}>
     */
    private function categorySyncPayload(array $categoryIds): array
    {
        return collect($categoryIds)->values()
            ->mapWithKeys(fn (int $id, int $index) => [$id => ['position' => $index]])
            ->all();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products')->with('success', 'Producto eliminado.');
    }

    /**
     * Suma stock a las medidas existentes (o crea medidas nuevas).
     * Solo inventario: no registra ventas ni movimientos de reporte.
     */
    public function restock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'stocks' => ['required', 'array'],
            'stocks.*.size' => ['nullable', 'string', 'max:60'],
            'stocks.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'stocks.required' => 'Debes indicar al menos una medida.',
            'stocks.*.qty.required' => 'La cantidad es obligatoria.',
            'stocks.*.qty.min' => 'La cantidad debe ser al menos 1.',
            'stocks.*.qty.max' => 'La cantidad no puede ser mayor a 9999.',
        ]);

        $sizes = $product->sizes ?? [];
        foreach ($data['stocks'] as $entry) {
            $sizes[$entry['size']] = (int) ($sizes[$entry['size']] ?? 0) + $entry['qty'];
        }

        $product->update(['sizes' => $sizes]);

        return redirect()->route('admin.products')->with('success', "Stock recargado en {$product->name}.");
    }

    /**
     * Sube una imagen al almacenamiento local y devuelve su URL pública.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,webp,heic,heif', 'max:15360'],
        ], [
            'image.required' => 'La imagen es obligatoria.',
            'image.image' => 'El archivo debe ser una imagen.',
            'image.mimes' => 'La imagen debe ser JPG, PNG, WebP, HEIC o HEIF.',
            'image.max' => 'La imagen no debe pesar más de 15 MB.',
        ]);

        $file = $request->file('image');
        $name = 'producto-'.Str::random(20).'.'.$file->guessExtension();
        $path = $file->storeAs('productos', $name, [
            'disk' => 'public',
            'CacheControl' => ImageOptimizer::CACHE_CONTROL,
        ]);

        ImageOptimizer::optimize($path, $file->getRealPath());

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:60'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'gender' => ['nullable', 'string', 'in:hombre,mujer,niños,unisex'],
            'color' => ['nullable', 'string', 'max:60'],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', $this->imageUrlRule()],
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', $this->imageUrlRule()],
            'sizes' => ['nullable', 'array'],
            'active' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'price.required' => 'El precio es obligatorio.',
            'price.numeric' => 'El precio debe ser un número.',
            'price.min' => 'El precio no puede ser negativo.',
            'compare_at_price.numeric' => 'El precio anterior debe ser un número.',
            'compare_at_price.min' => 'El precio anterior no puede ser negativo.',
            'purchase_price.numeric' => 'El precio de compra debe ser un número.',
            'purchase_price.min' => 'El precio de compra no puede ser negativo.',
        ]);
    }

    /**
     * Valida y resuelve marca y categorías por nombre (la primera categoría es la principal).
     */
    private function normalized(Request $request): array
    {
        $data = $this->validated($request);

        $data['brand_id'] = isset($data['brand']) && $data['brand'] !== null
            ? Brand::firstOrCreate(['name' => trim($data['brand'])])->id
            : null;

        $data['category_id'] = ($data['category_ids'] ?? [])[0] ?? null;

        unset($data['brand']);

        $colorNames = array_values(array_unique(array_values(array_filter(array_map(
            static fn ($name) => is_string($name) ? trim($name) : '',
            $data['colors'] ?? array_filter([$data['color'] ?? null]),
        )))));

        unset($data['color'], $data['colors']);

        $colorIds = [];
        foreach ($colorNames as $name) {
            $colorIds[] = Color::firstOrCreate(['name' => $name])->id;
        }

        $data['color_id'] = $colorIds[0] ?? null;
        $data['color_ids'] = $colorIds;

        return $data;
    }

    /**
     * Valida que una URL de imagen sea http(s) o una ruta relativa /storage.
     * Rechaza esquemas inseguros como blob: o data:.
     */
    private function imageUrlRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && trim($value) === '') {
                return;
            }

            $valid = is_string($value) && (
                str_starts_with($value, '/storage')
                || str_starts_with($value, 'http://')
                || str_starts_with($value, 'https://')
            );

            if (! $valid) {
                $fail('El campo '.$attribute.' debe ser una URL http(s) o una ruta /storage.');
            }
        };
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
            $files = [$path];
            foreach (ImageOptimizer::WIDTHS as $width) {
                $files[] = ImageOptimizer::variantPath($path, $width);
            }
            ImageOptimizer::forgetCache($path);
            Storage::disk('public')->delete($files);
        }
    }

    /**
     * Devuelve las rutas del disco (local o bucket) que dejaron de usarse y deben borrarse.
     */
    private function removedLocalPaths(array $old, array $urls): array
    {
        $keep = collect($urls)->map(fn (string $url) => ImageOptimizer::diskPathFromUrl($url))->filter()->values()->all();

        return collect($old)
            ->map(fn (string $url) => ImageOptimizer::diskPathFromUrl($url))
            ->filter()
            ->filter(fn (string $path) => ! in_array($path, $keep, true))
            ->values()
            ->all();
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
