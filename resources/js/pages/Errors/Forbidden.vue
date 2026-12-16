<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
import LogoutButton from '@/components/shared/LogoutButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{
    isAuthenticated: boolean;
}>();
</script>

<template>
    <Head title="Acceso restringido" />

    <AuthLayout
        title="Acceso restringido"
        description="Tu cuenta no tiene permisos para entrar a esta sección."
    >
        <div class="flex flex-col gap-6">
            <div class="flex items-start gap-3 rounded-xl border border-gold-600/40 bg-gold-300/20 px-4 py-3 text-sm text-forest-900">
                <ShieldAlert class="mt-0.5 size-5 shrink-0 text-gold-600" aria-hidden="true" />
                <p>Si crees que se trata de un error, contacta a la persona que administra la plataforma.</p>
            </div>

            <div class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
                <LogoutButton v-if="isAuthenticated" variant="dark" />
                <Link
                    href="/"
                    class="inline-flex min-h-11 items-center justify-center rounded text-sm font-semibold text-forest-700 underline decoration-gold-500 decoration-2 underline-offset-4 hover:text-forest-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700"
                >
                    Ir a la página de inicio
                </Link>
            </div>
        </div>
    </AuthLayout>
</template>
