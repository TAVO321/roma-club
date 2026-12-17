<?php

namespace App\Models;

use App\Services\CatalogCache;
use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    /** Vías del disco público pendientes de borrar cuando se elimina el producto. */
    private static array $deletingPaths = [];

    protected $fillable = [
        'name', 'slug', 'brand_id', 'category_id', 'color_id', 'gender', 'description',
        'price', 'compare_at_price', 'purchase_price', 'image', 'sizes',
        'stock_total', 'active', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'sizes' => 'array',
            'stock_total' => 'integer',
            'active' => 'boolean',
            'featured' => 'boolean',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'purchase_price' => 'decimal:2',
        ];
    }

    protected $hidden = [
        'purchase_price',
        'brandRel', 'categoryRel', 'colorRel', 'colorsRel',
    ];

    protected $appends = ['brand', 'brand_logo', 'category', 'category_icon', 'color', 'colors', 'color_swatches', 'image_webp', 'image_large'];

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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

    public function colorRel(): BelongsTo
    {
        return $this->belongsTo(Color::class, 'color_id');
    }

    public function colorsRel(): BelongsToMany
    {
        return $this->belongsToMany(Color::class, 'color_product')->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    protected function getBrandAttribute(): ?string
    {
        return $this->brandRel?->name;
    }

    protected function getBrandLogoAttribute(): ?string
    {
        return $this->brandRel?->logo;
    }

    protected function getCategoryAttribute(): ?string
    {
        return $this->categoryRel?->name;
    }

    protected function getCategoryIconAttribute(): ?string
    {
        return $this->categoryRel?->icon;
    }

    protected function getColorAttribute(): ?string
    {
        return $this->colorRel?->name;
    }

    /**
     * Colores ordenados con el principal primero.
     */
    private function sortedColors()
    {
        return $this->colorsRel
            ->sortByDesc(fn (Color $color) => $color->id === $this->color_id)
            ->values();
    }

    /**
     * Todos los colores asignados (nombres), con el principal primero.
     */
    protected function getColorsAttribute(): array
    {
        return $this->sortedColors()->pluck('name')->all();
    }

    /**
     * Colores ordenados con su código hex (principal primero), para
     * mostrar bolitas de color en la tienda.
     */
    protected function getColorSwatchesAttribute(): array
    {
        return $this->sortedColors()
            ->map(fn (Color $color) => ['name' => $color->name, 'hex' => $color->hex])
            ->all();
    }

    /**
     * Reescribe el origen de la imagen hacia la base configurada (`images.public_url`)
     * para que las URLs históricas de otro bucket sigan resolviendo en producción.
     */
    protected function getImageAttribute(): ?string
    {
        return ImageOptimizer::publicUrl($this->attributes['image'] ?? null);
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

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeAvailable($query)
    {
        return $query->active()->where('stock_total', '>', 0);
    }

    public function scopeUnavailable($query)
    {
        return $query->active()->where('stock_total', '<=', 0);
    }

    public function scopeOnSale($query)
    {
        return $query->active()
            ->whereNotNull('compare_at_price')
            ->whereColumn('compare_at_price', '>', 'price');
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->stock_total = array_sum($product->sizes ?? []);
        });

        static::saved(function () {
            Cache::forget(CatalogCache::FILTERS_CACHE_KEY);
            Cache::forget(CatalogCache::HOME_CACHE_KEY);
        });

        static::deleting(function (Product $product) {
            $paths = [];

            foreach ($product->images as $image) {
                if ($path = ImageOptimizer::diskPathFromUrl($image->url)) {
                    $paths[] = $path;
                }
            }

            if ($product->image && ($path = ImageOptimizer::diskPathFromUrl($product->image))) {
                $paths[] = $path;
            }

            self::$deletingPaths[$product->id] = $paths;
        });

        static::deleted(function (Product $product) {
            Cache::forget(CatalogCache::FILTERS_CACHE_KEY);
            Cache::forget(CatalogCache::HOME_CACHE_KEY);

            $paths = self::$deletingPaths[$product->id] ?? [];
            unset(self::$deletingPaths[$product->id]);

            foreach ($paths as $path) {
                $files = [$path];
                foreach (ImageOptimizer::WIDTHS as $width) {
                    $files[] = ImageOptimizer::variantPath($path, $width);
                }
                Storage::disk('public')->delete($files);
            }
        });
    }
}
