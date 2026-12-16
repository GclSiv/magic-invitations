/**
 * Props compartidas por HandleInertiaRequests en cada respuesta.
 *
 * Mantener esta lista mínima y sincronizada con el middleware:
 * todo lo que se comparte aquí es visible en el navegador.
 */
export interface AppSharedPageProps {
    appName: string;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: AppSharedPageProps;
    }
}
