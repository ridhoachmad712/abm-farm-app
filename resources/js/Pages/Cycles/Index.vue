<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import HeaderAction from '../../Components/HeaderAction.vue';
import FilterChips from '../../Components/FilterChips.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import { num } from '../../lib/format';

const props = defineProps({ cycles: Array, status: String });
const can = computed(() => usePage().props.can);
const total = computed(() => props.cycles.reduce((s, c) => s + (c.status === 'aktif' ? c.population : 0), 0));

const filters = [
    { value: 'aktif', label: 'Aktif', href: '/siklus?status=aktif' },
    { value: 'selesai', label: 'Selesai', href: '/siklus?status=selesai' },
    { value: 'semua', label: 'Semua', href: '/siklus?status=semua' },
];
</script>

<template>
    <Head title="Siklus & populasi" />
    <PageHeader title="Siklus & populasi" :subtitle="status === 'aktif' ? `Total ${num(total, 0)} ekor aktif` : null">
        <template #actions>
            <HeaderAction href="/mutasi" icon="list" label="Riwayat mutasi" />
        </template>
        <template #below>
            <FilterChips :options="filters" :current="status" />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link v-for="c in cycles" :key="c.id" :href="`/siklus/${c.id}`" class="surface p-4 transition-colors active:bg-stone-50">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-lg font-bold">{{ c.code }}</p>
                    <p class="text-sm text-stone-600">{{ c.house }}, umur {{ c.age_weeks }} minggu</p>
                </div>
                <StatusBadge :status="c.status" />
            </div>
            <dl class="mt-3 grid grid-cols-3 divide-x divide-stone-200 rounded-xl bg-stone-100 py-2 text-center">
                <div>
                    <dt class="text-xs text-stone-600">Populasi</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ num(c.population, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Mati</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ num(c.dead, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Mortalitas</dt>
                    <dd class="text-lg font-bold tabular-nums" :class="c.mortality_pct >= 5 ? 'text-red-700' : ''">{{ num(c.mortality_pct, 2) }}%</dd>
                </div>
            </dl>
        </Link>

        <EmptyState v-if="!cycles.length" icon="users" title="Belum ada siklus" :text="can['kelola-siklus'] ? 'Mulai dengan check-in ayam yang masuk kandang.' : 'Supervisor akan mencatat check-in ayam yang masuk kandang.'" />

        <Btn v-if="can['kelola-siklus']" href="/siklus/baru" variant="secondary" block>
            <Icon name="plus" class="size-5" /> Check-in ayam
        </Btn>
    </div>
</template>
