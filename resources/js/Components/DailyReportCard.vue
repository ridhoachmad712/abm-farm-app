<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, CircleCheck, Clock } from '@lucide/vue';
import { Progress } from '@/Components/ui/progress';

/** Tugas laporan harian per kandang: berapa yang sudah melapor, dan tombol untuk yang belum. */
const props = defineProps({
    title: { type: String, required: true },
    houses: { type: Array, required: true }, // [{ id, name, reported }]
    createHref: { type: String, required: true }, // mis. "/pemakaian/baru"
});

const id = `report-${Math.random().toString(36).slice(2, 8)}`;
const unreported = computed(() => props.houses.filter((h) => !h.reported));
const reportedCount = computed(() => props.houses.length - unreported.value.length);
const reportedPct = computed(() => (props.houses.length ? Math.round((reportedCount.value / props.houses.length) * 100) : 100));
</script>

<template>
    <section class="surface p-4" :aria-labelledby="id">
        <div class="flex items-center gap-3">
            <component :is="unreported.length ? Clock : CircleCheck" class="size-6 shrink-0" :class="unreported.length ? 'text-amber-700' : 'text-emerald-700'" aria-hidden="true" />
            <div class="flex-1">
                <h2 :id="id" class="font-semibold">{{ title }}</h2>
                <p class="text-sm text-stone-600">{{ reportedCount }} dari {{ houses.length }} kandang sudah melapor</p>
            </div>
        </div>
        <Progress :model-value="reportedPct" class="mt-3 h-2 bg-stone-200" :class="unreported.length ? '[&>*]:bg-amber-600' : '[&>*]:bg-emerald-700'" :aria-label="`${reportedPct}% kandang sudah melapor`" />
        <div v-if="unreported.length" class="mt-4 flex flex-col gap-2">
            <Link
                v-for="h in unreported"
                :key="h.id"
                :href="`${createHref}?house_id=${h.id}`"
                class="flex min-h-12 items-center justify-between rounded-xl bg-brand-700 px-4 font-semibold text-white transition-colors active:bg-brand-800"
            >
                Isi laporan {{ h.name }}
                <ChevronRight class="size-5" aria-hidden="true" />
            </Link>
        </div>
    </section>
</template>
