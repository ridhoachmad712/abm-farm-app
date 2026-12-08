<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: null },
});

const styles = {
    draft: 'bg-amber-100 text-amber-800',
    diposting: 'bg-emerald-100 text-emerald-800',
    dibatalkan: 'bg-red-100 text-red-700',
    aktif: 'bg-emerald-100 text-emerald-800',
    selesai: 'bg-stone-200 text-stone-700',
    habis: 'bg-stone-200 text-stone-600',
    nonaktif: 'bg-stone-200 text-stone-600',
    success: 'bg-emerald-100 text-emerald-800',
    danger: 'bg-red-100 text-red-700',
    warning: 'bg-amber-100 text-amber-800',
    gray: 'bg-stone-200 text-stone-700',
};
const cls = computed(() => styles[props.status] ?? styles.gray);
const text = computed(() => props.label ?? props.status.charAt(0).toUpperCase() + props.status.slice(1));
</script>

<template>
    <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="cls">{{ text }}</span>
</template>
