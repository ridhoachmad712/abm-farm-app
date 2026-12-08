<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, CircleCheck, Clock, Inbox, TriangleAlert, ClipboardList } from '@lucide/vue';
import { Progress } from '@/Components/ui/progress';
import StatTile from '../Components/StatTile.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import { dateLong, num, qty, rpShort } from '../lib/format';

/**
 * Beranda menjawab satu pertanyaan: "apa yang harus saya kerjakan hari ini?".
 * Urutan: tugas laporan hari ini, hal yang perlu ditindak, baru angka ringkas dan stok.
 */
const props = defineProps({
    today: String,
    population: Object,
    feed: Object,
    pending: Object,
    housesToReport: Array,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.can);
const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
});
const unreported = computed(() => props.housesToReport.filter((h) => !h.reported));
const reportedCount = computed(() => props.housesToReport.length - unreported.value.length);
const reportedPct = computed(() => (props.housesToReport.length ? Math.round((reportedCount.value / props.housesToReport.length) * 100) : 100));

const attention = computed(() =>
    [
        props.pending.usages && can.value['lihat-pemakaian'] && { href: '/pemakaian?status=draft', icon: ClipboardList, text: `${props.pending.usages} pemakaian menunggu posting`, danger: false },
        props.pending.receipts && can.value['lihat-penerimaan'] && { href: '/penerimaan?status=draft', icon: Inbox, text: `${props.pending.receipts} penerimaan menunggu posting`, danger: false },
        props.feed.low_count && { href: '/stok', icon: TriangleAlert, text: `${props.feed.low_count} bahan di bawah stok minimum`, danger: true },
    ].filter(Boolean),
);
</script>

<template>
    <Head title="Beranda" />

    <header class="pt-safe px-4 pt-6 pb-4">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm text-stone-600">{{ greeting }}, {{ dateLong(today) }}</p>
                <h1 class="truncate text-2xl font-bold">{{ user.name }}</h1>
                <p class="text-sm text-stone-600">{{ user.roles.join(', ') }}</p>
            </div>
            <Link
                href="/menu"
                class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-700 text-lg font-bold text-white"
                :aria-label="`Akun ${user.name}`"
            >
                {{ user.name.charAt(0) }}
            </Link>
        </div>
    </header>

    <div class="flex flex-col gap-4 px-4">
        <!-- Tugas utama hari ini -->
        <section v-if="can['kelola-pemakaian'] && housesToReport.length" class="surface p-4" aria-labelledby="report-title">
            <div class="flex items-center gap-3">
                <component :is="unreported.length ? Clock : CircleCheck" class="size-6 shrink-0" :class="unreported.length ? 'text-amber-700' : 'text-emerald-700'" aria-hidden="true" />
                <div class="flex-1">
                    <h2 id="report-title" class="font-semibold">Laporan pakan hari ini</h2>
                    <p class="text-sm text-stone-600">{{ reportedCount }} dari {{ housesToReport.length }} kandang sudah melapor</p>
                </div>
            </div>
            <Progress :model-value="reportedPct" class="mt-3 h-2 bg-stone-200" :class="unreported.length ? '[&>*]:bg-amber-600' : '[&>*]:bg-emerald-700'" :aria-label="`${reportedPct}% kandang sudah melapor`" />
            <div v-if="unreported.length" class="mt-4 flex flex-col gap-2">
                <Link
                    v-for="h in unreported"
                    :key="h.id"
                    :href="`/pemakaian/baru?house_id=${h.id}`"
                    class="flex min-h-12 items-center justify-between rounded-xl bg-brand-700 px-4 font-semibold text-white transition-colors active:bg-brand-800"
                >
                    Isi laporan {{ h.name }}
                    <ChevronRight class="size-5" aria-hidden="true" />
                </Link>
            </div>
        </section>

        <!-- Perlu ditindak -->
        <section v-if="attention.length" class="surface overflow-hidden" aria-labelledby="attention-title">
            <h2 id="attention-title" class="px-4 pt-4 pb-1 font-semibold">Perlu ditindak</h2>
            <ul class="divide-y divide-stone-200">
                <li v-for="a in attention" :key="a.href">
                    <Link :href="a.href" class="flex min-h-13 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-100">
                        <component :is="a.icon" class="size-5 shrink-0" :class="a.danger ? 'text-red-700' : 'text-amber-700'" aria-hidden="true" />
                        <span class="flex-1 text-sm font-medium">{{ a.text }}</span>
                        <ChevronRight class="size-5 text-stone-500" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
        </section>

        <!-- Angka ringkas -->
        <div class="grid grid-cols-2 gap-3">
            <StatTile v-if="can['lihat-populasi']" label="Populasi aktif" icon="users" :value="num(population.total, 0)" :hint="`ekor, ${population.cycles} siklus`" />
            <StatTile
                v-if="can['lihat-populasi']"
                label="Mati hari ini"
                icon="heart"
                :value="num(population.dead_today, 0)"
                :hint="`Bulan ini ${num(population.dead_month, 0)} ekor`"
                :tone="population.dead_today > 0 ? 'danger' : 'default'"
            />
            <StatTile v-if="feed.stock_value !== null" label="Nilai stok pakan" icon="banknotes" :value="rpShort(feed.stock_value)" hint="Metode FIFO" />
            <StatTile v-if="feed.cost_month !== null" label="Biaya pakan" icon="calculator" :value="rpShort(feed.cost_month)" hint="Bulan ini, sudah diposting" />
        </div>

        <!-- Stok pakan -->
        <section v-if="can['lihat-stok']" class="surface overflow-hidden" aria-labelledby="stock-title">
            <div class="flex items-center justify-between px-4 pt-4 pb-1">
                <h2 id="stock-title" class="font-semibold">Stok pakan</h2>
                <Link href="/stok" class="flex min-h-11 items-center text-sm font-semibold text-brand-800 underline-offset-4 active:underline">Lihat semua</Link>
            </div>
            <ul class="divide-y divide-stone-200">
                <li v-for="item in feed.items" :key="item.id" class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ item.name }}</p>
                        <p class="text-xs text-stone-600">Minimum {{ qty(item.min_stock, item.unit, 0) }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge v-if="item.is_low" status="danger" label="Menipis" />
                        <span class="font-semibold tabular-nums" :class="item.is_low ? 'text-red-700' : 'text-stone-900'">{{ qty(item.quantity, item.unit, 0) }}</span>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
