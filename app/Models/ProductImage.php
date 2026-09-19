<?php

namespace App\Models;

use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'url', 'position'];

    protected $appends = ['url_webp', 'url_large'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Reescribe el origen hacia la base configurada (`images.public_url`).
     */
    protected function getUrlAttribute(): ?string
    {
        return ImageOptimizer::publicUrl($this->attributes['url'] ?? null);
    }

    protected function getUrlWebpAttribute(): ?string
    {
        return $this->url ? ImageOptimizer::variantUrl($this->url, 480) : null;
    }

    protected function getUrlLargeAttribute(): ?string
    {
        return $this->url ? ImageOptimizer::variantUrl($this->url, 1200) : null;
    }
}
