<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, LogOut } from '@lucide/vue';

/**
 * Cierra la sesión mediante POST (nunca GET), con protección CSRF.
 */
withDefaults(
    defineProps<{
        variant?: 'light' | 'dark';
    }>(),
    {
        variant: 'light',
    },
);

const form = useForm({});

function signOut(): void {
    if (form.processing) {
        return;
    }

    form.post('/logout');
}
</script>

<template>
    <form @submit.prevent="signOut">
        <button
            type="submit"
            :disabled="form.processing"
            :aria-busy="form.processing"
            :class="[
                'inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-5 py-2 text-sm font-semibold transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-3 disabled:cursor-wait disabled:opacity-80',
                variant === 'light'
                    ? 'border border-gold-400/60 text-ivory-50 hover:bg-ivory-50/10 focus-visible:outline-gold-400'
                    : 'border border-forest-900/30 text-forest-900 hover:bg-forest-900/5 focus-visible:outline-forest-700',
            ]"
        >
            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
            <LogOut v-else class="size-4" aria-hidden="true" />
            {{ form.processing ? 'Cerrando sesión…' : 'Cerrar sesión' }}
        </button>
    </form>
</template>
