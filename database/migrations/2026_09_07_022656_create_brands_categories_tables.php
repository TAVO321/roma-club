<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $brandIds = [];
        foreach (DB::table('products')->distinct()->pluck('brand')->filter() as $name) {
            $brandIds[$name] = DB::table('brands')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        $categoryIds = [];
        foreach (DB::table('products')->distinct()->pluck('category')->filter() as $name) {
            $categoryIds[$name] = DB::table('categories')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->after('category', function ($table) {
                $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            });
        });

        foreach (DB::table('products')->get(['id', 'brand', 'category']) as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'brand_id' => isset($brandIds[$product->brand]) ? $brandIds[$product->brand] : null,
                'category_id' => isset($categoryIds[$product->category]) ? $categoryIds[$product->category] : null,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['brand']);
            $table->dropIndex(['category']);
            $table->dropColumn(['brand', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand')->nullable()->after('brand_id');
            $table->string('category')->nullable()->after('brand');
        });

        foreach (DB::table('products')->get(['id', 'brand_id', 'category_id']) as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'brand' => $product->brand_id ? DB::table('brands')->where('id', $product->brand_id)->value('name') : null,
                'category' => $product->category_id ? DB::table('categories')->where('id', $product->category_id)->value('name') : null,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropForeign(['category_id']);
            $table->dropColumn(['brand_id', 'category_id']);
        });

        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
