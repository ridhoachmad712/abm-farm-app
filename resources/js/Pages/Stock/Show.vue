<script setup>
import { Head } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { date, qty, rp } from '../../lib/format';

defineProps({ item: Object, batches: Array });
</script>

<template>
    <Head :title="item.name" />
    <PageHeader :title="item.name" subtitle="Batch FIFO" back="/stok" />

    <div class="flex flex-col gap-4 p-4">
        <dl class="grid grid-cols-2 gap-3">
            <div class="surface p-4">
                <dt class="text-sm text-stone-600">Stok</dt>
                <dd class="text-xl font-bold tabular-nums">{{ qty(item.quantity, item.unit) }}</dd>
                <dd class="text-xs text-stone-600">Minimum {{ qty(item.min_stock, item.unit, 0) }}</dd>
            </div>
            <div v-if="item.value !== null" class="surface p-4">
                <dt class="text-sm text-stone-600">Nilai</dt>
                <dd class="text-xl font-bold tabular-nums">{{ rp(item.value) }}</dd>
            </div>
        </dl>

        <p class="px-1 text-sm text-stone-700">Pemakaian selalu mengambil batch paling atas (tertua) lebih dulu.</p>

        <div v-for="b in batches" :key="b.id" class="surface p-4" :class="b.status !== 'aktif' && 'bg-stone-50'">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ b.number }}</p>
                    <p class="text-sm text-stone-600">Diterima {{ date(b.date) }}</p>
                </div>
                <StatusBadge :status="b.status" />
            </div>
            <div class="mt-2 flex items-end justify-between">
                <div>
                    <p class="text-lg font-bold tabular-nums">{{ qty(b.remaining, item.unit) }}</p>
                    <p class="text-sm text-stone-600">sisa dari {{ qty(b.quantity_in, item.unit, 0) }}</p>
                </div>
                <p v-if="b.unit_cost !== null" class="text-sm text-stone-700 tabular-nums">{{ rp(b.unit_cost, 2) }}/{{ item.unit }}</p>
            </div>
            <div
                class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-200"
                role="progressbar"
                :aria-valuenow="b.quantity_in ? Math.round((b.remaining / b.quantity_in) * 100) : 0"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="`Sisa batch ${b.number}`"
            >
                <div class="h-full rounded-full bg-stone-700" :style="{ width: (b.quantity_in ? (b.remaining / b.quantity_in) * 100 : 0) + '%' }" />
            </div>
        </div>
        <EmptyState v-if="!batches.length" icon="cube" title="Belum ada batch" text="Batch dibuat otomatis saat penerimaan pakan diposting." />
    </div>
</template>
