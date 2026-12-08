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

defineProps({ usages: Object, status: String });
const can = computed(() => usePage().props.can);

const chips = [
    { value: '', label: 'Semua', href: '/pemakaian' },
    { value: 'draft', label: 'Draft', href: '/pemakaian?status=draft' },
    { value: 'diposting', label: 'Diposting', href: '/pemakaian?status=diposting' },
    { value: 'dibatalkan', label: 'Dibatalkan', href: '/pemakaian?status=dibatalkan' },
];
</script>

<template>
    <Head title="Pemakaian pakan" />
    <PageHeader title="Pemakaian pakan" back="/stok">
        <template #actions>
            <HeaderAction v-if="can['kelola-pemakaian']" href="/pemakaian/baru" icon="plus" label="Laporan pemakaian baru" primary />
        </template>
        <template #below><FilterChips :options="chips" :current="status" /></template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="u in usages.data" :key="u.id" :href="`/pemakaian/${u.id}`" class="surface p-4 transition-colors active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold">{{ date(u.date) }}</p>
                    <p class="truncate text-sm text-stone-600">{{ u.house ?? 'Seluruh peternakan' }}, {{ u.number }}</p>
                </div>
                <StatusBadge :status="u.status" :label="u.status_label" />
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-lg font-bold tabular-nums">{{ qty(u.total_kg) }}</span>
                <span v-if="u.total_cost !== null" class="text-sm text-stone-700 tabular-nums">{{ rp(u.total_cost) }}</span>
            </div>
        </Link>
        <EmptyState
            v-if="!usages.data.length"
            icon="upload"
            :title="status ? 'Tidak ada laporan dengan status ini' : 'Belum ada laporan pemakaian'"
            :text="can['kelola-pemakaian'] ? 'Buat laporan harian lewat tombol + di kanan atas.' : null"
        />
        <Pager :paginator="usages" />
    </div>
</template>
