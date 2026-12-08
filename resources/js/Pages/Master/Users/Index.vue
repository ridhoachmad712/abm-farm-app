<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import Icon from '../../../Components/Icon.vue';

defineProps({ users: Array });
</script>

<template>
    <Head title="Pengguna" />
    <PageHeader title="Pengguna & hak akses" back="/menu">
        <template #actions>
            <Link href="/master/pengguna/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Tambah"><Icon name="plus" class="size-6" /></Link>
        </template>
    </PageHeader>
    <div class="p-4">
        <div class="divide-y divide-stone-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <Link v-for="u in users" :key="u.id" :href="`/master/pengguna/${u.id}/ubah`" class="flex items-center gap-3 px-4 py-3 active:bg-stone-50">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-700">{{ u.name.charAt(0) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ u.name }}</p>
                    <p class="truncate text-sm text-stone-500">{{ u.roles.join(', ') || 'Tanpa peran' }}</p>
                </div>
                <StatusBadge v-if="!u.is_active" status="nonaktif" />
                <Icon name="chevron-right" class="size-5 text-stone-400" />
            </Link>
        </div>
    </div>
</template>
