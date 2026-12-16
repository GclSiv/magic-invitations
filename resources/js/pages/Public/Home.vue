<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import EnvelopeEmblem from '@/components/shared/EnvelopeEmblem.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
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
