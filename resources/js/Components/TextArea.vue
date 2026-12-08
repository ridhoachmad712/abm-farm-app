<script setup>
import Field from './Field.vue';

defineOptions({ inheritAttrs: false });
const model = defineModel({ type: [String, null] });
defineProps({
    label: { type: String, default: null },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
    rows: { type: Number, default: 3 },
});
</script>

<template>
    <Field :label="label" :error="error" :hint="hint" :required="required">
        <textarea
            v-model="model"
            v-bind="$attrs"
            :rows="rows"
            :required="required"
            :aria-invalid="!!error"
            class="w-full rounded-xl border bg-white px-4 py-3 outline-none placeholder:text-stone-500 focus:border-brand-700 focus:ring-2 focus:ring-brand-700/40"
            :class="error ? 'border-red-600' : 'border-stone-300'"
        />
    </Field>
</template>
