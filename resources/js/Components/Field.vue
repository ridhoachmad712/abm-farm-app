<script setup>
defineProps({
    label: { type: String, default: null },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
});
</script>

<template>
    <label class="block">
        <span v-if="label" class="mb-1.5 block text-sm font-semibold text-stone-700">
            {{ label }}<span v-if="required" class="text-red-700" aria-hidden="true"> *</span>
        </span>
        <slot />
        <span v-if="error" class="mt-1 block text-sm text-red-700">{{ error }}</span>
        <span v-else-if="hint" class="mt-1 block text-xs text-stone-600">{{ hint }}</span>
    </label>
</template>
