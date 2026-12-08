<script setup>
import { Head } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { date, qty, rp } from '../../lib/format';

defineProps({ item: Object, batches: Array });
</script>

<template>
    <Head :title="item.name" />
    <PageHeader :title="item.name" subtitle="Batch FIFO" back="/stok" />

    <div class="flex flex-col gap-4 p-4">
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
                <p class="text-xs text-stone-500">Stok</p>
                <p class="text-xl font-bold">{{ qty(item.quantity, item.unit) }}</p>
                <p class="text-xs text-stone-500">Min. {{ qty(item.min_stock, item.unit, 0) }}</p>
            </div>
            <div v-if="item.value !== null" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
                <p class="text-xs text-stone-500">Nilai</p>
                <p class="text-xl font-bold">{{ rp(item.value) }}</p>
            </div>
        </div>

        <p class="px-1 text-xs text-stone-500">Pemakaian selalu mengambil batch paling atas (tertua) lebih dulu.</p>

        <div v-for="b in batches" :key="b.id" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70" :class="b.status !== 'aktif' && 'opacity-60'">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ b.number }}</p>
                    <p class="text-xs text-stone-500">Diterima {{ date(b.date) }}</p>
                </div>
                <StatusBadge :status="b.status" />
            </div>
            <div class="mt-2 flex items-end justify-between">
                <div>
                    <p class="text-lg font-bold">{{ qty(b.remaining, item.unit) }}</p>
                    <p class="text-xs text-stone-500">sisa dari {{ qty(b.quantity_in, item.unit, 0) }}</p>
                </div>
                <p v-if="b.unit_cost !== null" class="text-sm text-stone-600">{{ rp(b.unit_cost, 2) }}/{{ item.unit }}</p>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                <div class="h-full rounded-full bg-brand-500" :style="{ width: (b.quantity_in ? (b.remaining / b.quantity_in) * 100 : 0) + '%' }" />
            </div>
        </div>
    </div>
</template>
