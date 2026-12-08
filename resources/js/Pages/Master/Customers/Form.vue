<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';

const props = defineProps({ customer: Object });
const form = useForm({
    name: props.customer?.name ?? '',
    phone: props.customer?.phone ?? '',
    address: props.customer?.address ?? '',
    is_active: props.customer?.is_active ?? true,
    notes: props.customer?.notes ?? '',
});
const submit = () => (props.customer ? form.put(`/master/pelanggan/${props.customer.id}`) : form.post('/master/pelanggan'));
</script>

<template>
    <Head :title="customer ? 'Ubah pelanggan' : 'Tambah pelanggan'" />
    <PageHeader :title="customer ? 'Ubah pelanggan' : 'Tambah pelanggan'" back="/master/pelanggan" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <TextInput v-model="form.name" label="Nama pelanggan" :error="form.errors.name" required />
        <TextInput v-model="form.phone" label="Telepon" type="tel" inputmode="tel" :error="form.errors.phone" />
        <TextArea v-model="form.address" label="Alamat" :rows="2" :error="form.errors.address" />
        <Toggle v-model="form.is_active" label="Aktif" />
        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />
        <Btn type="submit" block :loading="form.processing">Simpan</Btn>
    </form>
</template>
