<script setup>
import Icon from './Icon.vue';

defineProps({ icon: { type: String, default: 'document' }, title: { type: String, required: true }, text: { type: String, default: null } });
</script>

<template>
    <div class="flex flex-col items-center gap-2 px-6 py-12 text-center">
        <span class="mb-1 flex size-14 items-center justify-center rounded-2xl bg-stone-200 text-stone-600">
            <Icon :name="icon" class="size-7" />
        </span>
        <p class="font-semibold text-stone-800">{{ title }}</p>
        <p v-if="text" class="text-sm text-stone-600">{{ text }}</p>
        <slot />
    </div>
</template>
