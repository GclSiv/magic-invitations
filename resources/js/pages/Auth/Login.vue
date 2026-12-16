<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, useTemplateRef } from 'vue';
import StatusMessage from '@/components/shared/StatusMessage.vue';
import FormInput from '@/components/ui/FormInput.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PrimaryButton from '@/components/ui/PrimaryButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const page = usePage();
const status = computed(() => page.flash.status);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const emailInput = useTemplateRef<InstanceType<typeof FormInput>>('emailInput');
const passwordInput = useTemplateRef<InstanceType<typeof PasswordInput>>('passwordInput');

function submit(): void {
    if (form.processing) {
        return;
    }

    form.post('/login', {
        onError: async (errors) => {
            form.reset('password');
            await nextTick();

            if (errors.email) {
                emailInput.value?.focus();
            } else {
                passwordInput.value?.focus();
            }
        },
    });
}
</script>

<template>
    <Head title="Iniciar sesión" />

    <AuthLayout title="Acceso administrativo" description="Ingresa con tu cuenta para administrar la plataforma.">
        <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
            <StatusMessage :message="status" />

            <FormInput
                id="email"
                ref="emailInput"
                v-model="form.email"
                type="email"
                label="Correo electrónico"
                autocomplete="username"
                inputmode="email"
                :error="form.errors.email"
                required
            />

            <PasswordInput
                id="password"
                ref="passwordInput"
                v-model="form.password"
                label="Contraseña"
                autocomplete="current-password"
                :error="form.errors.password"
                required
            />

            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <label for="remember" class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-sm text-forest-900">
                    <input
                        id="remember"
                        v-model="form.remember"
                        type="checkbox"
                        name="remember"
                        class="size-5 cursor-pointer rounded accent-forest-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700"
                    />
                    Recordar sesión
                </label>

                <Link
                    href="/forgot-password"
                    class="inline-flex min-h-11 items-center rounded text-sm font-semibold text-forest-700 underline decoration-gold-500 decoration-2 underline-offset-4 transition-colors hover:text-forest-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700"
                >
                    ¿Olvidaste tu contraseña?
                </Link>
            </div>

            <PrimaryButton type="submit" :processing="form.processing" processing-label="Iniciando sesión…">
                Iniciar sesión
            </PrimaryButton>
        </form>
    </AuthLayout>
</template>
