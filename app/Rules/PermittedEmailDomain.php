<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermittedEmailDomain implements ValidationRule
{
    /**
     * Dominios permitidos por defecto (si la tabla allowed_email_domains
     * está vacía). La fuente de verdad es la BD.
     */
    public const ALLOWED = ['gmail.com', 'roma.club', 'hotmail.com'];

    public static function allowedDomains(): array
    {
        return Cache::rememberForever('email.allowed_domains', function (): array {
            $domains = DB::table('allowed_email_domains')
                ->where('is_active', true)
                ->pluck('domain')
                ->all();

            return $domains ?: self::ALLOWED;
        });
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = strtolower((string) (explode('@', (string) $value)[1] ?? ''));

        if (! in_array($host, static::allowedDomains(), true)) {
            $fail('El correo no es válido.');
        }
    }
}
