<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import Card from '../../../Components/Card.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import SubmitBar from '../../../Components/SubmitBar.vue';
import EggComposition from '../../../Components/EggComposition.vue';
import { date, eggs, num, pct, today } from '../../../lib/format';

const props = defineProps({
    production: Object,
    defaults: Object,
    houses: Array,
    recent: Array,
});

const perTray = computed(() => usePage().props.farm.eggs_per_tray);
const editing = computed(() => !!props.production);

const form = useForm({
    production_date: props.production?.production_date ?? today(),
    house_id: props.production?.house_id ?? props.defaults?.house_id ?? props.houses[0]?.id ?? null,
    grade_a: props.production?.grade_a ?? null,
    grade_b: props.production?.grade_b ?? null,
    grade_c: props.production?.grade_c ?? null,
    cracked: props.production?.cracked ?? null,
    notes: props.production?.notes ?? '',
});

const fields = [
    { key: 'grade_a', value: 'a', label: 'Grade A' },
    { key: 'grade_b', value: 'b', label: 'Grade B' },
    { key: 'grade_c', value: 'c', label: 'Grade C' },
    { key: 'cracked', value: 'pecah', label: 'Pecah/rusak' },
];

const n = (v) => Math.max(0, Math.trunc(Number(v) || 0));
const total = computed(() => fields.reduce((s, f) => s + n(form[f.key]), 0));
const saleable = computed(() => n(form.grade_a) + n(form.grade_b) + n(form.grade_c));
const grades = computed(() => fields.map((f) => ({ value: f.value, label: f.label, quantity: n(form[f.key]) })));

const house = computed(() => props.houses.find((h) => h.id === Number(form.house_id)));
// Angka turunan baru berarti setelah ada isian; sebelum itu tampil "-", bukan 0% atau -100%.
const henDay = computed(() => (total.value && house.value?.population ? (total.value / house.value.population) * 100 : null));

/** Laporan kandang yang sama pada hari sebelumnya, untuk perbandingan. */
const previous = computed(() => {
    if (!form.production_date || !form.house_id) return null;
    const d = new Date(form.production_date + 'T00:00:00');
    d.setDate(d.getDate() - 1);
    const pad = (x) => String(x).padStart(2, '0');
    const key = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    return props.recent.find((r) => r.house_id === Number(form.house_id) && r.date === key && r.id !== props.production?.id) ?? null;
});
const change = computed(() => (total.value && previous.value?.total ? ((total.value - previous.value.total) / previous.value.total) * 100 : null));

const submit = () => (editing.value ? form.put(`/produksi-telur/${props.production.id}`) : form.post('/produksi-telur'));
</script>

<template>
    <Head :title="editing ? 'Ubah produksi' : 'Laporan produksi telur'" />
    <PageHeader :title="editing ? 'Ubah produksi' : 'Laporan produksi telur'" :subtitle="production?.number" :back="editing ? `/produksi-telur/${production.id}` : '/produksi-telur'" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <Card>
            <div class="grid grid-cols-2 gap-3">
                <TextInput v-model="form.production_date" label="Tanggal" type="date" :max="today()" :error="form.errors.production_date" required />
                <SelectInput v-model="form.house_id" label="Kandang" :options="houses" :allow-empty="false" :error="form.errors.house_id" required />
            </div>
        </Card>

        <Card title="Jumlah telur hari ini">
            <p class="mb-3 text-sm text-stone-600">Isi dalam butir. Telur yang dihasilkan hari ini, bukan stok yang tersedia.</p>
            <div class="grid grid-cols-2 gap-3">
                <div v-for="f in fields" :key="f.key">
                    <TextInput
                        v-model="form[f.key]"
                        :label="f.label"
                        type="number"
                        inputmode="numeric"
                        min="0"
                        step="1"
                        suffix="butir"
                        :error="form.errors[f.key]"
                        :hint="n(form[f.key]) ? eggs(n(form[f.key]), perTray) : null"
                    />
                </div>
            </div>
        </Card>

        <section class="surface p-4" aria-live="polite" aria-labelledby="summary-title">
            <h2 id="summary-title" class="font-semibold">Ringkasan</h2>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-stone-600">Total produksi</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ num(total, 0) }} butir</dd>
                    <dd class="text-stone-700">{{ eggs(total, perTray) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Utuh, layak jual</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ num(saleable, 0) }} butir</dd>
                    <dd class="text-stone-700">{{ eggs(saleable, perTray) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Produksi per ekor (HD)</dt>
                    <dd class="font-semibold tabular-nums">{{ henDay !== null ? num(henDay, 1) + '%' : '-' }}</dd>
                    <dd v-if="house" class="text-xs text-stone-600">dari {{ num(house.population, 0) }} ekor hidup</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Dibanding kemarin</dt>
                    <dd class="font-semibold tabular-nums">
                        <template v-if="change !== null">{{ pct(change, 1) }}</template>
                        <template v-else>-</template>
                    </dd>
                    <dd class="text-xs text-stone-600">{{ previous ? `${num(previous.total, 0)} butir, ${date(previous.date)}` : 'Belum ada laporan kemarin' }}</dd>
                </div>
            </dl>
            <div class="mt-4 border-t border-stone-200 pt-4">
                <EggComposition :grades="grades" />
            </div>
        </section>

        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />

        <SubmitBar
            summary-label="Total produksi"
            :summary-value="`${num(total, 0)} butir`"
            :label="editing ? 'Simpan perubahan' : 'Simpan draft'"
            :loading="form.processing"
            :disabled="total === 0"
            note="Stok telur bertambah setelah laporan diposting Supervisor."
        />
    </form>
</template>
