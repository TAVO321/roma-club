<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'value', 'min_total', 'max_uses',
        'used_count', 'per_user', 'active', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_total' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'per_user' => 'integer',
            'active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Cupón público: disponible para todos. Si tiene usuarios asignados es
     * de acceso restringido a esos usuarios.
     */
    public function isPublic(): bool
    {
        return $this->users()->count() === 0;
    }

    public function isAvailableFor(?User $user): bool
    {
        if ($this->isPublic()) {
            return true;
        }

        return $user !== null && $this->users()->whereKey($user->id)->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeNotExpired($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeAvailableFor($query, ?User $user)
    {
        $query->where(function ($q) use ($user) {
            $q->whereDoesntHave('users');

            if ($user !== null) {
                $q->orWhereHas('users', fn ($uq) => $uq->whereKey($user->id));
            }
        });

        return $query;
    }

    public function isValid(): bool
    {
        if (! $this->active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->max_uses && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    /**
     * Calcula el descuento sobre un subtotal.
     */
    public function discountFor(float $subtotal): float
    {
        if ($this->min_total > 0 && $subtotal < $this->min_total) {
            return 0.0;
        }

        $amount = $this->type === 'percent'
            ? round($subtotal * ((float) $this->value / 100), 2)
            : (float) $this->value;

        return min($amount, $subtotal);
    }
}
