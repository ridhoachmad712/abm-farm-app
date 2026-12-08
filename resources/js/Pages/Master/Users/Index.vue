<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import Icon from '../../../Components/Icon.vue';

defineProps({ users: Array });
</script>

<template>
    <Head title="Pengguna" />
    <PageHeader title="Pengguna & hak akses" back="/menu">
        <template #actions>
            <HeaderAction href="/master/pengguna/baru" icon="plus" label="Tambah pengguna" primary />
        </template>
    </PageHeader>
    <div class="p-4">
        <ul class="surface divide-y divide-stone-200 overflow-hidden">
            <li v-for="u in users" :key="u.id">
                <Link :href="`/master/pengguna/${u.id}/ubah`" class="flex min-h-16 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-100">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-stone-200 font-bold text-stone-800" aria-hidden="true">{{ u.name.charAt(0) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ u.name }}</p>
                        <p class="truncate text-sm text-stone-600">{{ u.roles.join(', ') || 'Tanpa peran' }}</p>
                    </div>
                    <StatusBadge v-if="!u.is_active" status="nonaktif" />
                    <Icon name="chevron-right" class="size-5 text-stone-500" />
                </Link>
            </li>
        </ul>
    </div>
</template>
