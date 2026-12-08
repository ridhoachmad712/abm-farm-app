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
    <header class="pt-safe sticky top-0 z-30 border-b border-stone-200 bg-stone-100">
        <div class="flex min-h-18 items-center gap-3 px-4 pt-4 pb-3">
            <Link
                v-if="back"
                :href="back"
                class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-stone-700 ring-1 ring-stone-200 transition-colors active:bg-stone-100"
                aria-label="Kembali"
            >
                <Icon name="chevron-left" class="size-5" :stroke-width="2.5" />
            </Link>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-xl leading-tight font-bold">{{ title }}</h1>
                <p v-if="subtitle" class="truncate text-sm text-stone-600">{{ subtitle }}</p>
            </div>
            <div class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
        <slot name="below" />
    </header>
</template>
