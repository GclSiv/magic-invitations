<script setup lang="ts">
const currentYear = new Date().getFullYear();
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
                class="absolute top-1/3 left-1/2 size-[36rem] max-w-[120vw] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gold-500/10 blur-3xl animate-shimmer"
            />
        </div>

        <main id="contenido" tabindex="-1" class="flex flex-1 flex-col focus:outline-none">
            <slot />
        </main>

        <footer class="px-6 pb-8 text-center text-xs tracking-wide text-ivory-200/70">
            <p>&copy; {{ currentYear }} Magic Invitations</p>
        </footer>
    </div>
</template>
