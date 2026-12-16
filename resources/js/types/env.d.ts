/// <reference types="vite/client" />

/**
 * Variables VITE_* expuestas al navegador.
 *
 * Todo lo que empiece con VITE_ termina dentro del bundle público.
 * Nunca declarar aquí secretos, credenciales ni datos privados.
 */
interface ImportMetaEnv {
    readonly VITE_APP_NAME?: string;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}
