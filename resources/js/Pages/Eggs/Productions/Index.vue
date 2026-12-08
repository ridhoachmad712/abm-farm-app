<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import FilterChips from '../../../Components/FilterChips.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Pager from '../../../Components/Pager.vue';
import { date, eggs, num } from '../../../lib/format';

defineProps({ productions: Object, status: String });
const page = usePage();
const can = computed(() => page.props.can);
const perTray = computed(() => page.props.farm.eggs_per_tray);

const chips = [
    { value: '', label: 'Semua', href: '/produksi-telur' },
    { value: 'draft', label: 'Draft', href: '/produksi-telur?status=draft' },
    { value: 'diposting', label: 'Diposting', href: '/produksi-telur?status=diposting' },
    { value: 'dibatalkan', label: 'Dibatalkan', href: '/produksi-telur?status=dibatalkan' },
];
</script>

<template>
    <Head title="Produksi telur" />
    <PageHeader title="Produksi telur" back="/stok-telur">
        <template #actions>
            <HeaderAction v-if="can['kelola-produksi-telur']" href="/produksi-telur/baru" icon="plus" label="Laporan produksi baru" primary />
        </template>
        <template #below><FilterChips :options="chips" :current="status" /></template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="p in productions.data" :key="p.id" :href="`/produksi-telur/${p.id}`" class="surface p-4 transition-colors active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold">{{ date(p.date) }}</p>
                    <p class="truncate text-sm text-stone-600">{{ p.house }}, {{ p.number }}</p>
                </div>
                <StatusBadge :status="p.status" :label="p.status_label" />
            </div>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-lg font-bold tabular-nums">{{ num(p.total, 0) }} butir</span>
                <span class="text-sm text-stone-700 tabular-nums">{{ eggs(p.total, perTray) }}</span>
            </div>
            <p v-if="p.cracked" class="text-sm text-stone-600">Pecah {{ num(p.cracked, 0) }} butir</p>
        </Link>
        <EmptyState
            v-if="!productions.data.length"
            icon="egg"
            :title="status ? 'Tidak ada laporan dengan status ini' : 'Belum ada laporan produksi'"
            :text="can['kelola-produksi-telur'] ? 'Buat laporan harian lewat tombol + di kanan atas.' : null"
        />
        <Pager :paginator="productions" />
    </div>
</template>
