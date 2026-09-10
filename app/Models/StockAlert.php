<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlert extends Model
{
    use HasFactory;

    public const STATUS_PENDIENTE = 'pendiente';

    public const STATUS_NOTIFICADO = 'notificado';

    public const STATUS_VENCIDO = 'vencido';

    protected $fillable = [
        'product_id', 'size', 'user_id', 'whatsapp', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contactNumber(): ?string
    {
        if ($this->whatsapp) {
            return $this->whatsapp;
        }

        return $this->user?->phone;
    }
}
