<?php

namespace App\Console\Commands;

use App\Services\ApartadoService;
use Illuminate\Console\Command;

class ExpireApartados extends Command
{
    protected $signature = 'apartados:expirar';

    protected $description = 'Marca como expirados los apartados vencidos y libera el stock';

    public function handle(ApartadoService $apartados): int
    {
        $count = $apartados->expireOverdue();

        $this->info("Apartados expirados: {$count}.");

        return self::SUCCESS;
    }
}
