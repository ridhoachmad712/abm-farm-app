<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '../Components/Icon.vue';
import BottomSheet from '../Components/BottomSheet.vue';

const page = usePage();
const can = computed(() => page.props.can ?? {});
const url = computed(() => page.url);

const nav = computed(() => [
    { href: '/', label: 'Beranda', icon: 'home', match: (u) => u === '/' || u.startsWith('/?') },
    can.value['lihat-populasi'] && { href: '/siklus', label: 'Populasi', icon: 'users', match: (u) => u.startsWith('/siklus') || u.startsWith('/mutasi') },
    { fab: true },
    can.value['lihat-stok'] && { href: '/stok', label: 'Stok', icon: 'cube', match: (u) => u.startsWith('/stok') || u.startsWith('/penerimaan') || u.startsWith('/pemakaian') },
    { href: '/menu', label: 'Menu', icon: 'menu', match: (u) => u.startsWith('/menu') || u.startsWith('/master') },
].filter(Boolean));

const quickActions = computed(() => [
    can.value['kelola-pemakaian'] && { href: '/pemakaian/baru', icon: 'upload', title: 'Laporan pemakaian pakan', text: 'Catat realisasi pakan hari ini' },
    can.value['catat-mutasi'] && { href: '/siklus', icon: 'heart', title: 'Kematian / afkir', text: 'Pilih siklus, lalu catat mutasi' },
    can.value['kelola-penerimaan'] && { href: '/penerimaan/baru', icon: 'inbox', title: 'Penerimaan pakan', text: 'Catat pakan yang datang dari vendor' },
    can.value['kelola-siklus'] && { href: '/siklus/baru', icon: 'plus', title: 'Check-in ayam', text: 'Ayam baru masuk kandang' },
].filter(Boolean));

const sheetOpen = ref(false);

// Notifikasi singkat dari server (flash).
const toast = ref(null);
let timer;
watch(
    () => page.props.flash,
    (flash) => {
        const msg = flash?.error ? { type: 'error', text: flash.error } : flash?.success ? { type: 'success', text: flash.success } : null;
        if (!msg) return;
        toast.value = msg;
        clearTimeout(timer);
        timer = setTimeout(() => (toast.value = null), msg.type === 'error' ? 6000 : 3000);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="mx-auto flex min-h-dvh max-w-lg flex-col bg-stone-100 sm:border-x sm:border-stone-200 sm:shadow-sm">
        <main class="flex-1 pb-28">
            <slot />
        </main>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="-translate-y-4 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="-translate-y-4 opacity-0"
        >
            <div v-if="toast" class="pt-safe fixed inset-x-0 top-0 z-50 mx-auto max-w-lg px-3 pt-3" role="status" @click="toast = null">
                <div
                    class="flex items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium shadow-lg"
                    :class="toast.type === 'error' ? 'bg-red-600 text-white' : 'bg-stone-900 text-white'"
                >
                    <Icon :name="toast.type === 'error' ? 'warning' : 'check-circle'" class="mt-0.5 size-5 shrink-0" />
                    <span>{{ toast.text }}</span>
                </div>
            </div>
        </Transition>

        <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 mx-auto max-w-lg border-t border-stone-200 bg-white/95 backdrop-blur">
            <ul class="flex items-end justify-around px-2">
                <li v-for="(item, i) in nav" :key="i" class="flex-1">
                    <button
                        v-if="item.fab"
                        type="button"
                        class="mx-auto -mt-6 flex size-14 items-center justify-center rounded-full bg-brand-500 text-white shadow-lg shadow-brand-500/40 active:scale-95"
                        aria-label="Lapor"
                        @click="sheetOpen = true"
                    >
                        <Icon name="plus" class="size-7" />
                    </button>
                    <Link
                        v-else
                        :href="item.href"
                        class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                        :class="item.match(url) ? 'text-brand-600' : 'text-stone-500'"
                    >
                        <Icon :name="item.icon" class="size-6" />
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </nav>

        <BottomSheet v-model:open="sheetOpen" title="Mau mencatat apa?">
            <div v-if="quickActions.length" class="flex flex-col gap-2">
                <Link
                    v-for="a in quickActions"
                    :key="a.href + a.title"
                    :href="a.href"
                    class="flex items-center gap-3 rounded-2xl border border-stone-200 p-3 active:bg-stone-50"
                    @click="sheetOpen = false"
                >
                    <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <Icon :name="a.icon" class="size-6" />
                    </span>
                    <span class="flex-1">
                        <span class="block font-semibold">{{ a.title }}</span>
                        <span class="block text-sm text-stone-500">{{ a.text }}</span>
                    </span>
                    <Icon name="chevron-right" class="size-5 text-stone-400" />
                </Link>
            </div>
            <p v-else class="py-4 text-center text-sm text-stone-500">Peran Anda belum memiliki akses pencatatan.</p>
        </BottomSheet>
    </div>
</template>
