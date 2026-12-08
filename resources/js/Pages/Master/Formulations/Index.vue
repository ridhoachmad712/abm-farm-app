<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import { date, num } from '../../../lib/format';

defineProps({ formulations: Array });
const can = computed(() => usePage().props.can);

/** Warna pembeda bahan di bar komposisi (data, bukan hiasan). Setiap warna juga tertulis di legenda. */
const colors = ['bg-amber-600', 'bg-lime-700', 'bg-sky-700', 'bg-rose-700', 'bg-violet-700', 'bg-teal-700'];
</script>

<template>
    <Head title="Formulasi pakan" />
    <PageHeader title="Formulasi pakan" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-master']" href="/master/formulasi/baru" icon="plus" label="Tambah formulasi" primary />
        </template>
    </PageHeader>
    <div class="flex flex-col gap-3 p-4">
        <component
            :is="can['kelola-master'] ? Link : 'div'"
            v-for="f in formulations"
            :key="f.id"
            :href="can['kelola-master'] ? `/master/formulasi/${f.id}/ubah` : undefined"
            class="surface p-4"
            :class="can['kelola-master'] && 'transition-colors active:bg-stone-50'"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ f.name }} <span class="text-sm font-normal text-stone-600">versi {{ f.version }}</span></p>
                    <p class="text-sm text-stone-600">
                        {{ f.phase || 'Tanpa fase' }}, umur {{ f.min_age_weeks ?? '?' }} sampai {{ f.max_age_weeks ?? '?' }} minggu, {{ num(f.grams_per_bird, 2) }} g/ekor/hari
                    </p>
                </div>
                <StatusBadge :status="f.is_active ? 'aktif' : 'nonaktif'" />
            </div>
            <div class="mt-3 flex h-3 gap-0.5 overflow-hidden rounded-full" role="img" :aria-label="`Komposisi: ${f.lines.map((l) => `${l.item} ${num(l.percentage)}%`).join(', ')}`">
                <div v-for="(l, i) in f.lines" :key="l.item" :class="colors[i % colors.length]" :style="{ width: l.percentage + '%' }" />
            </div>
            <ul class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-stone-700">
                <li v-for="(l, i) in f.lines" :key="l.item" class="flex items-center gap-1"><span class="size-2 rounded-full" :class="colors[i % colors.length]" aria-hidden="true" />{{ l.item }} {{ num(l.percentage) }}%</li>
            </ul>
            <p class="mt-2 text-xs text-stone-600">Berlaku sejak {{ date(f.effective_date) }}</p>
        </component>
        <EmptyState v-if="!formulations.length" icon="beaker" title="Belum ada formulasi" :text="can['kelola-master'] ? 'Tambahkan formulasi lewat tombol + di kanan atas. Target pakan dihitung dari formulasi aktif.' : 'Owner akan menambahkan formulasi pakan.'" />
    </div>
</template>
