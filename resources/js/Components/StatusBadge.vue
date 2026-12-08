<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: null },
});

const styles = {
    draft: 'bg-amber-100 text-amber-900',
    diposting: 'bg-emerald-100 text-emerald-900',
    dibatalkan: 'bg-red-100 text-red-800',
    aktif: 'bg-emerald-100 text-emerald-900',
    selesai: 'bg-stone-200 text-stone-800',
    habis: 'bg-stone-200 text-stone-700',
    nonaktif: 'bg-stone-200 text-stone-700',
    success: 'bg-emerald-100 text-emerald-900',
    danger: 'bg-red-100 text-red-800',
    warning: 'bg-amber-100 text-amber-900',
    gray: 'bg-stone-200 text-stone-800',
};
const cls = computed(() => styles[props.status] ?? styles.gray);
const text = computed(() => props.label ?? props.status.charAt(0).toUpperCase() + props.status.slice(1));
</script>

<template>
    <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="cls">{{ text }}</span>
</template>
