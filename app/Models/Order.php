<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_APARTADO = 'apartado';

    public const STATUS_CONFIRMADO = 'confirmado';

    public const STATUS_ENVIADO = 'enviado';

    public const STATUS_ENTREGADO = 'entregado';

    public const STATUS_CANCELADO = 'cancelado';

    public const STATUS_EXPIRADO = 'expirado';

    public const APARTADO_DIAS = 2;

    protected $fillable = ['code', 'user_id', 'status', 'total', 'discount', 'coupon_id', 'coupon_code', 'expires_at', 'notes'];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'discount' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isActiveApartado(): bool
    {
        return $this->status === self::STATUS_APARTADO
            && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
