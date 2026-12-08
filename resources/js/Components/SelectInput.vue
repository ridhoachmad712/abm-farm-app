<script setup>
import { computed } from 'vue';
import Field from './Field.vue';

defineOptions({ inheritAttrs: false });
const model = defineModel({ type: [String, Number, null] });
const props = defineProps({
    label: { type: String, default: null },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
    /** Array [{id|value, name|label}] atau objek {value: label} */
    options: { type: [Array, Object], default: () => [] },
    placeholder: { type: String, default: 'Pilih…' },
    allowEmpty: { type: Boolean, default: true },
});

const normalized = computed(() =>
    Array.isArray(props.options)
        ? props.options.map((o) => ({ value: o.value ?? o.id, label: o.label ?? o.name }))
        : Object.entries(props.options).map(([value, label]) => ({ value, label })),
);
</script>

<template>
    <Field :label="label" :error="error" :hint="hint" :required="required">
        <div class="relative">
            <select
                v-model="model"
                v-bind="$attrs"
                :required="required"
                class="h-12 w-full appearance-none rounded-xl border bg-white pr-10 pl-3 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/40"
                :class="[error ? 'border-red-400' : 'border-stone-300', model === null || model === '' ? 'text-stone-400' : 'text-stone-900']"
            >
                <option :value="null" :disabled="!allowEmpty">{{ placeholder }}</option>
                <option v-for="o in normalized" :key="o.value" :value="o.value" class="text-stone-900">{{ o.label }}</option>
            </select>
            <svg class="pointer-events-none absolute top-1/2 right-3 size-5 -translate-y-1/2 text-stone-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </div>
    </Field>
</template>
