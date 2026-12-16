<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandFooter from '@/components/shared/BrandFooter.vue';
import EnvelopeEmblem from '@/components/shared/EnvelopeEmblem.vue';

/**
 * Layout de las pantallas de acceso y recuperación.
 *
 * Móvil: emblema compacto sobre la tarjeta. Escritorio: panel de marca
 * a la izquierda y tarjeta del formulario a la derecha.
 */
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="relative isolate flex min-h-dvh flex-col overflow-x-hidden">
        <a
            href="#contenido"
            class="absolute top-4 left-4 z-50 -translate-y-[200%] rounded-full bg-ivory-100 px-4 py-2 text-sm font-medium text-forest-900 transition-transform focus:translate-y-0"
        >
            Saltar al contenido
        </a>

        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div
                class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,var(--color-forest-800)_0%,var(--color-forest-900)_45%,var(--color-forest-950)_100%)]"
            />
            <div
                class="absolute top-1/4 left-1/4 size-[32rem] max-w-[110vw] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gold-500/10 blur-3xl animate-shimmer"
            />
        </div>

        <div
            class="mx-auto flex w-full max-w-6xl flex-1 flex-col items-center justify-center gap-8 px-4 py-8 sm:px-6 sm:py-12 lg:flex-row lg:gap-16 lg:px-10"
        >
            <header class="flex flex-col items-center gap-4 text-center lg:flex-1 lg:items-start lg:text-left">
                <Link
                    href="/"
                    class="flex flex-col items-center gap-3 rounded-2xl lg:items-start"
                    aria-label="Magic Invitations, ir al inicio"
                >
                    <div class="w-24 animate-fade-up sm:w-28 lg:w-64">
                        <EnvelopeEmblem />
                    </div>
                    <span class="font-display text-3xl font-semibold text-ivory-50 sm:text-4xl lg:text-5xl">
                        Magic <span class="text-gold-400 italic">Invitations</span>
                    </span>
                </Link>
                <p class="hidden max-w-sm text-base text-ivory-200/85 lg:block">
                    Área administrativa para preparar y cuidar cada celebración.
                </p>
            </header>

            <main
                id="contenido"
                tabindex="-1"
                class="w-full max-w-md animate-fade-up [animation-delay:120ms] focus:outline-none lg:flex-1"
            >
                <section
                    aria-labelledby="titulo-formulario"
                    class="rounded-3xl bg-ivory-50 px-5 py-7 text-forest-900 shadow-2xl shadow-forest-950/50 ring-1 ring-gold-500/30 sm:px-9 sm:py-10"
                >
                    <div class="mb-7 flex flex-col gap-2">
                        <div aria-hidden="true" class="flex w-16 items-center gap-2 text-gold-600">
                            <span class="h-px flex-1 bg-gold-500/70" />
                            <span class="size-1.5 rotate-45 bg-gold-500" />
                        </div>
                        <h1 id="titulo-formulario" class="font-display text-3xl leading-tight font-semibold text-forest-950 sm:text-4xl">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-base text-forest-800">{{ description }}</p>
                    </div>

                    <slot />
                </section>
            </main>
        </div>

        <BrandFooter variant="dark" />
    </div>
</template>
