<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { qty, rp } from '../../lib/format';

defineProps({ items: Array, total_value: Number });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Stok pakan" />
    <PageHeader title="Stok pakan" :subtitle="total_value !== null ? `Nilai persediaan ${rp(total_value)} (FIFO)` : null" />

    <div class="flex flex-col gap-4 p-4">
        <nav v-if="can['lihat-pemakaian'] || can['lihat-penerimaan']" class="grid grid-cols-2 gap-3" aria-label="Dokumen pakan">
            <Link v-if="can['lihat-pemakaian']" href="/pemakaian" class="surface flex min-h-14 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-50">
                <Icon name="upload" class="size-5 text-stone-700" />
                <span class="font-semibold">Pemakaian</span>
            </Link>
            <Link v-if="can['lihat-penerimaan']" href="/penerimaan" class="surface flex min-h-14 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-50">
                <Icon name="inbox" class="size-5 text-stone-700" />
                <span class="font-semibold">Penerimaan</span>
            </Link>
        </nav>
        <Link v-if="can['lihat-stok-telur']" href="/stok-telur" class="surface flex min-h-14 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-50">
            <Icon name="egg" class="size-5 text-stone-700" />
            <span class="flex-1 font-semibold">Stok telur per grade</span>
            <Icon name="chevron-right" class="size-5 text-stone-500" />
        </Link>

        <ul v-if="items.length" class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="item in items" :key="item.id">
                <Link :href="`/stok/${item.id}`" class="flex items-center gap-3 px-4 py-3.5 transition-colors active:bg-stone-100">
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 font-semibold">
                            {{ item.name }}
                            <StatusBadge v-if="item.is_low" status="danger" label="Menipis" />
                        </p>
                        <p class="text-sm text-stone-600">{{ item.batches }} batch aktif, minimum {{ qty(item.min_stock, item.unit, 0) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold tabular-nums" :class="item.is_low ? 'text-red-700' : ''">{{ qty(item.quantity, item.unit) }}</p>
                        <p v-if="item.value !== null" class="text-sm text-stone-600 tabular-nums">{{ rp(item.value) }}</p>
                    </div>
                    <Icon name="chevron-right" class="size-5 shrink-0 text-stone-500" />
                </Link>
            </li>
        </ul>
        <EmptyState v-else icon="cube" title="Belum ada bahan pakan" text="Owner perlu menambahkan bahan pakan di Menu, Master data." />
    </div>
</template>
