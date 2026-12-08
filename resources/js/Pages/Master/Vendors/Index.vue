<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Icon from '../../../Components/Icon.vue';

defineProps({ vendors: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Vendor" />
    <PageHeader title="Vendor" back="/menu">
        <template #actions>
            <Link v-if="can['kelola-vendor']" href="/master/vendor/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Tambah"><Icon name="plus" class="size-6" /></Link>
        </template>
    </PageHeader>
    <div class="p-4">
        <div v-if="vendors.length" class="divide-y divide-stone-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <component :is="can['kelola-vendor'] ? Link : 'div'" v-for="v in vendors" :key="v.id" :href="`/master/vendor/${v.id}/ubah`" class="flex items-center gap-3 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ v.name }}</p>
                    <p class="truncate text-sm text-stone-500">{{ [v.phone, v.address].filter(Boolean).join(' · ') || '-' }}</p>
                </div>
                <StatusBadge v-if="!v.is_active" status="nonaktif" />
            </component>
        </div>
        <EmptyState v-else icon="truck" title="Belum ada vendor" />
    </div>
</template>
