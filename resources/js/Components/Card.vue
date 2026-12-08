<script setup>
defineProps({ title: { type: String, default: null }, padded: { type: Boolean, default: true } });
</script>

<template>
    <section class="surface overflow-hidden">
        <div v-if="title || $slots.action" class="flex items-center justify-between px-4 pt-4">
            <h2 class="text-base font-semibold text-stone-900">{{ title }}</h2>
            <slot name="action" />
        </div>
        <div :class="padded ? 'p-4' : 'pt-1'">
            <slot />
        </div>
    </section>
</template>
