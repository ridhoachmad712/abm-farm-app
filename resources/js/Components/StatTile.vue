<script setup>
import Icon from './Icon.vue';

/**
 * Satu angka ringkas. Warna hanya dipakai bila angka itu memang menandai status
 * (tone="danger" untuk kondisi yang perlu ditindak).
 */
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: null },
    icon: { type: String, default: null },
    tone: { type: String, default: 'default' },
});
</script>

<template>
    <div class="surface p-4">
        <p class="flex items-center gap-1.5 text-sm font-medium text-stone-600">
            <Icon v-if="icon" :name="icon" class="size-4" :class="tone === 'danger' ? 'text-red-700' : 'text-stone-500'" />
            {{ label }}
        </p>
        <p class="mt-1 text-2xl font-bold tabular-nums" :class="tone === 'danger' ? 'text-red-700' : 'text-stone-900'">{{ value }}</p>
        <p v-if="hint" class="text-xs text-stone-600">{{ hint }}</p>
    </div>
</template>
