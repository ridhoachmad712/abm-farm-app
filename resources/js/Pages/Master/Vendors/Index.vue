<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';

defineProps({ vendors: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Vendor" />
    <PageHeader title="Vendor" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-vendor']" href="/master/vendor/baru" icon="plus" label="Tambah vendor" primary />
        </template>
    </PageHeader>
    <div class="p-4">
        <ul v-if="vendors.length" class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="v in vendors" :key="v.id">
                <component
                    :is="can['kelola-vendor'] ? Link : 'div'"
                    :href="can['kelola-vendor'] ? `/master/vendor/${v.id}/ubah` : undefined"
                    class="flex min-h-14 items-center gap-3 px-4 py-3"
                    :class="can['kelola-vendor'] && 'transition-colors active:bg-stone-100'"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ v.name }}</p>
                        <p class="truncate text-sm text-stone-600">{{ [v.phone, v.address].filter(Boolean).join(', ') || 'Belum ada kontak' }}</p>
                    </div>
                    <StatusBadge v-if="!v.is_active" status="nonaktif" />
                </component>
            </li>
        </ul>
        <EmptyState v-else icon="truck" title="Belum ada vendor" :text="can['kelola-vendor'] ? 'Tambahkan vendor lewat tombol + di kanan atas.' : 'Petugas gudang akan menambahkan data vendor.'" />
    </div>
</template>
