<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Exige un enlace HTTPS cuyo dominio pertenezca a una lista permitida.
 *
 * Se aceptan el dominio exacto y sus subdominios. No se realiza ninguna
 * solicitud al enlace: solo se analiza el texto.
 */
class AllowedUrlHost implements ValidationRule
{
    /**
     * Dominios de Google Maps admitidos.
     */
    public const GOOGLE_MAPS_HOSTS = ['google.com', 'google.com.mx', 'maps.app.goo.gl', 'goo.gl'];

    /**
     * Dominios de Waze admitidos.
     */
    public const WAZE_HOSTS = ['waze.com'];

    /**
     * @param  list<string>  $allowedHosts
     */
    public function __construct(private array $allowedHosts) {}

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

        $parts = parse_url($value);
        $scheme = Str::lower($parts['scheme'] ?? '');
        $host = Str::lower($parts['host'] ?? '');

        if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            $fail('validation.allowed_host')->translate(['hosts' => implode(', ', $this->allowedHosts)]);

            return;
        }

        foreach ($this->allowedHosts as $allowed) {
            if ($host === $allowed || Str::endsWith($host, '.'.$allowed)) {
                return;
            }
        }

        $fail('validation.allowed_host')->translate(['hosts' => implode(', ', $this->allowedHosts)]);
    }
}
