<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed, nextTick, useTemplateRef } from 'vue';
import StatusMessage from '@/components/shared/StatusMessage.vue';
import FormInput from '@/components/ui/FormInput.vue';
import PrimaryButton from '@/components/ui/PrimaryButton.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const page = usePage();
const status = computed(() => page.flash.status);

const form = useForm({
    email: '',
});

const emailInput = useTemplateRef<InstanceType<typeof FormInput>>('emailInput');

function submit(): void {
    if (form.processing) {
        return;
    }

    form.post('/forgot-password', {
        preserveScroll: true,
        onError: async () => {
            await nextTick();
            emailInput.value?.focus();
        },
    });
}
</script>

<template>
    <Head title="Recuperar contraseña" />

    <AuthLayout
        title="Recuperar contraseña"
        description="Escribe el correo de tu cuenta y te enviaremos un enlace para crear una contraseña nueva."
    >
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

            <PrimaryButton type="submit" :processing="form.processing" processing-label="Enviando enlace…">
                Enviar enlace
            </PrimaryButton>

            <Link
                href="/login"
                class="inline-flex min-h-11 items-center justify-center gap-2 self-center rounded text-sm font-semibold text-forest-700 underline decoration-gold-500 decoration-2 underline-offset-4 transition-colors hover:text-forest-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                Volver a iniciar sesión
            </Link>
        </form>
    </AuthLayout>
</template>
