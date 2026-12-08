<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import HeaderAction from '../../Components/HeaderAction.vue';
import FilterChips from '../../Components/FilterChips.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Pager from '../../Components/Pager.vue';
import { date, eggs, rp } from '../../lib/format';

defineProps({ sales: Object, filter: String });
const page = usePage();
const can = computed(() => page.props.can);
const perTray = computed(() => page.props.farm.eggs_per_tray);

const chips = [
    { value: '', label: 'Semua', href: '/penjualan' },
    { value: 'piutang', label: 'Belum lunas', href: '/penjualan?filter=piutang' },
    { value: 'lunas', label: 'Lunas', href: '/penjualan?filter=lunas' },
    { value: 'draft', label: 'Draft', href: '/penjualan?filter=draft' },
    { value: 'dibatalkan', label: 'Dibatalkan', href: '/penjualan?filter=dibatalkan' },
];
const paymentBadge = {
    lunas: { status: 'success', label: 'Lunas' },
    sebagian: { status: 'warning', label: 'Sebagian' },
    belum: { status: 'warning', label: 'Belum bayar' },
};
</script>

<template>
    <Head title="Penjualan telur" />
    <PageHeader title="Penjualan telur" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-penjualan']" href="/penjualan/baru" icon="plus" label="Penjualan baru" primary />
        </template>
        <template #below><FilterChips :options="chips" :current="filter" /></template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="s in sales.data" :key="s.id" :href="`/penjualan/${s.id}`" class="surface p-4 transition-colors active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ s.customer }}</p>
                    <p class="truncate text-sm text-stone-600">{{ date(s.date) }}, {{ s.number }}</p>
                </div>
                <StatusBadge v-if="s.status !== 'diposting'" :status="s.status" :label="s.status_label" />
                <StatusBadge v-else-if="s.is_overdue" status="danger" label="Lewat tempo" />
                <StatusBadge v-else v-bind="paymentBadge[s.payment_status]" />
            </div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-sm text-stone-700">{{ eggs(s.quantity, perTray) }}</span>
                <span class="text-lg font-bold tabular-nums">{{ rp(s.total) }}</span>
            </div>
            <p v-if="s.status === 'diposting' && s.balance > 0" class="text-right text-sm text-amber-800 tabular-nums">Sisa {{ rp(s.balance) }}</p>
        </Link>
        <EmptyState
            v-if="!sales.data.length"
            icon="banknotes"
            :title="filter ? 'Tidak ada penjualan untuk filter ini' : 'Belum ada penjualan'"
            :text="can['kelola-penjualan'] && !filter ? 'Catat penjualan lewat tombol + di kanan atas.' : null"
        />
        <Pager :paginator="sales" />
    </div>
</template>
