<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Icon from '../../../Components/Icon.vue';
import { num } from '../../../lib/format';

defineProps({ houses: Array });
const can = computed(() => usePage().props.can);
</script>

<template>
    <Head title="Kandang" />
    <PageHeader title="Kandang" back="/menu">
        <template #actions>
            <Link v-if="can['kelola-master']" href="/master/kandang/baru" class="flex size-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-label="Tambah"><Icon name="plus" class="size-6" /></Link>
        </template>
    </PageHeader>
    <div class="flex flex-col gap-3 p-4">
        <component
            :is="can['kelola-master'] ? Link : 'div'"
            v-for="h in houses"
            :key="h.id"
            :href="`/master/kandang/${h.id}/ubah`"
            class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ h.name }}</p>
                    <p class="text-sm text-stone-500">{{ h.code }}<span v-if="h.capacity"> · kapasitas {{ num(h.capacity, 0) }} ekor</span></p>
                </div>
                <StatusBadge :status="h.is_active ? 'aktif' : 'nonaktif'" />
            </div>
            <p class="mt-2 text-lg font-bold">{{ num(h.population, 0) }} <span class="text-sm font-normal text-stone-500">ekor aktif</span></p>
        </component>
        <EmptyState v-if="!houses.length" icon="barn" title="Belum ada kandang" />
    </div>
</template>
