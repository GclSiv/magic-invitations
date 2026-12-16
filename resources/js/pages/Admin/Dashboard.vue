<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { LayoutGrid, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

const page = usePage();
const auth = computed(() => page.props.auth);
</script>

<template>
    <Head title="Panel administrativo" />

    <AdminLayout>
        <div class="flex flex-col gap-8">
            <section
                aria-labelledby="titulo-bienvenida"
                class="animate-fade-up rounded-3xl bg-forest-900 px-6 py-8 text-ivory-50 shadow-xl ring-1 ring-gold-500/30 sm:px-10 sm:py-10"
            >
                <p class="inline-flex items-center gap-2 text-xs font-medium tracking-[0.3em] text-gold-400 uppercase">
                    <Sparkles class="size-4" aria-hidden="true" />
                    Panel administrativo
                </p>
                <h1 id="titulo-bienvenida" class="mt-3 font-display text-4xl leading-tight font-semibold text-balance sm:text-5xl">
                    Hola, {{ auth?.user.name }}
                </h1>
                <p class="mt-3 max-w-2xl text-base text-ivory-100/90">
                    Te damos la bienvenida a Magic Invitations. Has iniciado sesión como
                    <strong class="font-semibold text-gold-300">{{ auth?.user.roleLabel }}</strong>.
                </p>
            </section>

            <section aria-labelledby="titulo-modulos" class="animate-fade-up [animation-delay:120ms]">
                <h2 id="titulo-modulos" class="font-display text-2xl font-semibold text-forest-950">Módulos</h2>
                <div
                    class="mt-4 flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-forest-900/20 bg-ivory-50 px-6 py-12 text-center"
                >
                    <LayoutGrid class="size-8 text-gold-600" aria-hidden="true" />
                    <p class="max-w-md text-base text-forest-800">
                        Aquí aparecerán los módulos de administración a medida que estén disponibles.
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
