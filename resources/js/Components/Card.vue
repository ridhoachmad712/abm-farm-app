<script setup>
defineProps({ title: { type: String, default: null }, padded: { type: Boolean, default: true } });
</script>

<template>
    <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
        <div v-if="title || $slots.action" class="flex items-center justify-between px-4 pt-4">
            <h2 class="text-sm font-semibold text-stone-500">{{ title }}</h2>
            <slot name="action" />
        </div>
        <div :class="padded ? 'p-4' : ''">
            <slot />
        </div>
    </section>
</template>
