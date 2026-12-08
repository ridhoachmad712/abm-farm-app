<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    back: { type: String, default: null },
});
</script>

<template>
    <header class="pt-safe sticky top-0 z-30 border-b border-stone-200/70 bg-white/95 backdrop-blur">
        <div class="flex min-h-14 items-center gap-2 px-3 py-2">
            <Link v-if="back" :href="back" class="-ml-1 flex size-10 items-center justify-center rounded-full text-stone-700 active:bg-stone-100" aria-label="Kembali">
                <Icon name="chevron-left" class="size-6" />
            </Link>
            <div class="min-w-0 flex-1" :class="{ 'pl-1': !back }">
                <h1 class="truncate text-lg font-semibold leading-tight">{{ title }}</h1>
                <p v-if="subtitle" class="truncate text-xs text-stone-500">{{ subtitle }}</p>
            </div>
            <div class="flex items-center gap-1">
                <slot name="actions" />
            </div>
        </div>
        <slot name="below" />
    </header>
</template>
