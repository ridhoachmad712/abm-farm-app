<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Icon from '../../Components/Icon.vue';
import { qty, rp } from '../../lib/format';

defineProps({ items: Array, total_value: Number });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Stok pakan" />
    <PageHeader title="Stok pakan" />

    <div class="flex flex-col gap-4 p-4">
        <div class="grid grid-cols-2 gap-3">
            <Link v-if="can['lihat-pemakaian']" href="/pemakaian" class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 active:bg-stone-50">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><Icon name="upload" class="size-5" /></span>
                <span class="text-sm font-semibold leading-tight">Pemakaian</span>
            </Link>
            <Link v-if="can['lihat-penerimaan']" href="/penerimaan" class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 active:bg-stone-50">
                <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><Icon name="inbox" class="size-5" /></span>
                <span class="text-sm font-semibold leading-tight">Penerimaan</span>
            </Link>
        </div>

        <div v-if="total_value !== null" class="rounded-2xl bg-stone-900 p-4 text-white">
            <p class="text-sm text-white/70">Nilai persediaan (FIFO)</p>
            <p class="text-2xl font-bold">{{ rp(total_value) }}</p>
        </div>

        <div class="flex flex-col gap-3">
            <Link v-for="item in items" :key="item.id" :href="`/stok/${item.id}`" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 active:bg-stone-50">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold">{{ item.name }}</p>
                        <p class="text-xs text-stone-500">{{ item.batches }} batch aktif · min. {{ qty(item.min_stock, item.unit, 0) }}</p>
                    </div>
                    <span v-if="item.is_low" class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">Menipis</span>
                </div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold" :class="item.is_low ? 'text-red-600' : ''">{{ qty(item.quantity, item.unit) }}</span>
                    <span v-if="item.value !== null" class="text-sm text-stone-600">{{ rp(item.value) }}</span>
                </div>
            </Link>
        </div>
    </div>
</template>
