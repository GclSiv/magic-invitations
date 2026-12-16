<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { computed, ref, useTemplateRef } from 'vue';
import FormError from '@/components/ui/FormError.vue';

/**
 * Campo de contraseña con botón accesible para mostrarla u ocultarla.
 *
 * No bloquea el pegado y respeta el autocompletado de los gestores
 * de contraseñas.
 */
const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        autocomplete: 'current-password' | 'new-password';
        error?: string;
        hint?: string;
        required?: boolean;
    }>(),
    {
        error: undefined,
        hint: undefined,
        required: false,
    },
);

const model = defineModel<string>({ required: true });
const input = useTemplateRef<HTMLInputElement>('input');
const isVisible = ref(false);

const errorId = computed(() => `${props.id}-error`);
const hintId = computed(() => `${props.id}-hint`);
const describedBy = computed(
    () => [props.hint ? hintId.value : null, props.error ? errorId.value : null].filter(Boolean).join(' ') || undefined,
);
const toggleLabel = computed(() => (isVisible.value ? 'Ocultar contraseña' : 'Mostrar contraseña'));

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="flex flex-col gap-2">
        <label :for="id" class="text-sm font-semibold text-forest-900">{{ label }}</label>
        <div class="relative">
            <input
                :id="id"
                ref="input"
                v-model="model"
                :type="isVisible ? 'text' : 'password'"
                :name="id"
                :autocomplete="autocomplete"
                :required="required"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedBy"
                autocapitalize="off"
                autocorrect="off"
                spellcheck="false"
                class="min-h-12 w-full rounded-xl border border-forest-900/25 bg-white py-3 pr-14 pl-4 text-base text-forest-950 shadow-sm transition-colors duration-200 hover:border-forest-700/60 focus-visible:border-forest-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700 aria-invalid:border-red-700"
            />
            <button
                type="button"
                :aria-label="toggleLabel"
                :title="toggleLabel"
                :aria-pressed="isVisible"
                :aria-controls="id"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-forest-800 transition-colors hover:text-forest-950 focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-forest-700"
                @click="isVisible = !isVisible"
            >
                <EyeOff v-if="isVisible" class="size-5" aria-hidden="true" />
                <Eye v-else class="size-5" aria-hidden="true" />
            </button>
        </div>
        <p v-if="hint" :id="hintId" class="text-sm text-forest-800/80">{{ hint }}</p>
        <FormError :id="errorId" :message="error" />
    </div>
</template>
