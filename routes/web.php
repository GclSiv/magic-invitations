<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas
|--------------------------------------------------------------------------
|
| Rutas accesibles sin autenticación. La autenticación vive en
| routes/auth.php y el área administrativa en routes/admin.php, ambas
| registradas aquí para conservar el grupo de middleware web.
|
*/

Route::get('/', HomeController::class)->name('home');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
