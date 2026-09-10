<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = [38, 39, 40, 41, 42, 43, 44, 45];

        $products = [
            ['name' => 'Zapatilla Urban Runner', 'brand' => 'Nike', 'category' => 'Zapatillas urbanas', 'gender' => 'hombre', 'price' => 89.90, 'compare_at_price' => 110, 'featured' => true],
            ['name' => 'Tenis Court Classic', 'brand' => 'Adidas', 'category' => 'Tenis casual', 'gender' => 'hombre', 'price' => 75.50, 'compare_at_price' => null, 'featured' => true],
            ['name' => 'Running Air Zoom', 'brand' => 'Nike', 'category' => 'Running', 'gender' => 'mujer', 'price' => 129, 'featured' => true],
            ['name' => 'Sneaker Retro Suede', 'brand' => 'Puma', 'category' => 'Zapatillas urbanas', 'gender' => 'unisex', 'price' => 64.90, 'featured' => false],
            ['name' => 'Botín Sendero', 'brand' => 'Columbia', 'category' => 'Botas', 'gender' => 'hombre', 'price' => 98, 'featured' => true],
            ['name' => 'Zapatilla Lifestyle 574', 'brand' => 'New Balance', 'category' => 'Zapatillas urbanas', 'gender' => 'unisex', 'price' => 105, 'featured' => true],
            ['name' => 'Tenis Confort Femenino', 'brand' => 'FILA', 'category' => 'Tenis casual', 'gender' => 'mujer', 'price' => 55.90, 'featured' => false],
            ['name' => 'Zapatos Oxford Clásicos', 'brand' => 'Barker', 'category' => 'Zapatos formales', 'gender' => 'hombre', 'price' => 149.90, 'featured' => true],
            ['name' => 'Sneaker All Star', 'brand' => 'Converse', 'category' => 'Tenis casual', 'gender' => 'unisex', 'price' => 72, 'featured' => false],
            ['name' => 'Zapatilla Cloudfoam', 'brand' => 'Adidas', 'category' => 'Zapatillas urbanas', 'gender' => 'mujer', 'price' => 82.40, 'featured' => false],
            ['name' => 'Botas Trekking Nordmark', 'brand' => 'Salomon', 'category' => 'Botas', 'gender' => 'mujer', 'price' => 155, 'featured' => false],
            ['name' => 'Tenis Futsal Pro', 'brand' => 'Nike', 'category' => 'Deportivo', 'gender' => 'hombre', 'price' => 110, 'featured' => true],
            ['name' => 'Sandalia Urban Slide', 'brand' => 'Adidas', 'category' => 'Sandalias', 'gender' => 'unisex', 'price' => 39.90, 'featured' => false],
            ['name' => 'Zapatilla Court Retro', 'brand' => 'Reebok', 'category' => 'Tenis casual', 'gender' => 'mujer', 'price' => 68.50, 'featured' => false],
            ['name' => 'Botín Industrial Safety', 'brand' => 'Cat', 'category' => 'Botas', 'gender' => 'hombre', 'price' => 132, 'featured' => false],
        ];

        foreach ($products as $i => $data) {
            $name = $data['name'];
            $sizesMap = [];
            foreach ($sizes as $s) {
                $sizesMap[(string) $s] = rand(0, 8);
            }

            Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'brand_id' => Brand::firstOrCreate(['name' => $data['brand']])->id,
                    'category_id' => Category::firstOrCreate(['name' => $data['category']])->id,
                    'gender' => $data['gender'],
                    'description' => "Calzado {$data['category']} de alta calidad para el día a día. Marca {$data['brand']}, confort y estilo en cada paso. Disponible en varias tallas.",
                    'price' => $data['price'],
                    'compare_at_price' => $data['compare_at_price'] ?? null,
                    'image' => "https://picsum.photos/seed/roma{$i}/600/400",
                    'gallery' => [
                        "https://picsum.photos/seed/roma{$i}a/600/400",
                        "https://picsum.photos/seed/roma{$i}b/600/400",
                        "https://picsum.photos/seed/roma{$i}c/600/400",
                    ],
                    'sizes' => $sizesMap,
                    'active' => true,
                    'featured' => $data['featured'],
                ]
            );
        }
    }
}
