<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'position']);
        });

        $products = DB::table('products')->get(['id', 'image', 'gallery']);

        foreach ($products as $product) {
            $gallery = json_decode((string) $product->gallery, true) ?? [];
            $urls = [];

            if ($product->image) {
                $urls[] = $product->image;
            }

            foreach ((array) $gallery as $url) {
                if (is_string($url) && $url) {
                    $urls[] = $url;
                }
            }

            $urls = array_values(array_unique($urls));

            foreach ($urls as $position => $url) {
                DB::table('product_images')->insert([
                    'product_id' => $product->id,
                    'url' => $url,
                    'position' => $position,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->index('brand');
            $table->index('category');
            $table->index(['active', 'featured']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['product_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'user_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['brand']);
            $table->dropIndex(['category']);
            $table->dropIndex(['active', 'featured']);
        });

        Schema::dropIfExists('product_images');
    }
};
