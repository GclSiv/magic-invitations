<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandFooter from '@/components/shared/BrandFooter.vue';
import LogoutButton from '@/components/shared/LogoutButton.vue';

/**
 * Layout del área administrativa provisional.
 */
const page = usePage();
const user = computed(() => page.props.auth?.user);
</script>

<template>
    <div class="flex min-h-dvh flex-col overflow-x-hidden bg-ivory-100 text-forest-900">
        <a
            href="#contenido"
            class="absolute top-4 left-4 z-50 -translate-y-[200%] rounded-full bg-ivory-50 px-4 py-2 text-sm font-medium text-forest-900 transition-transform focus:translate-y-0"
        >
            Saltar al contenido
        </a>

        <header class="border-b border-gold-500/40 bg-forest-900 text-ivory-50">
            <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span
                        aria-hidden="true"
                        class="flex size-10 items-center justify-center rounded-full bg-gold-500 font-display text-xl font-semibold text-forest-950 italic ring-2 ring-gold-300/60"
                    >
                        M
                    </span>
                    <div class="flex flex-col leading-tight">
                        <span class="font-display text-xl font-semibold">
                            Magic <span class="text-gold-400 italic">Invitations</span>
                        </span>
                        <span class="text-xs tracking-[0.2em] text-ivory-200/85 uppercase">Administración</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <p v-if="user" class="flex flex-col text-right text-sm leading-tight">
                        <span class="font-semibold">{{ user.name }}</span>
                        <span class="text-gold-300">{{ user.roleLabel }}</span>
                    </p>
                    <LogoutButton variant="light" />
                </div>
            </div>
        </header>

        <main id="contenido" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 focus:outline-none sm:px-6 sm:py-12">
            <slot />
        </main>

        <BrandFooter variant="light" />
    </div>
</template>
