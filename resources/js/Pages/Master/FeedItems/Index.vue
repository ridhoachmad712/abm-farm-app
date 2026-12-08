<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Icon from '../../../Components/Icon.vue';
import { qty } from '../../../lib/format';

defineProps({ items: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Bahan pakan" />
    <PageHeader title="Bahan pakan" back="/menu">
        <template #actions>
            <Link v-if="can['kelola-master']" href="/master/bahan/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Tambah"><Icon name="plus" class="size-6" /></Link>
        </template>
    </PageHeader>
    <div class="p-4">
        <div v-if="items.length" class="divide-y divide-stone-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <component :is="can['kelola-master'] ? Link : 'div'" v-for="i in items" :key="i.id" :href="`/master/bahan/${i.id}/ubah`" class="flex items-center gap-3 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ i.name }} <span v-if="i.code" class="text-stone-400">· {{ i.code }}</span></p>
                    <p class="truncate text-sm text-stone-500">{{ i.category || 'Tanpa kategori' }} · min. {{ qty(i.min_stock, i.unit, 0) }}</p>
                </div>
                <StatusBadge v-if="!i.is_active" status="nonaktif" />
            </component>
        </div>
        <EmptyState v-else icon="cube" title="Belum ada bahan pakan" />
    </div>
</template>
