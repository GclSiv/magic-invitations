<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rechaza textos que parezcan contener números de tarjeta o cuenta.
 *
 * Detecta secuencias de 12 o más dígitos (con espacios o guiones
 * opcionales), como tarjetas de 16 dígitos o CLABE de 18. En esta fase
 * no se almacena información bancaria.
 */
class NoBankingDetails implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (preg_match('/\d(?:[\s\-]?\d){11,}/', $value) === 1) {
            $fail('validation.no_banking_details')->translate();
        }
    }
}
