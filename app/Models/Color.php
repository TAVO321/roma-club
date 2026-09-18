<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'hex'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function productColors(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'color_product')->withTimestamps();
    }
}
