<?php

namespace App\Actions\Events;

use App\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Asigna el orden manual de los registros hijos de un evento.
 *
 * Recibe la relación del evento autorizado: cada actualización se
 * limita a esa relación, por lo que un identificador ajeno nunca se
 * modifica aunque llegara a pasar la validación.
 */
class ReorderEventItems
{
    /**
     * @param  HasMany<Model, Event>  $relation
     * @param  list<int>  $orderedIds
     */
    public function handle(HasMany $relation, array $orderedIds): void
    {
        DB::transaction(function () use ($relation, $orderedIds): void {
            foreach ($orderedIds as $position => $id) {
                $relation->getQuery()->clone()->whereKey($id)->update(['sort_order' => $position]);
            }
        });
    }

    /**
     * Siguiente posición disponible al final de la lista.
     *
     * @param  HasMany<Model, Event>  $relation
     */
    public static function nextPosition(HasMany $relation): int
    {
        $max = $relation->getQuery()->clone()->max('sort_order');

        return $max === null ? 0 : ((int) $max) + 1;
    }
}
