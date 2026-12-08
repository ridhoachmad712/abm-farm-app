<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Banknote, ChevronRight, ClipboardList, Egg, Inbox, TriangleAlert } from '@lucide/vue';
import DailyReportCard from '../Components/DailyReportCard.vue';
import StatTile from '../Components/StatTile.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import { dateLong, eggs as eggCount, num, pct, qty, rpShort } from '../lib/format';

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
    eggs: Object,
    sales: Object,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.can);
const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
});
const perTray = computed(() => page.props.farm.eggs_per_tray);
const eggChange = computed(() => (props.eggs.yesterday ? ((props.eggs.today - props.eggs.yesterday) / props.eggs.yesterday) * 100 : null));

const attention = computed(() =>
    [
        props.pending.usages && can.value['lihat-pemakaian'] && { href: '/pemakaian?status=draft', icon: ClipboardList, text: `${props.pending.usages} pemakaian menunggu posting`, danger: false },
        props.pending.receipts && can.value['lihat-penerimaan'] && { href: '/penerimaan?status=draft', icon: Inbox, text: `${props.pending.receipts} penerimaan menunggu posting`, danger: false },
        props.eggs.pending && can.value['lihat-produksi-telur'] && { href: '/produksi-telur?status=draft', icon: Egg, text: `${props.eggs.pending} laporan produksi telur menunggu posting`, danger: false },
        props.sales?.drafts && { href: '/penjualan?filter=draft', icon: Banknote, text: `${props.sales.drafts} penjualan belum diposting`, danger: false },
        props.sales?.overdue && { href: '/penjualan?filter=piutang', icon: TriangleAlert, text: `${props.sales.overdue} piutang lewat jatuh tempo`, danger: true },
        props.feed.low_count && { href: '/stok', icon: TriangleAlert, text: `${props.feed.low_count} bahan di bawah stok minimum`, danger: true },
    ].filter(Boolean),
);
</script>

<template>
    <Head title="Beranda" />

    <header class="pt-safe">
        <div class="flex items-center justify-between gap-3 px-4 pt-8 pb-5">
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
        <DailyReportCard v-if="can['kelola-produksi-telur'] && eggs.houses.length" title="Laporan telur hari ini" :houses="eggs.houses" create-href="/produksi-telur/baru" />
        <DailyReportCard v-if="can['kelola-pemakaian'] && housesToReport.length" title="Laporan pakan hari ini" :houses="housesToReport" create-href="/pemakaian/baru" />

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
            <StatTile
                v-if="can['lihat-produksi-telur']"
                class="col-span-2"
                label="Telur hari ini"
                icon="egg"
                :value="`${num(eggs.today, 0)} butir`"
                :hint="`${eggCount(eggs.today, perTray)}${eggChange !== null ? `, ${pct(eggChange, 1)} dari kemarin` : ''}`"
            />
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

        <!-- Penjualan: nilai jual, uang masuk, dan piutang ditampilkan terpisah -->
        <section v-if="sales" class="surface p-4" aria-labelledby="sales-title">
            <div class="flex items-center justify-between">
                <h2 id="sales-title" class="font-semibold">Penjualan bulan ini</h2>
                <Link href="/penjualan" class="flex min-h-11 items-center text-sm font-semibold text-brand-800 underline-offset-4 active:underline">Lihat semua</Link>
            </div>
            <dl class="mt-1 grid grid-cols-3 gap-2">
                <div>
                    <dt class="text-xs text-stone-600">Nilai penjualan</dt>
                    <dd class="font-bold tabular-nums">{{ rpShort(sales.month_total) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Uang diterima</dt>
                    <dd class="font-bold text-emerald-800 tabular-nums">{{ rpShort(sales.month_received) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Piutang</dt>
                    <dd class="font-bold tabular-nums" :class="sales.receivable > 0 ? 'text-amber-800' : ''">{{ rpShort(sales.receivable) }}</dd>
                </div>
            </dl>
        </section>

        <!-- Stok telur -->
        <section v-if="can['lihat-stok-telur']" class="surface overflow-hidden" aria-labelledby="egg-stock-title">
            <div class="flex items-center justify-between px-4 pt-4 pb-1">
                <h2 id="egg-stock-title" class="font-semibold">Stok telur</h2>
                <Link href="/stok-telur" class="flex min-h-11 items-center text-sm font-semibold text-brand-800 underline-offset-4 active:underline">Lihat semua</Link>
            </div>
            <ul class="divide-y divide-stone-200">
                <li v-for="s in eggs.stock" :key="s.value" class="flex items-center justify-between gap-3 px-4 py-3">
                    <p class="font-medium">{{ s.label }}</p>
                    <span class="font-semibold tabular-nums">{{ eggCount(s.quantity, perTray) }}</span>
                </li>
            </ul>
        </section>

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
