<script setup>
import Icon from './Icon.vue';

defineProps({ icon: { type: String, default: 'document' }, title: { type: String, required: true }, text: { type: String, default: null } });
</script>

<template>
    <div class="flex flex-col items-center gap-2 px-6 py-12 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-stone-200/70 text-stone-500">
            <Icon :name="icon" class="size-7" />
        </span>
        <p class="font-semibold text-stone-700">{{ title }}</p>
        <p v-if="text" class="text-sm text-stone-500">{{ text }}</p>
        <slot />
    </div>
</template>
