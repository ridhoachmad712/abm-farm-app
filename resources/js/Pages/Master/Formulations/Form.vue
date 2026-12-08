<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';
import Icon from '../../../Components/Icon.vue';
import { num, today } from '../../../lib/format';

const props = defineProps({ formulation: Object, items: Array });
const f = props.formulation;
const form = useForm({
    name: f?.name ?? '',
    phase: f?.phase ?? '',
    min_age_weeks: f?.min_age_weeks ?? null,
    max_age_weeks: f?.max_age_weeks ?? null,
    grams_per_bird: f?.grams_per_bird ?? null,
    effective_date: f?.effective_date ?? today(),
    version: f?.version ?? 1,
    is_active: f?.is_active ?? true,
    notes: f?.notes ?? '',
    lines: f?.lines?.map((l) => ({ ...l })) ?? [{ feed_item_id: null, percentage: null }],
});

const total = computed(() => Math.round(form.lines.reduce((s, l) => s + (Number(l.percentage) || 0), 0) * 1000) / 1000);
const ok = computed(() => Math.abs(total.value - 100) < 0.001);
const availableItems = (current) => props.items.filter((i) => i.id === current || !form.lines.some((l) => l.feed_item_id === i.id));
const submit = () => (f ? form.put(`/master/formulasi/${f.id}`) : form.post('/master/formulasi'));
</script>

<template>
    <Head :title="f ? 'Ubah formulasi' : 'Tambah formulasi'" />
    <PageHeader :title="f ? 'Ubah formulasi' : 'Tambah formulasi'" back="/master/formulasi" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <TextInput v-model="form.name" label="Nama formulasi" :error="form.errors.name" required />
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.phase" label="Fase" list="phases" :error="form.errors.phase" />
            <TextInput v-model="form.grams_per_bird" label="Kebutuhan" type="number" inputmode="decimal" step="0.01" suffix="g/ekor" :error="form.errors.grams_per_bird" required />
        </div>
        <datalist id="phases"><option>Starter</option><option>Grower</option><option>Pre-layer</option><option>Layer</option></datalist>
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.min_age_weeks" label="Umur dari" type="number" inputmode="numeric" suffix="mgg" :error="form.errors.min_age_weeks" />
            <TextInput v-model="form.max_age_weeks" label="Umur sampai" type="number" inputmode="numeric" suffix="mgg" :error="form.errors.max_age_weeks" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.effective_date" label="Berlaku mulai" type="date" :error="form.errors.effective_date" required />
            <TextInput v-model="form.version" label="Versi" type="number" inputmode="numeric" min="1" :error="form.errors.version" required />
        </div>

        <section class="surface p-4" aria-labelledby="composition-title">
            <div class="mb-3 flex items-center justify-between">
                <h2 id="composition-title" class="font-semibold">Komposisi bahan</h2>
                <span class="rounded-full px-2.5 py-0.5 text-sm font-bold" :class="ok ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-800'" aria-live="polite">
                    Total {{ num(total) }}%
                </span>
            </div>
            <div class="flex flex-col gap-3">
                <div v-for="(l, i) in form.lines" :key="i" class="flex items-start gap-2">
                    <div class="flex-1">
                        <SelectInput v-model="l.feed_item_id" :options="availableItems(l.feed_item_id)" placeholder="Bahan" :aria-label="`Bahan ${i + 1}`" :error="form.errors[`lines.${i}.feed_item_id`]" required />
                    </div>
                    <div class="w-28">
                        <TextInput v-model="l.percentage" type="number" inputmode="decimal" step="0.001" suffix="%" :aria-label="`Persentase bahan ${i + 1}`" :error="form.errors[`lines.${i}.percentage`]" required />
                    </div>
                    <button v-if="form.lines.length > 1" type="button" class="flex size-12 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" :aria-label="`Hapus bahan ${i + 1}`" @click="form.lines.splice(i, 1)">
                        <Icon name="trash" class="size-5" />
                    </button>
                </div>
            </div>
            <p v-if="form.errors.lines" class="mt-2 text-sm text-red-700">{{ form.errors.lines }}</p>
            <p v-else-if="!ok" class="mt-2 text-sm text-stone-700">Total harus tepat 100% sebelum disimpan.</p>
            <Btn variant="secondary" size="sm" class="mt-3" @click="form.lines.push({ feed_item_id: null, percentage: null })"><Icon name="plus" class="size-4" /> Tambah bahan</Btn>
        </section>

        <Toggle v-model="form.is_active" label="Aktif" hint="Formulasi aktif dipakai untuk menghitung target pakan." />
        <TextArea v-model="form.notes" label="Catatan / persetujuan" :rows="2" :error="form.errors.notes" />
        <Btn type="submit" block :loading="form.processing" :disabled="!ok">Simpan</Btn>
    </form>
</template>
