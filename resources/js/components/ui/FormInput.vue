<script setup lang="ts">
import { computed, useTemplateRef } from 'vue';
import FormError from '@/components/ui/FormError.vue';

/**
 * Campo de texto con etiqueta visible, ayuda y error asociados.
 */
const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        type?: 'text' | 'email';
        autocomplete?: string;
        inputmode?: 'text' | 'email';
        error?: string;
        hint?: string;
        required?: boolean;
        readonly?: boolean;
    }>(),
    {
        type: 'text',
        autocomplete: 'off',
        inputmode: undefined,
        error: undefined,
        hint: undefined,
        required: false,
        readonly: false,
    },
);

const model = defineModel<string>({ required: true });
const input = useTemplateRef<HTMLInputElement>('input');

const errorId = computed(() => `${props.id}-error`);
const hintId = computed(() => `${props.id}-hint`);
const describedBy = computed(
    () => [props.hint ? hintId.value : null, props.error ? errorId.value : null].filter(Boolean).join(' ') || undefined,
);

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="flex flex-col gap-2">
        <label :for="id" class="text-sm font-semibold text-forest-900">{{ label }}</label>
        <input
            :id="id"
            ref="input"
            v-model="model"
            :type="type"
            :name="id"
            :autocomplete="autocomplete"
            :inputmode="inputmode"
            :required="required"
            :readonly="readonly"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            autocapitalize="off"
            spellcheck="false"
            class="min-h-12 w-full rounded-xl border border-forest-900/25 bg-white px-4 py-3 text-base text-forest-950 shadow-sm transition-colors duration-200 placeholder:text-forest-900/45 read-only:bg-ivory-100 hover:border-forest-700/60 focus-visible:border-forest-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700 aria-invalid:border-red-700"
        />
        <p v-if="hint" :id="hintId" class="text-sm text-forest-800/80">{{ hint }}</p>
        <FormError :id="errorId" :message="error" />
    </div>
</template>
