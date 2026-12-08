<script setup>
import Icon from './Icon.vue';

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: null },
    icon: { type: String, default: null },
    tone: { type: String, default: 'default' },
});
</script>

<template>
    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
        <div class="flex items-center gap-2 text-xs font-medium text-stone-500">
            <Icon v-if="icon" :name="icon" class="size-4" />
            {{ label }}
        </div>
        <div class="mt-1 text-2xl font-bold tracking-tight" :class="{ 'text-red-600': tone === 'danger', 'text-emerald-700': tone === 'success' }">{{ value }}</div>
        <div v-if="hint" class="mt-0.5 text-xs text-stone-500">{{ hint }}</div>
    </div>
</template>
