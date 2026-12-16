<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas
|--------------------------------------------------------------------------
|
| Rutas accesibles sin autenticación. Las futuras rutas administrativas
| deberán registrarse en un grupo separado con su propio prefijo y
| middleware de autenticación y autorización.
|
*/

Route::inertia('/', 'Public/Home')->name('home');
