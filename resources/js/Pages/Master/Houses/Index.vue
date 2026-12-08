<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import { num } from '../../../lib/format';

defineProps({ houses: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Kandang" />
    <PageHeader title="Kandang" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-master']" href="/master/kandang/baru" icon="plus" label="Tambah kandang" primary />
        </template>
    </PageHeader>
    <div class="flex flex-col gap-3 p-4">
        <component
            :is="can['kelola-master'] ? Link : 'div'"
            v-for="h in houses"
            :key="h.id"
            :href="can['kelola-master'] ? `/master/kandang/${h.id}/ubah` : undefined"
            class="surface p-4"
            :class="can['kelola-master'] && 'transition-colors active:bg-stone-50'"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ h.name }}</p>
                    <p class="text-sm text-stone-600">{{ h.code }}<span v-if="h.capacity">, kapasitas {{ num(h.capacity, 0) }} ekor</span></p>
                </div>
                <StatusBadge :status="h.is_active ? 'aktif' : 'nonaktif'" />
            </div>
            <p class="mt-2 text-lg font-bold tabular-nums">{{ num(h.population, 0) }} <span class="text-sm font-normal text-stone-600">ekor aktif</span></p>
        </component>
        <EmptyState v-if="!houses.length" icon="barn" title="Belum ada kandang" :text="can['kelola-master'] ? 'Tambahkan kandang lewat tombol + di kanan atas.' : 'Owner akan menambahkan data kandang.'" />
    </div>
</template>
