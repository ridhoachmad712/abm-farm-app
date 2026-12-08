<script setup>
import { computed } from 'vue';
import { num } from '../lib/format';

/**
 * Komposisi grade sebagai satu batang bertumpuk plus legenda berangka.
 * Warna netral bertingkat untuk A/B/C; merah hanya untuk telur pecah karena itu kerugian.
 */
const props = defineProps({
    grades: { type: Array, required: true }, // [{ value, label, quantity }]
});

const colors = { a: 'bg-stone-800', b: 'bg-stone-500', c: 'bg-stone-300', pecah: 'bg-red-600' };
const total = computed(() => props.grades.reduce((s, g) => s + (Number(g.quantity) || 0), 0));
const rows = computed(() =>
    props.grades.map((g) => ({ ...g, pct: total.value ? ((Number(g.quantity) || 0) / total.value) * 100 : 0 })),
);
const summary = computed(() => rows.value.map((r) => `${r.label} ${num(r.pct, 1)}%`).join(', '));
</script>

<template>
    <div>
        <div class="flex h-3 overflow-hidden rounded-full bg-stone-200" role="img" :aria-label="total ? `Komposisi: ${summary}` : 'Belum ada data komposisi'">
            <div v-for="r in rows" v-show="r.pct > 0" :key="r.value" :class="colors[r.value]" :style="{ width: `${r.pct}%` }" />
        </div>
        <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm">
            <li v-for="r in rows" :key="r.value" class="flex items-center gap-2">
                <span class="size-2.5 shrink-0 rounded-full" :class="colors[r.value]" aria-hidden="true" />
                <span class="flex-1 text-stone-600">{{ r.label }}</span>
                <span class="font-semibold tabular-nums">{{ total ? num(r.pct, 1) + '%' : '-' }}</span>
            </li>
        </ul>
    </div>
</template>
