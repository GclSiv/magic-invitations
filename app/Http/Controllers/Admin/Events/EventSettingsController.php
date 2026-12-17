<?php

namespace App\Http\Controllers\Admin\Events;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Events\UpdateEventSettingsRequest;
use App\Http\Resources\EventSettingsResource;
use App\Models\Event;

/**
 * Textos y opciones funcionales del evento (relación uno a uno).
 */
class EventSettingsController extends Controller
{
    /**
     * Actualización parcial. Si la configuración no existiera (evento
     * previo a esta fase), se crea con los valores predeterminados.
     */
    public function update(UpdateEventSettingsRequest $request, Event $event): EventSettingsResource
    {
        $settings = $event->settings()->firstOrCreate();
        $settings->update($request->validated());

        return EventSettingsResource::make($settings);
    }
}
