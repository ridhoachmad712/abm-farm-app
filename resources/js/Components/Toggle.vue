<script setup>
const model = defineModel({ type: Boolean, default: false });
defineProps({ label: { type: String, required: true }, hint: { type: String, default: null } });
</script>

<template>
    <button type="button" class="flex w-full items-center justify-between gap-3 rounded-xl border border-stone-300 bg-white px-4 py-3.5 text-left active:bg-stone-50" role="switch" :aria-checked="model" @click="model = !model">
        <span>
            <span class="block font-medium">{{ label }}</span>
            <span v-if="hint" class="block text-xs text-stone-600">{{ hint }}</span>
        </span>
        <span class="relative h-7 w-12 shrink-0 rounded-full transition-colors" :class="model ? 'bg-emerald-700' : 'bg-stone-400'">
            <span class="absolute top-0.5 size-6 rounded-full bg-white shadow transition-all" :class="model ? 'left-[1.375rem]' : 'left-0.5'" />
        </span>
    </button>
</template>
