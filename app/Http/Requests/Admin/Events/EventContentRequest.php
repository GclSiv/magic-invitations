<?php

namespace App\Http\Requests\Admin\Events;

use App\Models\Event;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Base de las solicitudes que modifican contenido de un evento.
 *
 * Autoriza con `update` sobre el evento de la ruta: el evento debe
 * pertenecer al usuario (o ser superadministrador) y seguir en
 * borrador. Los registros hijos ya llegan acotados al evento por las
 * scoped bindings de la ruta.
 */
abstract class EventContentRequest extends FormRequest
{
    use ProhibitsProtectedAttributes;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->event());
    }

    /**
     * Evento de la ruta.
     */
    public function event(): Event
    {
        return $this->route('event');
    }

    /**
     * Determina si la solicitud crea un registro (POST) o lo actualiza.
     */
    protected function isCreating(): bool
    {
        return $this->isMethod('POST');
    }

    /**
     * Prefijo de obligatoriedad: "required" al crear y "sometimes" +
     * "required" al actualizar parcialmente.
     *
     * @return list<string>
     */
    protected function requiredOnCreate(): array
    {
        return $this->isCreating() ? ['required'] : ['sometimes', 'required'];
    }

    /**
     * Valor resultante de un campo: el enviado o, si no se envió, el
     * actual del registro (actualización parcial).
     */
    protected function resultingValue(string $key, mixed $current): mixed
    {
        return $this->exists($key) ? $this->input($key) : $current;
    }
}
