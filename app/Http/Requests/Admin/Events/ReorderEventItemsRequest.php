<?php

namespace App\Http\Requests\Admin\Events;

use App\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Nuevo orden manual de los registros hijos de un evento.
 *
 * Debe incluir todos los registros del evento, una sola vez cada uno.
 * Identificadores duplicados o ajenos al evento se rechazan.
 */
class ReorderEventItemsRequest extends EventContentRequest
{
    public const MAX_ITEMS = 200;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_ITEMS],
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * Identificadores validados contra la relación del evento.
     *
     * @param  HasMany<Model, Event>  $relation
     * @return list<int>
     *
     * @throws ValidationException
     */
    public function orderedIdsFor(HasMany $relation): array
    {
        $ids = array_map('intval', $this->validated('ids'));
        $existing = $relation->getQuery()->clone()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        sort($existing);
        $sorted = $ids;
        sort($sorted);

        if ($sorted !== $existing) {
            throw ValidationException::withMessages([
                'ids' => __('validation.reorder_set'),
            ]);
        }

        return $ids;
    }
}
