<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({
    href: { type: String, default: null },
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    icon: { type: String, default: null },
});
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="flex min-h-14 items-center gap-3 px-4 py-3 transition-colors" :class="href && 'active:bg-stone-100'">
        <span v-if="icon" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-700">
            <Icon :name="icon" class="size-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate font-medium">{{ title }}</span>
            <span v-if="subtitle" class="block truncate text-sm text-stone-600">{{ subtitle }}</span>
            <slot name="below" />
        </span>
        <slot />
        <Icon v-if="href" name="chevron-right" class="size-5 shrink-0 text-stone-500" />
    </component>
</template>
