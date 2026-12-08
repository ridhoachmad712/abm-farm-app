<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    options: { type: Array, required: true }, // [{ value, label, href }]
    current: { type: [String, null], default: '' },
});
</script>

<template>
    <div class="flex gap-2 overflow-x-auto px-3 pb-2 [scrollbar-width:none]">
        <Link
            v-for="o in options"
            :key="o.value"
            :href="o.href"
            preserve-state
            class="shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium"
            :class="(current ?? '') === o.value ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700'"
        >
            {{ o.label }}
        </Link>
    </div>
</template>
