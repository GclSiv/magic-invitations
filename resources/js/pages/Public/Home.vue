<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { LayoutDashboard, Sparkles, UserRound } from '@lucide/vue';
import EnvelopeEmblem from '@/components/shared/EnvelopeEmblem.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    /** Indicador mínimo: la sesión actual puede entrar al panel. */
    canAccessAdmin: boolean;
}>();
</script>

<template>
    <Head title="Inicio">
        <meta
            head-key="description"
            name="description"
            content="Magic Invitations: invitaciones digitales para celebrar momentos que permanecen para siempre."
        />
    </Head>

    <PublicLayout>
        <template #header>
            <nav aria-label="Acceso administrativo">
                <Link
                    :href="canAccessAdmin ? '/admin' : '/login'"
                    class="inline-flex min-h-11 items-center gap-2 rounded-full border border-gold-400/70 bg-transparent px-4 py-2 text-sm font-medium text-ivory-50 transition duration-300 ease-out hover:border-gold-300 hover:bg-gold-500/15 hover:text-gold-300 hover:shadow-[0_0_24px_-6px_var(--color-gold-500)] focus-visible:outline-gold-400 active:translate-y-px sm:px-5"
                >
                    <LayoutDashboard v-if="canAccessAdmin" class="size-4" aria-hidden="true" />
                    <UserRound v-else class="size-4" aria-hidden="true" />
                    {{ canAccessAdmin ? 'Mi panel' : 'Iniciar sesión' }}
                </Link>
            </nav>
        </template>

        <section
            aria-labelledby="titulo-principal"
            class="mx-auto flex w-full max-w-5xl flex-1 flex-col items-center justify-center gap-10 px-6 py-14 text-center sm:py-20 lg:flex-row-reverse lg:gap-16 lg:text-left"
        >
            <div class="flex justify-center lg:flex-1 animate-fade-up [animation-delay:150ms]">
                <EnvelopeEmblem />
            </div>

            <div class="flex max-w-xl flex-col items-center gap-6 lg:flex-1 lg:items-start">
                <p
                    class="inline-flex items-center gap-2 text-xs font-medium tracking-[0.3em] text-gold-400 uppercase animate-fade-up"
                >
                    <Sparkles class="size-4" aria-hidden="true" />
                    Invitaciones digitales
                </p>

                <h1
                    id="titulo-principal"
                    class="font-display text-5xl leading-none font-semibold text-balance text-ivory-50 animate-fade-up [animation-delay:100ms] sm:text-6xl lg:text-7xl"
                >
                    Magic
                    <span class="block text-gold-400 italic">Invitations</span>
                </h1>

                <div aria-hidden="true" class="flex w-40 items-center gap-3 text-gold-500 animate-fade-up [animation-delay:200ms]">
                    <span class="h-px flex-1 bg-linear-to-r from-transparent to-gold-500/70" />
                    <span class="size-1.5 rotate-45 bg-gold-500" />
                    <span class="h-px flex-1 bg-linear-to-l from-transparent to-gold-500/70" />
                </div>

                <p
                    class="font-display text-2xl leading-snug text-pretty text-ivory-100 italic animate-fade-up [animation-delay:300ms] sm:text-3xl"
                >
                    Creamos momentos que permanecen para siempre.
                </p>
            </div>
        </section>
    </PublicLayout>
</template>
