<?php

use App\Enums\Ability;
use App\Http\Controllers\Admin\DashboardController;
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
    });
