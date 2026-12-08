<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Card from '../../Components/Card.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import { rp, today } from '../../lib/format';

const props = defineProps({ receipt: Object, items: Array, vendors: Array });
const editing = computed(() => !!props.receipt);

const blankLine = () => ({ feed_item_id: null, quantity: null, unit_price: null, extra_cost: null });
const form = useForm({
    receipt_date: props.receipt?.receipt_date ?? today(),
    vendor_id: props.receipt?.vendor_id ?? null,
    invoice_number: props.receipt?.invoice_number ?? '',
    invoice_date: props.receipt?.invoice_date ?? '',
    notes: props.receipt?.notes ?? '',
    lines: props.receipt?.lines?.map((l) => ({ ...l })) ?? [blankLine()],
});

const lineTotal = (l) => (Number(l.quantity) || 0) * (Number(l.unit_price) || 0) + (Number(l.extra_cost) || 0);
const total = computed(() => form.lines.reduce((s, l) => s + lineTotal(l), 0));
const availableItems = (current) => props.items.filter((i) => i.id === current || !form.lines.some((l) => l.feed_item_id === i.id));

const submit = () => (editing.value ? form.put(`/penerimaan/${props.receipt.id}`) : form.post('/penerimaan'));
</script>

<template>
    <Head :title="editing ? 'Ubah penerimaan' : 'Penerimaan pakan'" />
    <PageHeader :title="editing ? 'Ubah penerimaan' : 'Penerimaan pakan'" :subtitle="receipt?.number" :back="editing ? `/penerimaan/${receipt.id}` : '/penerimaan'" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <Card>
            <div class="flex flex-col gap-3">
                <div class="grid grid-cols-2 gap-3">
                    <TextInput v-model="form.receipt_date" label="Tanggal terima" type="date" :max="today()" :error="form.errors.receipt_date" required />
                    <SelectInput v-model="form.vendor_id" label="Vendor" :options="vendors" placeholder="Tanpa vendor" :error="form.errors.vendor_id" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <TextInput v-model="form.invoice_number" label="No. faktur" :error="form.errors.invoice_number" />
                    <TextInput v-model="form.invoice_date" label="Tgl faktur" type="date" :error="form.errors.invoice_date" />
                </div>
            </div>
        </Card>

        <p v-if="form.errors.lines" class="text-sm text-red-600">{{ form.errors.lines }}</p>

        <div v-for="(line, i) in form.lines" :key="i" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
            <div class="flex items-start gap-2">
                <div class="flex-1">
                    <SelectInput v-model="line.feed_item_id" :label="`Bahan ${i + 1}`" :options="availableItems(line.feed_item_id)" placeholder="Pilih bahan" :error="form.errors[`lines.${i}.feed_item_id`]" required />
                </div>
                <button v-if="form.lines.length > 1" type="button" class="mt-7 flex size-10 items-center justify-center rounded-full text-stone-400 active:bg-stone-100" aria-label="Hapus" @click="form.lines.splice(i, 1)">
                    <Icon name="trash" class="size-5" />
                </button>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <TextInput v-model="line.quantity" label="Jumlah" type="number" inputmode="decimal" step="0.001" min="0" suffix="kg" :error="form.errors[`lines.${i}.quantity`]" required />
                <TextInput v-model="line.unit_price" label="Harga/kg" type="number" inputmode="decimal" min="0" prefix="Rp" :error="form.errors[`lines.${i}.unit_price`]" required />
            </div>
            <div class="mt-3">
                <TextInput v-model="line.extra_cost" label="Biaya tambahan" type="number" inputmode="decimal" min="0" prefix="Rp" hint="Ongkir/bongkar; masuk ke biaya per kg." :error="form.errors[`lines.${i}.extra_cost`]" />
            </div>
            <p class="mt-2 text-right text-sm text-stone-600">Subtotal <b>{{ rp(lineTotal(line)) }}</b></p>
        </div>

        <button type="button" class="flex items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-stone-300 py-3 font-semibold text-stone-600 active:bg-stone-50" @click="form.lines.push(blankLine())">
            <Icon name="plus" class="size-5" /> Tambah bahan
        </button>

        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />

        <div class="sticky bottom-24 z-10 rounded-2xl bg-white/95 p-3 shadow-lg ring-1 ring-stone-200 backdrop-blur">
            <div class="mb-2 flex justify-between text-sm"><span class="text-stone-500">Total nilai</span><b>{{ rp(total) }}</b></div>
            <Btn type="submit" block :loading="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan sebagai draft' }}</Btn>
            <p class="mt-1.5 text-center text-xs text-stone-500">Stok bertambah setelah penerimaan diposting.</p>
        </div>
    </form>
</template>
