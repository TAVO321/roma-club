<?php

namespace App\Models;

use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'brand_id', 'category_id', 'gender', 'color', 'description',
        'price', 'compare_at_price', 'image', 'gallery', 'sizes',
        'stock_total', 'active', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'sizes' => 'array',
            'stock_total' => 'integer',
            'active' => 'boolean',
            'featured' => 'boolean',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
        ];
    }

    protected $hidden = [
        'brandRel', 'categoryRel',
    ];

    protected $appends = ['brand', 'category', 'image_webp', 'image_large'];

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function brandRel(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function categoryRel(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    protected function getBrandAttribute(): ?string
    {
        return $this->brandRel?->name;
    }

    protected function getCategoryAttribute(): ?string
    {
        return $this->categoryRel?->name;
    }

    protected function getImageWebpAttribute(): ?string
    {
        return $this->image ? ImageOptimizer::variantUrl($this->image, 480) : null;
    }

    protected function getImageLargeAttribute(): ?string
    {
        return $this->image ? ImageOptimizer::variantUrl($this->image, 1200) : null;
    }

    public function stockFor(string $size): int
    {
        return (int) ($this->sizes[$size] ?? 0);
    }

    public function totalStock(): int
    {
        return (int) ($this->stock_total ?? array_sum($this->sizes ?? []));
    }

    public function scopeAvailable($query)
    {
        return $query->where('active', true)->where('stock_total', '>', 0);
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->stock_total = array_sum($product->sizes ?? []);
        });

        static::saved(function () {
            Cache::forget('catalog.filters.v2');
            Cache::forget('catalog.home.v2');
        });

        static::deleted(function () {
            Cache::forget('catalog.filters.v2');
            Cache::forget('catalog.home.v2');
        });
    }

    public function path(): string
    {
        return route('products.show', $this);
    }
}
