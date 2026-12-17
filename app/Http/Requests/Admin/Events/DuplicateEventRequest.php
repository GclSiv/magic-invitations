<?php

namespace App\Http\Requests\Admin\Events;

use App\Actions\Events\DuplicateEvent;
use App\Models\Event;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Opciones de duplicación. Cada bloque se copia de forma selectiva.
 */
class DuplicateEventRequest extends FormRequest
{
    use ProhibitsProtectedAttributes;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::inspect('duplicate', $this->route('event'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            ...$this->protectedAttributeRules(),
            'name' => ['nullable', 'string', 'max:160'],
        ];

        foreach (array_keys(DuplicateEvent::DEFAULT_OPTIONS) as $option) {
            $rules[$option] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    /**
     * Opciones validadas listas para DuplicateEvent.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        $options = ['name' => $this->validated('name')];

        foreach (array_keys(DuplicateEvent::DEFAULT_OPTIONS) as $option) {
            if ($this->has($option)) {
                $options[$option] = $this->boolean($option);
            }
        }

        return $options;
    }

    /**
     * Evento de origen.
     */
    public function source(): Event
    {
        return $this->route('event');
    }
}
