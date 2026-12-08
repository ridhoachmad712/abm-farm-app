<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import HeaderAction from '../../Components/HeaderAction.vue';
import FilterChips from '../../Components/FilterChips.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Pager from '../../Components/Pager.vue';
import { date, qty, rp } from '../../lib/format';

defineProps({ receipts: Object, status: String });
const can = computed(() => usePage().props.can);

const chips = [
    { value: '', label: 'Semua', href: '/penerimaan' },
    { value: 'draft', label: 'Draft', href: '/penerimaan?status=draft' },
    { value: 'diposting', label: 'Diposting', href: '/penerimaan?status=diposting' },
    { value: 'dibatalkan', label: 'Dibatalkan', href: '/penerimaan?status=dibatalkan' },
];
</script>

<template>
    <Head title="Penerimaan pakan" />
    <PageHeader title="Penerimaan pakan" back="/stok">
        <template #actions>
            <HeaderAction v-if="can['kelola-penerimaan']" href="/penerimaan/baru" icon="plus" label="Penerimaan baru" primary />
        </template>
        <template #below><FilterChips :options="chips" :current="status" /></template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="r in receipts.data" :key="r.id" :href="`/penerimaan/${r.id}`" class="surface p-4 transition-colors active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold">{{ date(r.date) }}</p>
                    <p class="truncate text-sm text-stone-600">{{ r.vendor ?? 'Tanpa vendor' }}, {{ r.number }}</p>
                </div>
                <StatusBadge :status="r.status" :label="r.status_label" />
            </div>
            <p class="mt-2 truncate text-sm text-stone-700">{{ r.summary }}</p>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-lg font-bold tabular-nums">{{ qty(r.total_kg, 'kg', 0) }}</span>
                <span v-if="r.total !== null" class="text-sm text-stone-700 tabular-nums">{{ rp(r.total) }}</span>
            </div>
        </Link>
        <EmptyState
            v-if="!receipts.data.length"
            icon="inbox"
            :title="status ? 'Tidak ada penerimaan dengan status ini' : 'Belum ada penerimaan'"
            :text="can['kelola-penerimaan'] ? 'Catat pakan yang datang lewat tombol + di kanan atas.' : null"
        />
        <Pager :paginator="receipts" />
    </div>
</template>
