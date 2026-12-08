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
            class="w-full rounded-xl border bg-white px-3 py-2.5 outline-none placeholder:text-stone-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/40"
            :class="error ? 'border-red-400' : 'border-stone-300'"
        />
    </Field>
</template>
