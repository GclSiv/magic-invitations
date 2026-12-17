<?php

use App\Enums\Ability;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Events\DuplicateEventController;
use App\Http\Controllers\Admin\Events\EventCatalogController;
use App\Http\Controllers\Admin\Events\EventController;
use App\Http\Controllers\Admin\Events\EventGiftOptionController;
use App\Http\Controllers\Admin\Events\EventLifecycleController;
use App\Http\Controllers\Admin\Events\EventLocationController;
use App\Http\Controllers\Admin\Events\EventParticipantController;
use App\Http\Controllers\Admin\Events\EventReadinessController;
use App\Http\Controllers\Admin\Events\EventScheduleItemController;
use App\Http\Controllers\Admin\Events\EventSectionController;
use App\Http\Controllers\Admin\Events\EventSettingsController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\ShareAuthenticatedUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas administrativas
|--------------------------------------------------------------------------
|
| Toda ruta de este grupo exige sesión, cuenta activa y la capacidad
| "access-admin". auth.session cierra las sesiones cuya contraseña cambió.
|
*/

Route::middleware([
    'auth',
    'auth.session',
    EnsureAccountIsActive::class,
    ShareAuthenticatedUser::class,
    'can:'.Ability::AccessAdmin->value,
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        /*
        |----------------------------------------------------------------------
        | Eventos (EVENT-01)
        |----------------------------------------------------------------------
        |
        | Endpoints JSON autenticados por sesión web y CSRF para ADMIN-01.
        | Cada operación se autoriza con App\Policies\EventPolicy. Los
        | eventos se identifican por UUID y los registros hijos se
        | resuelven con scoped bindings dentro de su evento.
        |
        */
        Route::prefix('eventos')->name('events.')->group(function () {
            Route::get('/', [EventController::class, 'index'])->name('index');
            Route::post('/', [EventController::class, 'store'])->name('store');
            Route::get('catalogos', EventCatalogController::class)->name('catalog');

            Route::prefix('{event}')
                ->where(['event' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'])
                ->scopeBindings()
                ->group(function () {
                    Route::get('/', [EventController::class, 'show'])->name('show');
                    Route::patch('/', [EventController::class, 'update'])->name('update');
                    Route::post('archivar', [EventLifecycleController::class, 'archive'])->name('archive');
                    Route::post('restaurar', [EventLifecycleController::class, 'restore'])->name('restore');
                    Route::post('duplicar', DuplicateEventController::class)->name('duplicate');
                    Route::get('progreso', EventReadinessController::class)->name('readiness');

                    Route::patch('configuracion', [EventSettingsController::class, 'update'])->name('settings.update');

                    Route::put('secciones', [EventSectionController::class, 'update'])->name('sections.update');
                    Route::post('secciones/restablecer', [EventSectionController::class, 'reset'])->name('sections.reset');

                    $children = [
                        'ubicaciones' => ['locations', 'location', EventLocationController::class],
                        'participantes' => ['participants', 'participant', EventParticipantController::class],
                        'itinerario' => ['schedule-items', 'scheduleItem', EventScheduleItemController::class],
                        'regalos' => ['gift-options', 'giftOption', EventGiftOptionController::class],
                    ];

                    foreach ($children as $uri => [$name, $parameter, $controller]) {
                        Route::post($uri, [$controller, 'store'])->name("{$name}.store");
                        Route::put("{$uri}/orden", [$controller, 'reorder'])->name("{$name}.reorder");
                        Route::patch("{$uri}/{{$parameter}}", [$controller, 'update'])
                            ->whereNumber($parameter)
                            ->name("{$name}.update");
                        Route::delete("{$uri}/{{$parameter}}", [$controller, 'destroy'])
                            ->whereNumber($parameter)
                            ->name("{$name}.destroy");
                    }
                });
        });
    });
