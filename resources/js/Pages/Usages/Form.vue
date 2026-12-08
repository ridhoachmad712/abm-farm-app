<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Card from '../../Components/Card.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import SubmitBar from '../../Components/SubmitBar.vue';
import Icon from '../../Components/Icon.vue';
import { num, pct, qty, today } from '../../lib/format';

const props = defineProps({
    usage: Object,
    defaults: Object,
    houses: Array,
    formulations: Array,
    items: Array,
    tolerance: Number,
});

const editing = computed(() => !!props.usage);
const itemById = computed(() => Object.fromEntries(props.items.map((i) => [i.id, i])));
const formulationOptions = computed(() => props.formulations.map((f) => ({ id: f.id, name: `${f.name} (v${f.version}, ${num(f.grams_per_bird, 2)} g/ekor)` })));

const form = useForm({
    usage_date: props.usage?.usage_date ?? today(),
    house_id: props.usage?.house_id ?? props.defaults?.house_id ?? props.houses[0]?.id ?? null,
    feed_formulation_id: props.usage?.feed_formulation_id ?? null,
    notes: props.usage?.notes ?? '',
    lines: props.usage?.lines?.map((l) => ({ ...l })) ?? [],
});

const target = ref({ population: props.usage?.population ?? null, total_kg: null, loading: false, failed: false });

