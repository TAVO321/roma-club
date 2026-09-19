<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Puebla las tablas de configuración de la tienda con los valores que
     * antes vivían hardcodeados en el código y las reglas de negocio.
     */
    public function up(): void
    {
        DB::table('currencies')->insert([
            'code' => 'BOB',
            'symbol' => 'Bs',
            'locale' => 'es-BO',
            'decimal_places' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $countries = [
            ['Argentina', 'AR', '+54', '🇦🇷'],
            ['Bolivia', 'BO', '+591', '🇧🇴'],
            ['Brasil', 'BR', '+55', '🇧🇷'],
            ['Canadá / EE.UU.', 'CA', '+1', '🇨🇦'],
            ['Chile', 'CL', '+56', '🇨🇱'],
            ['Colombia', 'CO', '+57', '🇨🇴'],
            ['Ecuador', 'EC', '+593', '🇪🇨'],
            ['España', 'ES', '+34', '🇪🇸'],
            ['México', 'MX', '+52', '🇲🇽'],
            ['Paraguay', 'PY', '+595', '🇵🇾'],
            ['Perú', 'PE', '+51', '🇵🇪'],
            ['Uruguay', 'UY', '+598', '🇺🇾'],
            ['Venezuela', 'VE', '+58', '🇻🇪'],
        ];

        foreach ($countries as $index => [$name, $code, $phoneCode, $flag]) {
            DB::table('countries')->insert([
                'name' => $name,
                'code' => $code,
                'phone_code' => $phoneCode,
                'flag' => $flag,
                'sort_order' => $index,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $statuses = [
            ['apartado', 'Apartado', 'bg-amber-100 text-amber-700', 0, false],
            ['confirmado', 'Confirmado', 'bg-blue-100 text-blue-700', 1, false],
            ['enviado', 'Enviado', 'bg-violet-100 text-violet-700', 2, false],
            ['entregado', 'Entregado', 'bg-green-100 text-green-700', 3, true],
            ['cancelado', 'Cancelado', 'bg-verde/10 text-verde-dark', 4, true],
            ['expirado', 'Expirado', 'bg-stone-100 text-stone-500', 5, true],
        ];

        foreach ($statuses as [$code, $label, $badge, $sortOrder, $terminal]) {
            DB::table('order_statuses')->insert([
                'code' => $code,
                'label' => $label,
                'badge_class' => $badge,
                'sort_order' => $sortOrder,
                'is_terminal' => $terminal,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['gmail.com', 'roma.club', 'hotmail.com'] as $domain) {
            DB::table('allowed_email_domains')->insert([
                'domain' => $domain,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['mountain', 'trail', 'run', 'sneaker', 'boot', 'street'] as $icon) {
            DB::table('catalog_icons')->insert([
                'name' => $icon,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $currencyId = DB::table('currencies')->where('code', 'BOB')->value('id');
        $countryId = DB::table('countries')->where('code', 'BO')->value('id');

        $settings = [
            'store.apartado_days' => '2',
            'store.max_active_apartados' => '3',
            'store.currency_id' => $currencyId,
            'store.country_id' => $countryId,
            'store.recent_max' => '12',
            'store.recent_api_max' => '8',
            'store.favorites_api_max' => '50',
            'catalog.eu_sizes_start' => '18',
            'catalog.eu_sizes_end' => '47',
            'catalog.page_size' => '12',
            'home.featured_count' => '4',
            'home.latest_count' => '4',
            'home.unavailable_count' => '4',
            'cache.catalog_filters_ttl' => '3600',
            'cache.catalog_home_ttl' => '600',
            'cache.catalog_related_ttl' => '600',
            'images.public_url' => '',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->insert([
                'key' => $key,
                'value' => (string) $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('currencies')->where('code', 'BOB')->delete();
        DB::table('countries')->delete();
        DB::table('order_statuses')->delete();
        DB::table('allowed_email_domains')->delete();
        DB::table('catalog_icons')->delete();
        DB::table('settings')->whereLike('key', 'store.apartado_days')->delete();
        DB::table('settings')->whereLike('key', 'store.max_active_apartados')->delete();
        DB::table('settings')->whereLike('key', 'store.currency_id')->delete();
        DB::table('settings')->whereLike('key', 'store.country_id')->delete();
        DB::table('settings')->whereLike('key', 'store.recent_max')->delete();
        DB::table('settings')->whereLike('key', 'store.recent_api_max')->delete();
        DB::table('settings')->whereLike('key', 'store.favorites_api_max')->delete();
        DB::table('settings')->whereLike('key', 'catalog.%')->delete();
        DB::table('settings')->whereLike('key', 'home.%')->delete();
        DB::table('settings')->whereLike('key', 'cache.%')->delete();
        DB::table('settings')->whereLike('key', 'images.public_url')->delete();
    }
};
