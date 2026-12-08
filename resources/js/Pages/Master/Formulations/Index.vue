<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Icon from '../../../Components/Icon.vue';
import { date, num } from '../../../lib/format';

defineProps({ formulations: Array });
const can = computed(() => usePage().props.can);
const colors = ['bg-amber-400', 'bg-lime-500', 'bg-sky-500', 'bg-rose-400', 'bg-violet-500', 'bg-teal-500'];
</script>

<template>
    <Head title="Formulasi pakan" />
    <PageHeader title="Formulasi pakan" back="/menu">
        <template #actions>
            <Link v-if="can['kelola-master']" href="/master/formulasi/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Tambah"><Icon name="plus" class="size-6" /></Link>
        </template>
    </PageHeader>
    <div class="flex flex-col gap-3 p-4">
        <component :is="can['kelola-master'] ? Link : 'div'" v-for="f in formulations" :key="f.id" :href="`/master/formulasi/${f.id}/ubah`" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ f.name }} <span class="text-sm font-normal text-stone-500">v{{ f.version }}</span></p>
                    <p class="text-sm text-stone-500">
                        {{ f.phase || '-' }} · umur {{ f.min_age_weeks ?? '…' }}–{{ f.max_age_weeks ?? '…' }} mgg · {{ num(f.grams_per_bird, 2) }} g/ekor/hari
                    </p>
                </div>
                <StatusBadge :status="f.is_active ? 'aktif' : 'nonaktif'" />
            </div>
            <div class="mt-3 flex h-3 overflow-hidden rounded-full">
                <div v-for="(l, i) in f.lines" :key="l.item" :class="colors[i % colors.length]" :style="{ width: l.percentage + '%' }" />
            </div>
            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-stone-600">
                <span v-for="(l, i) in f.lines" :key="l.item" class="flex items-center gap-1"><span class="size-2 rounded-full" :class="colors[i % colors.length]" />{{ l.item }} {{ num(l.percentage) }}%</span>
            </div>
            <p class="mt-2 text-xs text-stone-400">Berlaku sejak {{ date(f.effective_date) }}</p>
        </component>
        <EmptyState v-if="!formulations.length" icon="beaker" title="Belum ada formulasi" />
    </div>
</template>
