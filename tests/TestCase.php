<?php

namespace Tests;

use App\Services\StoreConfig;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function seedCountry(string $code = 'BO', string $phoneCode = '+591'): void
    {
        DB::table('countries')->updateOrInsert(
            ['code' => $code],
            [
                'name' => 'Bolivia',
                'phone_code' => $phoneCode,
                'flag' => '🇧🇴',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        StoreConfig::flush();
    }
}
