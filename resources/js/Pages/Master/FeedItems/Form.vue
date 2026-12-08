<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';

const props = defineProps({ item: Object });
const form = useForm({
    name: props.item?.name ?? '',
    code: props.item?.code ?? '',
    category: props.item?.category ?? '',
    unit: props.item?.unit ?? 'kg',
    min_stock: props.item?.min_stock ?? 0,
    safety_stock: props.item?.safety_stock ?? 0,
    is_active: props.item?.is_active ?? true,
});
const submit = () => (props.item ? form.put(`/master/bahan/${props.item.id}`) : form.post('/master/bahan'));
</script>

<template>
    <Head :title="item ? 'Ubah bahan' : 'Tambah bahan'" />
    <PageHeader :title="item ? 'Ubah bahan pakan' : 'Tambah bahan pakan'" back="/master/bahan" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <TextInput v-model="form.name" label="Nama bahan" :error="form.errors.name" required />
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.code" label="Kode" placeholder="Opsional" :error="form.errors.code" />
            <TextInput v-model="form.unit" label="Satuan" :error="form.errors.unit" required />
        </div>
        <TextInput v-model="form.category" label="Kategori" list="categories" :error="form.errors.category" />
        <datalist id="categories"><option>Bahan baku</option><option>Konsentrat</option><option>Premix</option><option>Pakan jadi</option></datalist>
        <div class="grid grid-cols-2 gap-3">
            <TextInput v-model="form.min_stock" label="Stok minimum" type="number" inputmode="decimal" min="0" :suffix="form.unit" :error="form.errors.min_stock" required />
            <TextInput v-model="form.safety_stock" label="Stok pengaman" type="number" inputmode="decimal" min="0" :suffix="form.unit" :error="form.errors.safety_stock" required />
        </div>
        <Toggle v-model="form.is_active" label="Aktif" />
        <Btn type="submit" block :loading="form.processing">Simpan</Btn>
    </form>
</template>
