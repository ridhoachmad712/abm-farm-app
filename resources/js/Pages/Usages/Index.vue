<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import FilterChips from '../../Components/FilterChips.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Pager from '../../Components/Pager.vue';
import Icon from '../../Components/Icon.vue';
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
            <Link v-if="can['kelola-pemakaian']" href="/pemakaian/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Laporan baru">
                <Icon name="plus" class="size-6" />
            </Link>
        </template>
        <template #below><FilterChips :options="chips" :current="status" /></template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="u in usages.data" :key="u.id" :href="`/pemakaian/${u.id}`" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold">{{ date(u.date) }}</p>
                    <p class="truncate text-sm text-stone-500">{{ u.house ?? 'Seluruh peternakan' }} · {{ u.number }}</p>
                </div>
                <StatusBadge :status="u.status" :label="u.status_label" />
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-lg font-bold">{{ qty(u.total_kg) }}</span>
                <span v-if="u.total_cost !== null" class="text-sm text-stone-600">{{ rp(u.total_cost) }}</span>
            </div>
        </Link>
        <EmptyState v-if="!usages.data.length" icon="upload" title="Belum ada laporan pemakaian" />
        <Pager :paginator="usages" />
    </div>
</template>
