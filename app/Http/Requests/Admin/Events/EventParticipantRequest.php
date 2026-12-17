<?php

namespace App\Http\Requests\Admin\Events;

use App\Enums\EventParticipantRole;
use App\Models\EventParticipant;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta (POST) y actualización parcial (PATCH) de un participante.
 *
 * - El papel "custom" exige una etiqueta personalizada.
 * - Un participante "celebrant" no puede repetir el nombre principal
 *   del evento (`celebrant_name`): representa a un festejado adicional.
 */
class EventParticipantRequest extends EventContentRequest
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
            'role' => [...$this->requiredOnCreate(), Rule::enum(EventParticipantRole::class)],
            'name' => [...$this->requiredOnCreate(), 'string', 'max:160'],
            'custom_label' => ['nullable', 'string', 'max:80'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Reglas que dependen de los valores resultantes.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['role', 'name', 'custom_label'])) {
                    return;
                }

                $participant = $this->route('participant');
                $current = $participant instanceof EventParticipant ? $participant : null;

                $role = $this->resultingValue('role', $current?->role?->value);
                $name = $this->resultingValue('name', $current?->name);
                $customLabel = $this->resultingValue('custom_label', $current?->custom_label);

                if ($role === EventParticipantRole::Custom->value && blank($customLabel)) {
                    $validator->errors()->add('custom_label', __('validation.custom_label_required'));
                }

                $celebrantName = $this->event()->celebrant_name;

                if ($role === EventParticipantRole::Celebrant->value
                    && filled($celebrantName)
                    && is_string($name)
                    && Str::lower(trim($name)) === Str::lower(trim($celebrantName))) {
                    $validator->errors()->add('name', __('validation.duplicated_celebrant'));
                }
            },
        ];
    }
}
