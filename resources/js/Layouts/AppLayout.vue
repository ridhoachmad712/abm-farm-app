<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Toaster, toast } from 'vue-sonner';
import 'vue-sonner/style.css';
import { Banknote, Bird, Boxes, ChevronRight, CircleMinus, ClipboardList, Egg, HeartCrack, House, LayoutGrid, PackagePlus, Plus, Users } from '@lucide/vue';
import BottomSheet from '../Components/BottomSheet.vue';

const page = usePage();
const can = computed(() => page.props.can ?? {});
const url = computed(() => page.url);

const nav = computed(() => [
    { href: '/', label: 'Beranda', icon: House, match: (u) => u === '/' || u.startsWith('/?') },
    // Slot kedua: Populasi untuk tim kandang; Penjualan untuk peran yang tidak mengurus populasi.
    can.value['lihat-populasi']
        ? { href: '/siklus', label: 'Populasi', icon: Users, match: (u) => u.startsWith('/siklus') || u.startsWith('/mutasi') }
        : can.value['lihat-penjualan'] && { href: '/penjualan', label: 'Penjualan', icon: Banknote, match: (u) => u.startsWith('/penjualan') },
    { fab: true },
    (can.value['lihat-stok'] || can.value['lihat-stok-telur']) && {
        href: can.value['lihat-stok'] ? '/stok' : '/stok-telur',
        label: 'Stok',
        icon: Boxes,
        match: (u) => ['/stok', '/penerimaan', '/pemakaian', '/produksi-telur'].some((p) => u.startsWith(p)),
    },
    { href: '/menu', label: 'Menu', icon: LayoutGrid, match: (u) => u.startsWith('/menu') || u.startsWith('/master') },
].filter(Boolean));

const quickActions = computed(() => [
    can.value['kelola-penjualan'] && { href: '/penjualan/baru', icon: Banknote, title: 'Penjualan telur', text: 'Catat telur yang dijual ke pelanggan' },
    can.value['kelola-produksi-telur'] && { href: '/produksi-telur/baru', icon: Egg, title: 'Produksi telur', text: 'Catat telur hari ini per grade' },
    can.value['kelola-pemakaian'] && { href: '/pemakaian/baru', icon: ClipboardList, title: 'Laporan pemakaian pakan', text: 'Catat realisasi pakan hari ini' },
    can.value['catat-mutasi'] && { href: '/siklus', icon: HeartCrack, title: 'Kematian atau afkir', text: 'Pilih siklus, lalu catat mutasi' },
    can.value['kelola-penerimaan'] && { href: '/penerimaan/baru', icon: PackagePlus, title: 'Penerimaan pakan', text: 'Catat pakan yang datang dari vendor' },
    can.value['catat-stok-telur'] && { href: '/stok-telur/catat', icon: CircleMinus, title: 'Telur keluar atau penyesuaian', text: 'Rusak, pemakaian internal, hitung ulang' },
    can.value['kelola-siklus'] && { href: '/siklus/baru', icon: Bird, title: 'Check-in ayam', text: 'Ayam baru masuk kandang' },
].filter(Boolean));

const sheetOpen = ref(false);

// Notifikasi singkat dari server (flash) ditampilkan sebagai toast.
watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.error) {
            toast.error(flash.error, { duration: 6000 });
        } else if (flash?.success) {
            toast.success(flash.success);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="mx-auto flex min-h-dvh max-w-lg flex-col bg-stone-100 sm:border-x sm:border-stone-200">
        <main class="flex-1 pb-28">
            <slot />
        </main>

        <Toaster position="top-center" rich-colors close-button :offset="16" />

        <!-- Satu-satunya elemen berefek kaca: navigasi tetap terbaca saat isi halaman menggulir di bawahnya. -->
        <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 mx-auto max-w-lg border-t border-stone-200 bg-white/90 backdrop-blur-md" aria-label="Navigasi utama">
            <ul class="flex items-end justify-around px-2">
                <li v-for="(item, i) in nav" :key="i" class="flex-1">
                    <button
                        v-if="item.fab"
                        type="button"
                        class="mx-auto -mt-5 flex flex-col items-center gap-1 pb-2 text-xs font-semibold text-brand-800"
                        aria-haspopup="dialog"
                        @click="sheetOpen = true"
                    >
                        <span class="flex size-13 items-center justify-center rounded-full bg-brand-700 text-white shadow-lg ring-4 ring-white transition-colors active:bg-brand-800">
                            <Plus class="size-7" :stroke-width="2.5" aria-hidden="true" />
                        </span>
                        Lapor
                    </button>
                    <Link
                        v-else
                        :href="item.href"
                        class="flex min-h-14 flex-col items-center justify-center gap-1 py-2 text-xs font-semibold"
                        :class="item.match(url) ? 'text-brand-800' : 'text-stone-600'"
                        :aria-current="item.match(url) ? 'page' : undefined"
                    >
                        <span class="flex h-7 w-12 items-center justify-center rounded-full transition-colors" :class="item.match(url) ? 'bg-brand-100' : ''">
                            <component :is="item.icon" class="size-5" aria-hidden="true" />
                        </span>
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </nav>

        <BottomSheet v-model:open="sheetOpen" title="Mau mencatat apa?">
            <ul v-if="quickActions.length" class="surface divide-y divide-stone-200 overflow-hidden">
                <li v-for="a in quickActions" :key="a.href + a.title">
                    <Link :href="a.href" class="flex min-h-16 items-center gap-3 px-4 py-3 transition-colors active:bg-stone-100" @click="sheetOpen = false">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800">
                            <component :is="a.icon" class="size-6" aria-hidden="true" />
                        </span>
                        <span class="flex-1">
                            <span class="block font-semibold">{{ a.title }}</span>
                            <span class="block text-sm text-stone-600">{{ a.text }}</span>
                        </span>
                        <ChevronRight class="size-5 text-stone-500" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
            <p v-else class="py-4 text-center text-sm text-stone-600">Peran Anda belum memiliki akses pencatatan. Minta Owner menambahkan peran yang sesuai.</p>
        </BottomSheet>
    </div>
</template>
