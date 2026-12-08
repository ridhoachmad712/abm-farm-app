<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    options: { type: Array, required: true }, // [{ value, label, href }]
    current: { type: [String, null], default: '' },
});
</script>

<template>
    <div class="flex gap-2 overflow-x-auto px-4 pb-3 [scrollbar-width:none]">
        <Link
            v-for="o in options"
            :key="o.value"
            :href="o.href"
            preserve-state
            class="flex h-11 shrink-0 items-center rounded-full px-4 text-sm font-semibold transition-colors"
            :class="(current ?? '') === o.value ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300 active:bg-stone-100'"
            :aria-current="(current ?? '') === o.value ? 'page' : undefined"
        >
            {{ o.label }}
        </Link>
    </div>
</template>
