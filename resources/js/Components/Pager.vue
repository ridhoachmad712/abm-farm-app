<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ paginator: { type: Object, required: true } });
</script>

<template>
    <div v-if="paginator.prev_page_url || paginator.next_page_url" class="flex items-center justify-between gap-3 px-1 py-2 text-sm">
        <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" preserve-scroll class="flex h-11 items-center rounded-full bg-white px-4 font-semibold ring-1 ring-stone-300 active:bg-stone-100">‹ Sebelumnya</Link>
        <span v-else />
        <span class="text-stone-600">Hal. {{ paginator.current_page }} / {{ paginator.last_page }}</span>
        <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" preserve-scroll class="flex h-11 items-center rounded-full bg-white px-4 font-semibold ring-1 ring-stone-300 active:bg-stone-100">Berikutnya ›</Link>
        <span v-else />
    </div>
</template>
