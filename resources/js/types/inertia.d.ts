/**
 * Props compartidas por HandleInertiaRequests en cada respuesta.
 *
 * Mantener esta lista mínima y sincronizada con el middleware:
 * todo lo que se comparte aquí es visible en el navegador.
 */

/** Roles globales (App\Enums\UserRole). */
export type UserRoleValue = 'super_admin' | 'organizer' | 'collaborator' | 'receptionist';

/** Capacidades globales (App\Enums\Ability). */
export type AbilityName =
    | 'access-admin'
    | 'manage-platform'
    | 'manage-own-events'
    | 'collaborate-on-events'
    | 'validate-event-passes';

/** Campos permitidos del usuario autenticado (ShareAuthenticatedUser). */
export interface AuthenticatedUser {
    id: number;
    name: string;
    role: UserRoleValue;
    roleLabel: string;
}

export interface AuthProps {
    user: AuthenticatedUser;
    can: Record<AbilityName, boolean>;
}

export interface AppSharedPageProps {
    appName: string;
    /** Solo presente en el área administrativa. */
    auth?: AuthProps;
}

/** Datos flash de un solo uso (Inertia::flash). */
export interface AppFlashData {
    status?: string;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: AppSharedPageProps;
        flashDataType: AppFlashData;
    }
}
