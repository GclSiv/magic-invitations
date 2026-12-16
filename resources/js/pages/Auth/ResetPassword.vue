<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { nextTick, useTemplateRef } from 'vue';
import FormInput from '@/components/ui/FormInput.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PrimaryButton from '@/components/ui/PrimaryButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const emailInput = useTemplateRef<InstanceType<typeof FormInput>>('emailInput');
const passwordInput = useTemplateRef<InstanceType<typeof PasswordInput>>('passwordInput');

function submit(): void {
    if (form.processing) {
        return;
    }

    form.post('/reset-password', {
        onError: async (errors) => {
            form.reset('password', 'password_confirmation');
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
    <Head title="Restablecer contraseña" />

    <AuthLayout title="Nueva contraseña" description="Elige una contraseña nueva para tu cuenta.">
        <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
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

            <p v-if="form.errors.email" class="-mt-2 text-sm">
                <Link
                    href="/forgot-password"
                    class="inline-flex min-h-11 items-center rounded font-semibold text-forest-700 underline decoration-gold-500 decoration-2 underline-offset-4 hover:text-forest-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700"
                >
                    Solicitar un enlace nuevo
                </Link>
            </p>

            <PasswordInput
                id="password"
                ref="passwordInput"
                v-model="form.password"
                label="Contraseña nueva"
                autocomplete="new-password"
                hint="Mínimo 12 caracteres. Puedes usar una frase fácil de recordar."
                :error="form.errors.password"
                required
            />

            <PasswordInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirma la contraseña nueva"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
                required
            />

            <PrimaryButton type="submit" :processing="form.processing" processing-label="Guardando contraseña…">
                Restablecer contraseña
            </PrimaryButton>
        </form>
    </AuthLayout>
</template>
