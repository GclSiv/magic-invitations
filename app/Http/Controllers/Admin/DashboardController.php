<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Panel administrativo provisional.
 */
class DashboardController extends Controller
{
    /**
     * Muestra el panel. La autorización se aplica en la ruta.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard');
    }
}
