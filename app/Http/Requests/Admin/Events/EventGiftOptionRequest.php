<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventGiftOptionType;
use App\Rules\NoBankingDetails;
use Illuminate\Validation\Rule;

/**
 * Alta (POST) y actualización parcial (PATCH) de una opción de regalo.
 *
 * Los enlaces deben ser HTTPS y nunca se consultan desde el servidor.
 * Los textos rechazan números de tarjeta o cuenta bancaria.
 */
class EventGiftOptionRequest extends EventContentRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->protectedAttributeRules(),
            'type' => [...$this->requiredOnCreate(), Rule::enum(EventGiftOptionType::class)],
            'title' => [...$this->requiredOnCreate(), 'string', 'max:160', new NoBankingDetails],
            'description' => ['nullable', 'string', 'max:2000', new NoBankingDetails],
            'external_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'is_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
