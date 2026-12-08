<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, default: null },
    type: { type: String, default: 'button' },
    variant: { type: String, default: 'primary' },
    block: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
});

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition-colors disabled:opacity-50',
    props.size === 'sm' ? 'h-11 px-4 text-sm' : 'h-13 px-5 text-base',
    props.block && 'w-full',
    {
        primary: 'bg-brand-700 text-white active:bg-brand-800',
        secondary: 'bg-white text-stone-800 ring-1 ring-stone-300 active:bg-stone-100',
        danger: 'bg-red-700 text-white active:bg-red-800',
        'danger-soft': 'bg-red-50 text-red-700 ring-1 ring-red-200 active:bg-red-100',
        success: 'bg-emerald-700 text-white active:bg-emerald-800',
        ghost: 'text-stone-700 active:bg-stone-200',
    }[props.variant],
]);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :class="classes" :disabled="disabled || loading" :aria-busy="loading">
        <svg v-if="loading" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        <slot />
    </button>
</template>
