<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Every shared prop is sent to the browser on every response. Only
     * share explicit, non-sensitive values here: never full models,
     * configuration arrays, secrets, or guest/minor personal data.
     * Keep resources/js/types/inertia.d.ts in sync with this list.
     *
     * The authenticated user is NOT shared here: the admin area adds a
     * minimal `auth` prop through App\Http\Middleware\ShareAuthenticatedUser,
     * so public pages never receive administrative data.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array{errors: mixed, appName: string}
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => (string) config('app.name'),
        ];
    }
}
