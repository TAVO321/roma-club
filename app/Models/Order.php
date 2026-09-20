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

    public const STATUSES = [
        self::STATUS_APARTADO,
        self::STATUS_CONFIRMADO,
        self::STATUS_ENVIADO,
        self::STATUS_ENTREGADO,
        self::STATUS_CANCELADO,
        self::STATUS_EXPIRADO,
    ];

    public const SOLD_STATUSES = [
        self::STATUS_CONFIRMADO,
        self::STATUS_ENVIADO,
        self::STATUS_ENTREGADO,
    ];

    public const LOST_STATUSES = [
        self::STATUS_CANCELADO,
        self::STATUS_EXPIRADO,
    ];

    public const APARTADO_DIAS = 2;

    /**
     * Días de vigencia de un apartado (configurable en settings).
     */
    public static function apartadoDays(): int
    {
        return Setting::int('store.apartado_days', self::APARTADO_DIAS);
    }

    /**
     * Cantidad máxima de apartados activos por cliente (configurable en settings).
     */
    public static function maxActiveApartados(): int
    {
        return Setting::int('store.max_active_apartados', 3);
    }

    /**
     * Cantidad máxima de productos distintos por apartado (configurable en settings).
     */
    public static function maxItemsPerApartado(): int
    {
        return Setting::int('store.max_items_per_apartado', 3);
    }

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

    public function scopeActiveApartados($query)
    {
        return $query->where('status', self::STATUS_APARTADO)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
