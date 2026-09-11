<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerNote extends Model
{
    use HasFactory;

    public const STATUS_PENDIENTE = 'pendiente';

    public const STATUS_COMPRADO = 'comprado';

    public const STATUS_DESCARTADO = 'descartado';

    protected $fillable = [
        'item', 'brand', 'quantity', 'contact', 'note', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
        ];
    }
}
