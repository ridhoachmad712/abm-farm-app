<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '../Components/Icon.vue';
import Card from '../Components/Card.vue';
import StatTile from '../Components/StatTile.vue';
import { dateLong, num, qty, rpShort } from '../lib/format';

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
</script>

<template>
    <Head title="Beranda" />
    <div class="pt-safe bg-gradient-to-b from-brand-500 to-brand-600 px-4 pt-5 pb-16 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-white/80">{{ greeting }},</p>
                <h1 class="text-xl font-bold">{{ user.name }}</h1>
                <p class="mt-0.5 text-xs text-white/80">{{ user.roles.join(' · ') }}</p>
            </div>
            <Link href="/menu" class="flex size-11 items-center justify-center rounded-full bg-white/20 text-base font-bold" aria-label="Menu akun">
                {{ user.name.charAt(0) }}
            </Link>
        </div>
        <p class="mt-4 text-sm font-medium text-white/90">{{ dateLong(today) }}</p>
    </div>

    <div class="-mt-12 flex flex-col gap-4 px-4">
        <!-- Laporan hari ini -->
        <Card v-if="can['kelola-pemakaian'] && housesToReport.length">
            <div class="flex items-start gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl" :class="unreported.length ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'">
                    <Icon :name="unreported.length ? 'clock' : 'check-circle'" class="size-6" />
                </span>
                <div class="flex-1">
                    <p class="font-semibold">Laporan pakan hari ini</p>
                    <p class="text-sm text-stone-500">
                        {{ unreported.length ? `${unreported.length} kandang belum melapor` : 'Semua kandang sudah melapor' }}
                    </p>
                </div>
            </div>
            <div v-if="unreported.length" class="mt-3 flex flex-col gap-2">
                <Link
                    v-for="h in unreported"
                    :key="h.id"
                    :href="`/pemakaian/baru?house_id=${h.id}`"
                    class="flex items-center justify-between rounded-xl bg-brand-50 px-3 py-2.5 font-medium text-brand-900 active:bg-brand-100"
                >
                    Isi laporan {{ h.name }}
                    <Icon name="chevron-right" class="size-5" />
                </Link>
            </div>
        </Card>

        <div class="grid grid-cols-2 gap-3">
            <StatTile v-if="can['lihat-populasi']" label="Populasi aktif" icon="users" :value="num(population.total, 0)" :hint="`ekor · ${population.cycles} siklus`" />
            <StatTile
                v-if="can['lihat-populasi']"
                label="Mati hari ini"
                icon="heart"
                :value="num(population.dead_today, 0)"
                :hint="`Bulan ini ${num(population.dead_month, 0)} ekor`"
                :tone="population.dead_today > 0 ? 'danger' : 'default'"
            />
            <StatTile v-if="feed.stock_value !== null" label="Nilai stok pakan" icon="banknotes" :value="rpShort(feed.stock_value)" hint="Metode FIFO" />
            <StatTile v-if="feed.cost_month !== null" label="Biaya pakan" icon="calculator" :value="rpShort(feed.cost_month)" hint="Bulan ini (diposting)" />
        </div>

        <!-- Perlu tindakan -->
        <Card v-if="pending.usages || pending.receipts || feed.low_count" title="Perlu perhatian" :padded="false">
            <div class="divide-y divide-stone-100">
                <Link v-if="pending.usages && can['lihat-pemakaian']" href="/pemakaian?status=draft" class="flex items-center gap-3 px-4 py-3 active:bg-stone-50">
                    <Icon name="upload" class="size-5 text-amber-600" />
                    <span class="flex-1 text-sm">{{ pending.usages }} pemakaian menunggu posting</span>
                    <Icon name="chevron-right" class="size-5 text-stone-400" />
                </Link>
                <Link v-if="pending.receipts && can['lihat-penerimaan']" href="/penerimaan?status=draft" class="flex items-center gap-3 px-4 py-3 active:bg-stone-50">
                    <Icon name="inbox" class="size-5 text-amber-600" />
                    <span class="flex-1 text-sm">{{ pending.receipts }} penerimaan menunggu posting</span>
                    <Icon name="chevron-right" class="size-5 text-stone-400" />
                </Link>
                <Link v-if="feed.low_count" href="/stok" class="flex items-center gap-3 px-4 py-3 active:bg-stone-50">
                    <Icon name="warning" class="size-5 text-red-600" />
                    <span class="flex-1 text-sm">{{ feed.low_count }} bahan di bawah stok minimum</span>
                    <Icon name="chevron-right" class="size-5 text-stone-400" />
                </Link>
            </div>
        </Card>

        <Card v-if="can['lihat-stok']" title="Stok pakan" :padded="false">
            <template #action>
                <Link href="/stok" class="text-sm font-semibold text-brand-600">Lihat semua</Link>
            </template>
            <div class="flex flex-col gap-3 p-4">
                <div v-for="item in feed.items" :key="item.id">
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-medium">{{ item.name }}</span>
                        <span :class="item.is_low ? 'font-semibold text-red-600' : 'text-stone-600'">{{ qty(item.quantity, item.unit, 0) }}</span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-stone-100">
                        <div
                            class="h-full rounded-full"
                            :class="item.is_low ? 'bg-red-500' : 'bg-emerald-500'"
                            :style="{ width: Math.min(100, item.min_stock > 0 ? (item.quantity / (item.min_stock * 4)) * 100 : 100) + '%' }"
                        />
                    </div>
                </div>
            </div>
        </Card>
    </div>
</template>
