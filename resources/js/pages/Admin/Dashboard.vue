<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { CalendarHeart } from '@lucide/vue';
import { computed } from 'vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import { useAdminNavigation } from '@/composables/useAdminNavigation';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { AdminBreadcrumb } from '@/types/admin';

/**
 * Panel provisional (ADMIN-01A).
 *
 * Solo muestra datos reales de la sesión y de la navegación. Las
 * estadísticas, el próximo evento y la actividad llegarán con ADMIN-01B.
 */
const page = usePage();
const user = computed(() => page.props.auth?.user);
const { groups } = useAdminNavigation();

const breadcrumbs: AdminBreadcrumb[] = [{ label: 'Inicio', href: '/admin' }, { label: 'Dashboard' }];

const modules = computed(() => groups.value.flatMap((group) => group.items));
const availableModules = computed(() => modules.value.filter((item) => item.availability === 'available'));
const upcomingCount = computed(() => modules.value.length - availableModules.value.length);
</script>

<template>
    <Head title="Panel administrativo" />

    <AdminLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-5 lg:gap-6">
            <AdminPageHeader
                :title="user ? `Hola, ${user.name}` : 'Panel administrativo'"
                description="Todo listo para crear momentos inolvidables."
            >
                <span
                    v-if="user"
                    class="inline-flex max-w-full items-center rounded-full bg-admin-role px-3 py-1 text-xs font-semibold text-admin-role-ink"
                >
                    <span class="truncate">{{ user.roleLabel }}</span>
                </span>
            </AdminPageHeader>

            <div class="grid gap-5 lg:grid-cols-[1.55fr_1fr] lg:gap-5">
                <section
                    aria-labelledby="titulo-resumen"
                    class="flex flex-col items-center justify-center rounded-admin-card border border-admin-border bg-admin-surface px-6 py-10 text-center shadow-admin-card sm:px-10 lg:min-h-[320px] lg:py-12"
                >
                    <span
                        aria-hidden="true"
                        class="flex size-16 items-center justify-center rounded-full border border-admin-accent text-admin-label md:size-[76px]"
                    >
                        <CalendarHeart class="size-7" />
                    </span>
                    <h2 id="titulo-resumen" class="mt-5 font-display text-[26px] leading-tight font-semibold text-balance md:text-[30px]">
                        Tu panel se está preparando
                    </h2>
                    <p class="mt-2 max-w-[460px] text-sm leading-relaxed text-admin-ink-muted md:text-[15px]">
                        Aquí verás el próximo evento, el avance de su configuración, las confirmaciones y la actividad
                        reciente en cuanto el panel dinámico esté disponible.
                    </p>
                </section>

                <section
                    aria-labelledby="titulo-modulos"
                    class="flex flex-col rounded-admin-card border border-admin-border bg-admin-surface p-5 shadow-admin-card md:p-[22px]"
                >
                    <h2 id="titulo-modulos" class="text-[11px] font-semibold tracking-[0.14em] text-admin-label uppercase">
                        Módulos de tu cuenta
                    </h2>

                    <dl class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-[10px] border border-admin-border px-3 py-2.5">
                            <dt class="text-xs text-admin-ink-muted">Disponibles</dt>
                            <dd class="font-display text-[30px] leading-none font-semibold lining-nums text-admin-success">
                                {{ availableModules.length }}
                            </dd>
                        </div>
                        <div class="rounded-[10px] border border-admin-border px-3 py-2.5">
                            <dt class="text-xs text-admin-ink-muted">Próximamente</dt>
                            <dd class="font-display text-[30px] leading-none font-semibold lining-nums">{{ upcomingCount }}</dd>
                        </div>
                    </dl>

                    <ul class="mt-4 flex flex-col text-sm">
                        <li
                            v-for="item in availableModules"
                            :key="item.id"
                            class="flex items-center gap-3 border-b border-admin-divider py-3 last:border-b-0"
                        >
                            <component :is="item.icon" class="size-4.5 shrink-0 text-admin-success" aria-hidden="true" />
                            <span class="flex-1">{{ item.label }}</span>
                            <span class="text-xs text-admin-ink-subtle">Disponible</span>
                        </li>
                    </ul>

                    <p class="mt-auto border-t border-admin-divider pt-3 text-xs leading-relaxed text-admin-ink-muted">
                        Los módulos marcados como «Próximamente» se activarán en las siguientes fases. La lista
                        respeta los permisos de tu rol.
                    </p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
