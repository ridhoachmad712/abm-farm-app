<script setup>
import Btn from './Btn.vue';

/**
 * Bilah simpan yang menempel di atas navigasi bawah pada formulir panjang.
 * Dibuat satu baris (ringkasan di kiri, tombol di kanan) agar tidak menutupi isian.
 * Keterangan tambahan tampil di bawah bilah dan ikut menggulir.
 */
defineProps({
    summaryLabel: { type: String, default: null },
    summaryValue: { type: String, default: null },
    label: { type: String, default: 'Simpan' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    note: { type: String, default: null },
});
</script>

<template>
    <div>
        <div class="sticky bottom-28 z-10 flex items-center gap-3 rounded-2xl bg-white p-2 pl-4 shadow-lg ring-1 ring-stone-200">
            <div v-if="summaryLabel" class="min-w-0 flex-1" aria-live="polite">
                <p class="text-xs text-stone-600">{{ summaryLabel }}</p>
                <p class="truncate font-bold tabular-nums">{{ summaryValue }}</p>
            </div>
            <Btn type="submit" :block="!summaryLabel" :loading="loading" :disabled="disabled" class="shrink-0">{{ label }}</Btn>
        </div>
        <p v-if="note" class="mt-2 text-center text-xs text-stone-600">{{ note }}</p>
    </div>
</template>
