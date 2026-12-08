<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import { rp } from '../../../lib/format';

defineProps({ customers: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Pelanggan" />
    <PageHeader title="Pelanggan" back="/menu">
        <template #actions>
            <HeaderAction v-if="can['kelola-pelanggan']" href="/master/pelanggan/baru" icon="plus" label="Tambah pelanggan" primary />
        </template>
    </PageHeader>
    <div class="p-4">
        <ul v-if="customers.length" class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="c in customers" :key="c.id">
                <component
                    :is="can['kelola-pelanggan'] ? Link : 'div'"
                    :href="can['kelola-pelanggan'] ? `/master/pelanggan/${c.id}/ubah` : undefined"
                    class="flex min-h-14 items-center gap-3 px-4 py-3"
                    :class="can['kelola-pelanggan'] && 'transition-colors active:bg-stone-100'"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ c.name }}</p>
                        <p class="truncate text-sm text-stone-600">{{ [c.phone, c.address].filter(Boolean).join(', ') || 'Belum ada kontak' }}</p>
                    </div>
                    <div class="text-right">
                        <StatusBadge v-if="!c.is_active" status="nonaktif" />
                        <template v-else-if="c.balance > 0">
                            <p class="text-xs text-stone-600">Piutang</p>
                            <p class="text-sm font-semibold text-amber-800 tabular-nums">{{ rp(c.balance) }}</p>
                        </template>
                    </div>
                </component>
            </li>
        </ul>
        <EmptyState v-else icon="users" title="Belum ada pelanggan" :text="can['kelola-pelanggan'] ? 'Tambahkan pelanggan lewat tombol + di kanan atas.' : null" />
    </div>
</template>
