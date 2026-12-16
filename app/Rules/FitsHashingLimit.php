<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rechaza contraseñas que el algoritmo de hash truncaría en silencio.
 *
 * Bcrypt solo considera los primeros 72 bytes. Los caracteres acentuados
 * y los emojis ocupan varios bytes, por eso se mide en bytes y no en
 * caracteres.
 */
class FitsHashingLimit implements ValidationRule
{
    /**
     * Límite de bytes de bcrypt.
     */
    public const BCRYPT_MAX_BYTES = 72;

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || config('hashing.driver') !== 'bcrypt') {
            return;
        }

        if (strlen($value) > self::BCRYPT_MAX_BYTES) {
            $fail('validation.password_bytes')->translate(['max' => self::BCRYPT_MAX_BYTES]);
        }
    }
}
