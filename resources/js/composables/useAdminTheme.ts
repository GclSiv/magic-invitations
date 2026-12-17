import { usePreferredDark, useStorage } from '@vueuse/core';
import { computed, type ComputedRef, type Ref } from 'vue';
import type { AdminResolvedTheme, AdminThemePreference } from '@/types/admin';

/**
 * Tema visual del área administrativa: claro, oscuro o el del sistema.
 *
 * Solo se guarda la preferencia visual. El tema se aplica como atributo
 * del contenedor `.admin-shell`, por lo que login, recuperación de
 * contraseña, portada e invitaciones públicas no cambian nunca.
 */
export const ADMIN_THEME_STORAGE_KEY = 'magic-invitations:admin-theme';

const themePreferences: readonly AdminThemePreference[] = ['light', 'dark', 'system'];

let sharedState:
    | {
          preference: Ref<AdminThemePreference>;
          resolvedTheme: ComputedRef<AdminResolvedTheme>;
      }
    | undefined;

function isThemePreference(value: unknown): value is AdminThemePreference {
    return typeof value === 'string' && (themePreferences as readonly string[]).includes(value);
}

function createState(): NonNullable<typeof sharedState> {
    const storedPreference = useStorage<string>(ADMIN_THEME_STORAGE_KEY, 'system', undefined, {
        writeDefaults: false,
    });
    const prefersDark = usePreferredDark();

    const preference = computed<AdminThemePreference>({
        get: () => (isThemePreference(storedPreference.value) ? storedPreference.value : 'system'),
        set: (value) => {
            storedPreference.value = value;
        },
    });

    const resolvedTheme = computed<AdminResolvedTheme>(() => {
        if (preference.value === 'system') {
            return prefersDark.value ? 'dark' : 'light';
        }

        return preference.value;
    });

    return { preference, resolvedTheme };
}

export function useAdminTheme(): {
    preference: Ref<AdminThemePreference>;
    resolvedTheme: ComputedRef<AdminResolvedTheme>;
    setPreference: (value: AdminThemePreference) => void;
    cyclePreference: () => void;
} {
    sharedState ??= createState();

    const { preference, resolvedTheme } = sharedState;

    function setPreference(value: AdminThemePreference): void {
        preference.value = value;
    }

    function cyclePreference(): void {
        const index = themePreferences.indexOf(preference.value);
        const next = themePreferences[(index + 1) % themePreferences.length];

        if (next) {
            preference.value = next;
        }
    }

    return { preference, resolvedTheme, setPreference, cyclePreference };
}
