<script setup>
import { DrawerContent, DrawerDescription, DrawerHandle, DrawerOverlay, DrawerPortal, DrawerRoot, DrawerTitle } from 'vaul-vue';
import { X } from '@lucide/vue';

/**
 * Lembar bawah gaya aplikasi HP: bisa diseret ke bawah, ditutup dengan tombol Tutup atau tombol Escape.
 * API: v-model:open, title, description, dan slot isi.
 */
defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
const open = defineModel('open', { type: Boolean, default: false });
</script>

<template>
    <DrawerRoot v-model:open="open">
        <DrawerPortal>
            <DrawerOverlay class="fixed inset-0 z-50 bg-stone-950/50" />
            <DrawerContent class="pb-safe fixed inset-x-0 bottom-0 z-50 mx-auto flex max-h-[90dvh] max-w-lg flex-col rounded-t-2xl bg-white shadow-2xl">
                <DrawerHandle class="mt-2.5 !h-1.5 !w-12 !bg-stone-300" />
                <div class="flex items-center gap-2 px-4 pt-3 pb-2">
                    <div class="flex-1">
                        <DrawerTitle class="text-lg font-semibold">{{ title }}</DrawerTitle>
                        <DrawerDescription v-if="description" class="text-sm text-stone-600">{{ description }}</DrawerDescription>
                    </div>
                    <button
                        type="button"
                        class="flex size-11 items-center justify-center rounded-full bg-stone-100 text-stone-700 transition-colors active:bg-stone-200"
                        aria-label="Tutup"
                        @click="open = false"
                    >
                        <X class="size-5" aria-hidden="true" />
                    </button>
                </div>
                <div class="overflow-y-auto px-4 pb-5">
                    <slot />
                </div>
            </DrawerContent>
        </DrawerPortal>
    </DrawerRoot>
</template>
