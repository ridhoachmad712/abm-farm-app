<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import FilterChips from '../../../Components/FilterChips.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Pager from '../../../Components/Pager.vue';
import Icon from '../../../Components/Icon.vue';
import { date, eggs, num } from '../../../lib/format';

const props = defineProps({ stock: Array, movements: Object, grade: String });
const page = usePage();
const can = computed(() => page.props.can);
const perTray = computed(() => page.props.farm.eggs_per_tray);

const saleable = computed(() => props.stock.filter((s) => s.value !== 'pecah').reduce((t, s) => t + s.quantity, 0));
const chips = computed(() => [
    { value: '', label: 'Semua', href: '/stok-telur' },
    ...props.stock.map((s) => ({ value: s.value, label: s.label, href: `/stok-telur?grade=${s.value}` })),
]);
</script>

<template>
    <Head title="Stok telur" />
    <PageHeader title="Stok telur" :subtitle="`Layak jual ${eggs(saleable, perTray)}`">
        <template #actions>
            <HeaderAction v-if="can['catat-stok-telur']" href="/stok-telur/catat" icon="minus-circle" label="Catat telur keluar atau penyesuaian" primary />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <Link v-if="can['lihat-produksi-telur']" href="/produksi-telur" class="surface flex min-h-14 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-50">
            <Icon name="egg" class="size-5 text-stone-700" />
            <span class="flex-1 font-semibold">Laporan produksi harian</span>
            <Icon name="chevron-right" class="size-5 text-stone-500" />
        </Link>

        <ul class="grid grid-cols-2 gap-3" aria-label="Stok per grade">
            <li v-for="s in stock" :key="s.value" class="surface p-4">
                <p class="text-sm font-medium text-stone-600">{{ s.label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums" :class="s.value === 'pecah' && s.quantity > 0 ? 'text-red-700' : 'text-stone-900'">{{ eggs(s.quantity, perTray) }}</p>
                <p class="text-xs text-stone-600 tabular-nums">{{ num(s.quantity, 0) }} butir</p>
            </li>
        </ul>

        <section aria-labelledby="movement-title">
            <h2 id="movement-title" class="mb-2 font-semibold">Riwayat pergerakan</h2>
            <div class="-mx-4"><FilterChips :options="chips" :current="grade" /></div>
            <ul v-if="movements.data.length" class="surface divide-y divide-stone-200 overflow-hidden">
                <li v-for="m in movements.data" :key="m.id" class="px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ m.type_label }}, {{ m.grade_label }}</p>
                            <p class="text-sm text-stone-600">{{ date(m.date) }}<template v-if="m.by"> · {{ m.by }}</template></p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold tabular-nums" :class="m.quantity < 0 ? 'text-red-700' : 'text-emerald-800'">{{ m.quantity > 0 ? '+' : '' }}{{ num(m.quantity, 0) }}</p>
                            <p class="text-xs text-stone-600">butir</p>
                        </div>
                    </div>
                    <Link v-if="m.production_id" :href="`/produksi-telur/${m.production_id}`" class="mt-1 inline-flex min-h-11 items-center text-sm font-semibold text-brand-800 underline underline-offset-4">
                        {{ m.source }}
                    </Link>
                    <p v-if="m.notes" class="mt-1 text-sm text-stone-600">{{ m.notes }}</p>
                </li>
            </ul>
            <EmptyState
                v-else
                icon="egg"
                :title="grade ? 'Belum ada pergerakan untuk grade ini' : 'Belum ada pergerakan stok'"
                text="Stok bertambah setelah laporan produksi diposting."
            />
            <Pager :paginator="movements" />
        </section>
    </div>
</template>
