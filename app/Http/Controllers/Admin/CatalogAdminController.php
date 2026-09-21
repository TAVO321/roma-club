<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Services\CatalogCache;
use App\Services\ImageOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogAdminController extends Controller
{
    private function forgetCatalogCaches(): void
    {
        Cache::forget(CatalogCache::FILTERS_CACHE_KEY);
        Cache::forget(CatalogCache::HOME_CACHE_KEY);
    }

    private function brandRules(bool $creating = true): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:60'],
            'logo' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function brandMessages(bool $creating = true): array
    {
        return [
            'name.required' => 'El nombre de la marca es obligatorio.',
            'name.max' => 'El nombre no puede tener más de :max caracteres.',
        ];
    }

    private function categoryRules(bool $creating = true): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function categoryMessages(bool $creating = true): array
    {
        return [
            'name.required' => 'El nombre de la categoría es obligatorio.',
            'name.max' => 'El nombre no puede tener más de :max caracteres.',
        ];
    }

    private function colorRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    private function colorMessages(): array
    {
        return [
            'name.required' => 'El nombre del color es obligatorio.',
            'name.max' => 'El nombre no puede tener más de :max caracteres.',
            'hex.regex' => 'El código de color debe tener el formato #RRGGBB.',
        ];
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $data = $request->validate($this->brandRules(), $this->brandMessages());

        if (Brand::where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => 'Esa marca ya existe.']);
        }

        Brand::create($data);
        $this->forgetCatalogCaches();

        return back()->with('success', "Marca «{$data['name']}» agregada.");
    }

    public function uploadBrandLogo(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,webp,svg', 'max:2048'],
        ], [
            'logo.required' => 'El logo es obligatorio.',
            'logo.image' => 'El archivo debe ser una imagen.',
            'logo.mimes' => 'El logo debe ser JPG, PNG, WebP o SVG.',
            'logo.max' => 'El logo no debe pesar más de 2 MB.',
        ]);

        $file = $request->file('logo');
        $name = 'logo-'.Str::random(20).'.'.$file->guessExtension();
        $path = $file->storeAs('logos', $name, [
            'disk' => 'public',
            'CacheControl' => ImageOptimizer::CACHE_CONTROL,
        ]);

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    public function destroyBrand(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'No podés eliminar una marca que tiene productos.');
        }

        $brand->delete();
        $this->forgetCatalogCaches();

        return back()->with('success', 'Marca eliminada.');
    }

    public function updateBrand(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate($this->brandRules(false), $this->brandMessages(false));

        if (isset($data['name']) && $data['name'] !== $brand->name && Brand::where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => 'Esa marca ya existe.']);
        }

        $brand->update($data);
        $this->forgetCatalogCaches();

        return back()->with('success', "Marca «{$brand->name}» actualizada.");
    }

    public function storeColor(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->colorRules(), $this->colorMessages());

        if (Color::where('name', $validated['name'])->exists()) {
            return back()->withErrors(['name' => 'Ese color ya existe.']);
        }

        $validated['hex'] = ($validated['hex'] ?? '') ? strtoupper($validated['hex']) : null;
        Color::create($validated);
        $this->forgetCatalogCaches();

        return back()->with('success', "Color «{$validated['name']}» agregado.");
    }

    public function updateColor(Request $request, Color $color): RedirectResponse
    {
        $validated = $request->validate($this->colorRules(), $this->colorMessages());

        if ($validated['name'] !== $color->name && Color::where('name', $validated['name'])->exists()) {
            return back()->withErrors(['name' => 'Ese color ya existe.']);
        }

        $color->update(['name' => $validated['name'], 'hex' => ($validated['hex'] ?? '') ? strtoupper($validated['hex']) : null]);
        $this->forgetCatalogCaches();

        return back()->with('success', "Color «{$color->name}» actualizado.");
    }

    public function destroyColor(Color $color): RedirectResponse
    {
        if ($color->productColors()->exists() || $color->products()->exists()) {
            return back()->with('error', 'No podés eliminar un color que está en uso por productos.');
        }

        $color->delete();
        $this->forgetCatalogCaches();

        return back()->with('success', 'Color eliminado.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate($this->categoryRules(), $this->categoryMessages());

        if (Category::where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => 'Esa categoría ya existe.']);
        }

        Category::create($data);
        $this->forgetCatalogCaches();

        return back()->with('success', "Categoría «{$data['name']}» agregada.");
    }

    public function uploadCategoryIcon(Request $request): JsonResponse
    {
        $request->validate([
            'icon' => ['required', 'image', 'mimes:jpeg,png,webp,svg', 'max:2048'],
        ], [
            'icon.required' => 'El icono es obligatorio.',
            'icon.image' => 'El archivo debe ser una imagen.',
            'icon.mimes' => 'El icono debe ser JPG, PNG, WebP o SVG.',
            'icon.max' => 'El icono no debe pesar más de 2 MB.',
        ]);

        $file = $request->file('icon');
        $name = 'icono-'.Str::random(20).'.'.$file->guessExtension();
        $path = $file->storeAs('iconos', $name, [
            'disk' => 'public',
            'CacheControl' => ImageOptimizer::CACHE_CONTROL,
        ]);

        return response()->json(['url' => Storage::disk('public')->url($path)]);
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate($this->categoryRules(false), $this->categoryMessages(false));

        if (isset($data['name']) && $data['name'] !== $category->name && Category::where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => 'Esa categoría ya existe.']);
        }

        $category->update(array_filter($data, fn ($value) => $value !== null));

        $this->forgetCatalogCaches();

        return back()->with('success', "Categoría «{$category->name}» actualizada.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if (Product::where('category_id', $category->id)->orWhereHas('categories', fn ($q) => $q->whereKey($category->id))->exists()) {
            return back()->with('error', 'No podés eliminar una categoría que está en uso por productos.');
        }

        $category->delete();
        $this->forgetCatalogCaches();

        return back()->with('success', 'Categoría eliminada.');
    }
}