async function loadTarget() {
    if (!form.usage_date) return;
    target.value.loading = true;
    target.value.failed = false;
    const params = new URLSearchParams({ usage_date: form.usage_date });
    if (form.house_id) params.set('house_id', form.house_id);
    if (form.feed_formulation_id) params.set('feed_formulation_id', form.feed_formulation_id);
    try {
        const res = await fetch(`/pemakaian/target?${params}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const data = await res.json();
        target.value = { population: data.population, total_kg: data.total_kg, loading: false, failed: false };
        if (!form.feed_formulation_id && data.formulation) {
            form.feed_formulation_id = data.formulation.id; // memicu hitung ulang lewat watcher
            return;
        }
        mergeTargets(data.lines);
    } catch {
        target.value.loading = false;
        target.value.failed = true;
    }
}

/** Isi target per bahan; nilai aktual yang sudah diketik tidak ditimpa. */
function mergeTargets(lines) {
    const existing = Object.fromEntries(form.lines.map((l) => [l.feed_item_id, l]));
    const merged = lines.map((t) => ({
        feed_item_id: t.feed_item_id,
        target_quantity: t.target_quantity,
        actual_quantity: existing[t.feed_item_id]?.actual_quantity ?? null,
        variance_note: existing[t.feed_item_id]?.variance_note ?? '',
    }));
    const extra = form.lines.filter((l) => l.feed_item_id && !lines.some((t) => t.feed_item_id === l.feed_item_id)).map((l) => ({ ...l, target_quantity: null }));
    form.lines = [...merged, ...extra];
}

watch(() => [form.usage_date, form.house_id, form.feed_formulation_id], loadTarget);
onMounted(() => {
    if (!editing.value || form.feed_formulation_id) loadTarget();
});

function variance(line) {
    const t = Number(line.target_quantity);
    const a = Number(line.actual_quantity);
    if (!t || line.actual_quantity === null || line.actual_quantity === '') return null;
    return ((a - t) / t) * 100;
}
const exceeds = (line) => Math.abs(variance(line) ?? 0) > props.tolerance;

function fillWithTarget() {
    form.lines.forEach((l) => {
        if (l.target_quantity !== null && (l.actual_quantity === null || l.actual_quantity === '')) l.actual_quantity = l.target_quantity;
    });
}
const addLine = () => form.lines.push({ feed_item_id: null, target_quantity: null, actual_quantity: null, variance_note: '' });
const removeLine = (i) => form.lines.splice(i, 1);
const totalActual = computed(() => form.lines.reduce((s, l) => s + (Number(l.actual_quantity) || 0), 0));
const availableItems = (current) => props.items.filter((i) => i.id === current || !form.lines.some((l) => l.feed_item_id === i.id));

const submit = () => (editing.value ? form.put(`/pemakaian/${props.usage.id}`) : form.post('/pemakaian'));
</script>

<template>
    <Head :title="editing ? 'Ubah pemakaian' : 'Laporan pemakaian'" />
    <PageHeader :title="editing ? 'Ubah pemakaian' : 'Laporan pemakaian pakan'" :subtitle="usage?.number" :back="editing ? `/pemakaian/${usage.id}` : '/pemakaian'" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <Card>
            <div class="flex flex-col gap-3">
                <div class="grid grid-cols-2 gap-3">
                    <TextInput v-model="form.usage_date" label="Tanggal" type="date" :max="today()" :error="form.errors.usage_date" required />
                    <SelectInput v-model="form.house_id" label="Kandang" :options="houses" placeholder="Seluruh peternakan" :error="form.errors.house_id" />
                </div>
                <SelectInput v-model="form.feed_formulation_id" label="Formulasi" :options="formulationOptions" placeholder="Tanpa formulasi" :error="form.errors.feed_formulation_id" />
            </div>
        </Card>

        <section class="surface bg-stone-50 p-4" aria-live="polite" aria-label="Target pakan">
            <div class="flex items-start gap-3">
                <Icon name="calculator" class="mt-0.5 size-6 shrink-0 text-stone-700" />
                <p v-if="target.loading" class="flex-1 text-sm text-stone-700">Menghitung target…</p>
                <div v-else-if="target.failed" class="flex-1 text-sm">
                    <p class="font-semibold text-red-700">Target gagal dihitung.</p>
                    <p class="text-stone-700">Periksa koneksi, lalu coba lagi. Laporan tetap bisa diisi manual.</p>
                </div>
                <dl v-else class="grid flex-1 grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt class="text-stone-600">Populasi acuan</dt>
                        <dd class="font-semibold tabular-nums">{{ target.population !== null ? num(target.population, 0) + ' ekor' : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-600">Target total</dt>
                        <dd class="font-semibold tabular-nums">{{ target.total_kg !== null ? qty(target.total_kg) : 'Pilih formulasi' }}</dd>
                    </div>
                </dl>
            </div>
            <Btn v-if="target.failed" size="sm" variant="secondary" block class="mt-3" @click="loadTarget">Coba lagi</Btn>
            <Btn v-else size="sm" variant="secondary" block class="mt-3" :disabled="target.loading || target.total_kg === null" @click="fillWithTarget">Isi sesuai target</Btn>
        </section>

        <p v-if="form.errors.lines" class="text-sm text-red-700">{{ form.errors.lines }}</p>

        <div v-for="(line, i) in form.lines" :key="i" class="surface p-4">
            <div class="flex items-start gap-2">
                <div class="flex-1">
                    <p v-if="line.target_quantity !== null" class="font-semibold">{{ itemById[line.feed_item_id]?.name }}</p>
                    <SelectInput
                        v-else
                        v-model="line.feed_item_id"
                        :options="availableItems(line.feed_item_id)"
                        placeholder="Pilih bahan"
                        :error="form.errors[`lines.${i}.feed_item_id`]"
                        required
                    />
                    <p v-if="line.target_quantity !== null" class="text-sm text-stone-600">Target {{ qty(line.target_quantity) }}</p>
                </div>
                <button v-if="line.target_quantity === null" type="button" class="flex size-11 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" aria-label="Hapus baris" @click="removeLine(i)">
                    <Icon name="trash" class="size-5" />
                </button>
            </div>
            <div class="mt-3 flex items-end gap-3">
                <div class="flex-1">
                    <TextInput v-model="line.actual_quantity" label="Aktual" type="number" inputmode="decimal" step="0.001" min="0" suffix="kg" :error="form.errors[`lines.${i}.actual_quantity`]" required />
                </div>
                <div v-if="variance(line) !== null" class="mb-1 rounded-lg px-2.5 py-1.5 text-sm font-semibold" :class="exceeds(line) ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-900'">
                    Selisih {{ pct(variance(line)) }}
                </div>
            </div>
            <div v-if="exceeds(line) || line.variance_note || form.errors[`lines.${i}.variance_note`]" class="mt-3">
                <TextArea
                    v-model="line.variance_note"
                    label="Keterangan selisih"
                    :rows="2"
                    :required="exceeds(line)"
                    :hint="`Wajib bila selisih lebih dari ${tolerance}%`"
                    :error="form.errors[`lines.${i}.variance_note`]"
                />
            </div>
        </div>

        <Btn variant="secondary" block @click="addLine"><Icon name="plus" class="size-5" /> Tambah bahan lain</Btn>

        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />

        <SubmitBar
            summary-label="Total aktual"
            :summary-value="qty(totalActual)"
            :label="editing ? 'Simpan perubahan' : 'Simpan draft'"
            :loading="form.processing"
            :disabled="!form.lines.length"
            note="Stok berkurang setelah laporan diposting."
        />
    </form>
</template>
