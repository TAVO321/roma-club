<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CatalogAdminController extends Controller
{
    private function forgetCatalogCaches(): void
    {
        Cache::forget('catalog.filters.v2');
        Cache::forget('catalog.home.v2');
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $name = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ])['name'];

        if (Brand::where('name', $name)->exists()) {
            return back()->withErrors(['name' => 'Esa marca ya existe.']);
        }

        Brand::create(['name' => $name]);
        $this->forgetCatalogCaches();

        return back()->with('success', "Marca «{$name}» agregada.");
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

    public function storeCategory(Request $request): RedirectResponse
    {
        $name = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ])['name'];

        if (Category::where('name', $name)->exists()) {
            return back()->withErrors(['name' => 'Esa categoría ya existe.']);
        }

        Category::create(['name' => $name]);
        $this->forgetCatalogCaches();

        return back()->with('success', "Categoría «{$name}» agregada.");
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
