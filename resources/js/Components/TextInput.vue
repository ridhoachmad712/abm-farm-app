<script setup>
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: [String, Number, null] });
defineProps({
    label: { type: String, default: null },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
    prefix: { type: String, default: null },
    suffix: { type: String, default: null },
});
import Field from './Field.vue';
</script>

<template>
    <Field :label="label" :error="error" :hint="hint" :required="required">
        <div
            class="flex h-13 items-center rounded-xl border bg-white px-4 focus-within:ring-2 focus-within:ring-brand-700/40"
            :class="error ? 'border-red-600' : 'border-stone-300 focus-within:border-brand-700'"
        >
            <span v-if="prefix" class="mr-2 text-stone-600">{{ prefix }}</span>
            <input v-model="model" v-bind="$attrs" :required="required" :aria-invalid="!!error" class="h-full w-full min-w-0 bg-transparent outline-none placeholder:text-stone-500 read-only:text-stone-600" />
            <span v-if="suffix" class="ml-2 shrink-0 text-stone-600">{{ suffix }}</span>
        </div>
    </Field>
</template>
