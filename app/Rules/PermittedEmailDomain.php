<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PermittedEmailDomain implements ValidationRule
{
    /**
     * Dominios de correo permitidos para cuentas de clientes.
     */
    public const ALLOWED = ['gmail.com', 'roma.club', 'hotmail.com'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = strtolower((string) (explode('@', (string) $value)[1] ?? ''));

        if (! in_array($host, self::ALLOWED, true)) {
            $fail('El correo no es válido.');
        }
    }
}
