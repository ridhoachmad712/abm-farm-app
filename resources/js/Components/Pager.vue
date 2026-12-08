<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ paginator: { type: Object, required: true } });
</script>

<template>
    <div v-if="paginator.prev_page_url || paginator.next_page_url" class="flex items-center justify-between gap-3 px-1 py-2 text-sm">
        <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" preserve-scroll class="rounded-xl bg-white px-4 py-2 font-medium shadow-sm ring-1 ring-stone-200">‹ Sebelumnya</Link>
        <span v-else />
        <span class="text-stone-500">Hal. {{ paginator.current_page }} / {{ paginator.last_page }}</span>
        <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" preserve-scroll class="rounded-xl bg-white px-4 py-2 font-medium shadow-sm ring-1 ring-stone-200">Berikutnya ›</Link>
        <span v-else />
    </div>
</template>
