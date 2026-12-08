<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import { qty } from '../../../lib/format';

defineProps({ items: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Bahan pakan" />
    <PageHeader title="Bahan pakan" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-master']" href="/master/bahan/baru" icon="plus" label="Tambah bahan pakan" primary />
        </template>
    </PageHeader>
    <div class="p-4">
        <ul v-if="items.length" class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="i in items" :key="i.id">
                <component
                    :is="can['kelola-master'] ? Link : 'div'"
                    :href="can['kelola-master'] ? `/master/bahan/${i.id}/ubah` : undefined"
                    class="flex min-h-14 items-center gap-3 px-4 py-3"
                    :class="can['kelola-master'] && 'transition-colors active:bg-stone-100'"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ i.name }} <span v-if="i.code" class="font-normal text-stone-600">({{ i.code }})</span></p>
                        <p class="truncate text-sm text-stone-600">{{ i.category || 'Tanpa kategori' }}, minimum {{ qty(i.min_stock, i.unit, 0) }}</p>
                    </div>
                    <StatusBadge v-if="!i.is_active" status="nonaktif" />
                </component>
            </li>
        </ul>
        <EmptyState v-else icon="cube" title="Belum ada bahan pakan" :text="can['kelola-master'] ? 'Tambahkan bahan lewat tombol + di kanan atas.' : 'Owner akan menambahkan data bahan pakan.'" />
    </div>
</template>
