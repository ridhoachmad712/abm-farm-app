<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';

const props = defineProps({ vendor: Object });
const form = useForm({
    name: props.vendor?.name ?? '',
    phone: props.vendor?.phone ?? '',
    address: props.vendor?.address ?? '',
    is_active: props.vendor?.is_active ?? true,
    notes: props.vendor?.notes ?? '',
});
const submit = () => (props.vendor ? form.put(`/master/vendor/${props.vendor.id}`) : form.post('/master/vendor'));
</script>

<template>
    <Head :title="vendor ? 'Ubah vendor' : 'Tambah vendor'" />
    <PageHeader :title="vendor ? 'Ubah vendor' : 'Tambah vendor'" back="/master/vendor" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <TextInput v-model="form.name" label="Nama vendor" :error="form.errors.name" required />
        <TextInput v-model="form.phone" label="Telepon" type="tel" inputmode="tel" :error="form.errors.phone" />
        <TextArea v-model="form.address" label="Alamat" :rows="2" :error="form.errors.address" />
        <Toggle v-model="form.is_active" label="Aktif" />
        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />
        <Btn type="submit" block :loading="form.processing">Simpan</Btn>
    </form>
</template>
