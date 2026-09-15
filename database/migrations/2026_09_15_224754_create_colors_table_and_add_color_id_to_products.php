<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $colorIds = [];
        foreach (DB::table('products')->distinct()->pluck('color')->filter() as $name) {
            $colorIds[$name] = DB::table('colors')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->after('color', function ($table) {
                $table->foreignId('color_id')->nullable()->constrained('colors')->nullOnDelete();
                $table->index(['active', 'color_id']);
            });
        });

        foreach (DB::table('products')->get(['id', 'color']) as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'color_id' => isset($colorIds[$product->color]) ? $colorIds[$product->color] : null,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active', 'color']);
            $table->dropColumn('color');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('color', 50)->nullable()->after('color_id');
            $table->index(['active', 'color']);
        });

        foreach (DB::table('products')->get(['id', 'color_id']) as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'color' => $product->color_id ? DB::table('colors')->where('id', $product->color_id)->value('name') : null,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['active', 'color_id']);
            $table->dropForeign(['color_id']);
            $table->dropColumn('color_id');
        });

        Schema::dropIfExists('colors');
    }
};
