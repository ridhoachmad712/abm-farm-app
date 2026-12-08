<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import { today } from '../../lib/format';

const props = defineProps({ cycle: Object, houses: Array, vendors: Array });
const editing = computed(() => !!props.cycle);
const canSeeCosts = computed(() => usePage().props.can['lihat-biaya']);

const form = useForm({
    code: props.cycle?.code ?? '',
    house_id: props.cycle?.house_id ?? null,
    vendor_id: props.cycle?.vendor_id ?? null,
    strain: props.cycle?.strain ?? '',
    hatch_date: props.cycle?.hatch_date ?? '',
    checkin_date: props.cycle?.checkin_date ?? today(),
    initial_population: props.cycle?.initial_population ?? null,
    price_per_bird: props.cycle?.price_per_bird ?? null,
    notes: props.cycle?.notes ?? '',
});

const submit = () => (editing.value ? form.put(`/siklus/${props.cycle.id}`) : form.post('/siklus'));
</script>

<template>
    <Head :title="editing ? 'Ubah siklus' : 'Check-in ayam'" />
    <PageHeader :title="editing ? 'Ubah siklus' : 'Check-in ayam'" :back="editing ? `/siklus/${cycle.id}` : '/siklus'" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <p v-if="editing" class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
            Kandang, tanggal, dan jumlah awal tidak dapat diubah. Koreksi populasi dilakukan lewat mutasi.
        </p>

        <TextInput v-model="form.code" label="Kode siklus" placeholder="mis. SKL-2026-02" :error="form.errors.code" required />
        <SelectInput v-model="form.house_id" label="Kandang" :options="houses" :error="form.errors.house_id" :disabled="editing" required />
        <TextInput v-model="form.initial_population" label="Jumlah ayam masuk" type="number" inputmode="numeric" min="1" suffix="ekor" :error="form.errors.initial_population" :disabled="editing" required />
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.hatch_date" label="Tanggal menetas" type="date" :max="today()" :error="form.errors.hatch_date" :disabled="editing" required />
            <TextInput v-model="form.checkin_date" label="Tanggal masuk" type="date" :max="today()" :error="form.errors.checkin_date" :disabled="editing" required />
        </div>
        <SelectInput v-model="form.vendor_id" label="Asal / vendor" :options="vendors" placeholder="Tidak diisi" :error="form.errors.vendor_id" />
        <TextInput v-model="form.strain" label="Strain" placeholder="mis. Isa Brown" list="strains" :error="form.errors.strain" />
        <datalist id="strains"><option>Isa Brown</option><option>Lohmann Brown</option><option>Hy-Line Brown</option></datalist>
        <TextInput v-if="canSeeCosts" v-model="form.price_per_bird" label="Harga per ekor" type="number" inputmode="decimal" prefix="Rp" :error="form.errors.price_per_bird" />
        <TextArea v-model="form.notes" label="Catatan" :error="form.errors.notes" />

        <Btn type="submit" block :loading="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan check-in' }}</Btn>
    </form>
</template>
