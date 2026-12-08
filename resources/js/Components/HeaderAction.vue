<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

/**
 * Tombol ikon bulat di bagian kanan judul halaman (tambah, ubah, riwayat).
 * Ukuran 44px agar mudah disentuh; label wajib karena tombol hanya berisi ikon.
 */
defineProps({
    href: { type: String, required: true },
    icon: { type: String, required: true },
    label: { type: String, required: true },
    primary: { type: Boolean, default: false },
});
</script>

<template>
    <Link
        :href="href"
        :aria-label="label"
        :title="label"
        class="flex size-11 items-center justify-center rounded-full transition-colors"
        :class="primary ? 'bg-brand-700 text-white active:bg-brand-800' : 'bg-white text-stone-700 ring-1 ring-stone-200 active:bg-stone-100'"
    >
        <Icon :name="icon" class="size-5" />
    </Link>
</template>
