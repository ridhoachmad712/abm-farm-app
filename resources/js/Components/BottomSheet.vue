<script setup>
import { watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
});
const emit = defineEmits(['update:open']);
const close = () => emit('update:open', false);

watch(
    () => props.open,
    (v) => document.body.classList.toggle('overflow-hidden', v),
);
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
            <div v-if="open" class="fixed inset-0 z-50 bg-black/40" @click="close" />
        </Transition>
        <Transition enter-active-class="transition-transform duration-250 ease-out" enter-from-class="translate-y-full" leave-active-class="transition-transform duration-200 ease-in" leave-to-class="translate-y-full">
            <div
                v-if="open"
                class="pb-safe fixed inset-x-0 bottom-0 z-50 mx-auto flex max-h-[90dvh] max-w-lg flex-col rounded-t-3xl bg-white shadow-2xl"
                role="dialog"
                aria-modal="true"
            >
                <div class="flex items-center gap-2 px-4 pt-3 pb-2">
                    <div class="absolute top-2 left-1/2 h-1 w-10 -translate-x-1/2 rounded-full bg-stone-300" />
                    <h2 class="mt-2 flex-1 text-base font-semibold">{{ title }}</h2>
                    <button type="button" class="mt-2 flex size-9 items-center justify-center rounded-full text-stone-500 active:bg-stone-100" aria-label="Tutup" @click="close">
                        <Icon name="x" class="size-5" />
                    </button>
                </div>
                <div class="overflow-y-auto px-4 pb-4">
                    <slot />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
