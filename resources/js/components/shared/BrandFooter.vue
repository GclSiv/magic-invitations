<script setup lang="ts">
import { Heart } from '@lucide/vue';

/**
 * Pie de página corporativo: CarbaFix como empresa desarrolladora
 * de Magic Invitations. Sin posición fija: el layout lo empuja al
 * final de la pantalla cuando hay poco contenido.
 *
 * La variante `admin` sigue la barra inferior de D01 y toma sus colores
 * del tema administrativo (claro u oscuro).
 */
withDefaults(
    defineProps<{
        variant?: 'dark' | 'light' | 'admin';
    }>(),
    {
        variant: 'dark',
    },
);

const currentYear = new Date().getFullYear();
</script>

<template>
    <footer
        v-if="variant === 'admin'"
        class="flex min-h-10 flex-wrap items-center justify-center gap-x-1.5 gap-y-0.5 border-t border-admin-border bg-admin-surface px-4 pt-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] text-center text-xs leading-snug text-admin-ink-muted"
    >
        <p class="inline-flex items-center gap-x-1.5">
            Desarrollado con
            <Heart class="size-3.5 animate-heartbeat fill-current text-admin-alert motion-reduce:animate-none" aria-hidden="true" />
            <span class="sr-only">amor</span>
            por <span class="font-semibold text-admin-ink">CarbaFix</span>
        </p>
        <span aria-hidden="true" class="hidden sm:inline">·</span>
        <p>&copy; {{ currentYear }} CarbaFix. Todos los derechos reservados.</p>
    </footer>

    <footer
        v-else
        :class="[
            'flex flex-col items-center gap-1 px-6 pt-6 pb-8 text-center text-xs leading-relaxed tracking-wide',
            variant === 'dark' ? 'text-ivory-200/85' : 'text-forest-800',
        ]"
    >
        <p class="inline-flex flex-wrap items-center justify-center gap-x-1.5">
            Desarrollado con
            <Heart
                :class="[
                    'size-3.5 animate-heartbeat fill-current motion-reduce:animate-none',
                    variant === 'dark' ? 'text-gold-400' : 'text-gold-600',
                ]"
                aria-hidden="true"
            />
            <span class="sr-only">amor</span>
            por
            <span :class="['font-semibold', variant === 'dark' ? 'text-ivory-50' : 'text-forest-950']">CarbaFix</span>
        </p>
        <p>&copy; {{ currentYear }} CarbaFix. Todos los derechos reservados.</p>
    </footer>
</template>
