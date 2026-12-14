<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class InstitutionalEmail implements ValidationRule
{
    public const DOMAIN = 'itcha.edu.sv';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = (string) $value;
        $domain = substr(strrchr($email, '@') ?: '', 1);

        if (strcasecmp($domain, self::DOMAIN) !== 0) {
            $fail('El correo debe ser institucional y terminar en @'.self::DOMAIN.'.');
        }
    }
}
