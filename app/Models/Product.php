<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'brand_id', 'category_id', 'gender', 'description',
        'price', 'compare_at_price', 'image', 'gallery', 'sizes',
        'active', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'sizes' => 'array',
            'active' => 'boolean',
            'featured' => 'boolean',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
        ];
    }

    protected $hidden = [
        'brandRel', 'categoryRel',
    ];

    protected $appends = ['stock_total', 'brand', 'category'];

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

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function brandRel(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function categoryRel(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    protected function getBrandAttribute(): ?string
    {
        return $this->brandRel?->name;
    }

    protected function getCategoryAttribute(): ?string
    {
        return $this->categoryRel?->name;
    }

    public function stockFor(string $size): int
    {
        return (int) ($this->sizes[$size] ?? 0);
    }

    public function totalStock(): int
    {
        return array_sum($this->sizes ?? []);
    }

    public function getStockTotalAttribute(): int
    {
        return $this->totalStock();
    }

    public function scopeAvailable($query)
    {
        return $query->where('active', true);
    }

    public function path(): string
    {
        return route('products.show', $this);
    }
}
