<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import FilterChips from '../../Components/FilterChips.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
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
            <Link href="/mutasi" class="flex size-10 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" aria-label="Riwayat mutasi">
                <Icon name="list" class="size-6" />
            </Link>
        </template>
        <template #below>
            <FilterChips :options="filters" :current="status" />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-3 p-4">
        <Link
            v-for="c in cycles"
            :key="c.id"
            :href="`/siklus/${c.id}`"
            class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 active:bg-stone-50"
        >
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold">{{ c.code }}</p>
                    <p class="text-sm text-stone-500">{{ c.house }} · umur {{ c.age_weeks }} minggu</p>
                </div>
                <StatusBadge :status="c.status" />
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-stone-50 py-2">
                    <p class="text-lg font-bold">{{ num(c.population, 0) }}</p>
                    <p class="text-[11px] text-stone-500">Populasi</p>
                </div>
                <div class="rounded-xl bg-stone-50 py-2">
                    <p class="text-lg font-bold">{{ num(c.dead, 0) }}</p>
                    <p class="text-[11px] text-stone-500">Mati</p>
                </div>
                <div class="rounded-xl bg-stone-50 py-2">
                    <p class="text-lg font-bold" :class="c.mortality_pct >= 5 ? 'text-red-600' : ''">{{ num(c.mortality_pct, 2) }}%</p>
                    <p class="text-[11px] text-stone-500">Mortalitas</p>
                </div>
            </div>
        </Link>

        <EmptyState v-if="!cycles.length" icon="users" title="Belum ada siklus" text="Mulai dengan check-in ayam yang masuk kandang." />

        <Link
            v-if="can['kelola-siklus']"
            href="/siklus/baru"
            class="flex items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-stone-300 py-4 font-semibold text-stone-600 active:bg-stone-50"
        >
            <Icon name="plus" class="size-5" /> Check-in ayam
        </Link>
    </div>
</template>
