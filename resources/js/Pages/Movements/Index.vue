<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import FilterChips from '../../Components/FilterChips.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Pager from '../../Components/Pager.vue';
import { date, num } from '../../lib/format';

const props = defineProps({ movements: Object, filters: Object, types: Object });

const chips = [{ value: '', label: 'Semua', href: '/mutasi' }, ...Object.entries(props.types).map(([value, label]) => ({ value, label, href: `/mutasi?type=${value}` }))];
const toneText = { success: 'text-emerald-700', danger: 'text-red-700', warning: 'text-amber-800', gray: 'text-stone-700' };
</script>

<template>
    <Head title="Riwayat mutasi" />
    <PageHeader title="Riwayat mutasi ayam" back="/siklus">
        <template #below>
            <FilterChips :options="chips" :current="filters.type ?? ''" />
        </template>
    </PageHeader>

    <div class="p-4">
        <ul v-if="movements.data.length" class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="m in movements.data" :key="m.id">
                <Link :href="`/siklus/${m.cycle_id}`" class="flex items-start gap-3 px-4 py-3 transition-colors active:bg-stone-100">
                    <div class="w-14 shrink-0 text-right text-lg font-bold tabular-nums" :class="toneText[m.color]">{{ m.sign > 0 ? '+' : '−' }}{{ num(m.quantity, 0) }}</div>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ m.type_label }} <span class="font-normal text-stone-600">({{ m.cycle }})</span></p>
                        <p class="text-sm text-stone-600">{{ date(m.date) }}, {{ m.house }}<span v-if="m.by">, oleh {{ m.by }}</span></p>
                        <p v-if="m.cause" class="text-sm text-stone-700">{{ m.cause }}</p>
                    </div>
                </Link>
            </li>
        </ul>
        <EmptyState v-else icon="list" title="Tidak ada mutasi" text="Mutasi muncul setelah check-in, kematian, afkir, atau pindah kandang dicatat." />
        <Pager :paginator="movements" />
    </div>
</template>
