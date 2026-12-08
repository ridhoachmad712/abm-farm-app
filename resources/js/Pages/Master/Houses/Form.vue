<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';

const props = defineProps({ house: Object });
const form = useForm({
    code: props.house?.code ?? '',
    name: props.house?.name ?? '',
    capacity: props.house?.capacity ?? null,
    is_active: props.house?.is_active ?? true,
    notes: props.house?.notes ?? '',
});
const submit = () => (props.house ? form.put(`/master/kandang/${props.house.id}`) : form.post('/master/kandang'));
</script>

<template>
    <Head :title="house ? 'Ubah kandang' : 'Tambah kandang'" />
    <PageHeader :title="house ? 'Ubah kandang' : 'Tambah kandang'" back="/master/kandang" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <div class="grid grid-cols-3 gap-3">
            <TextInput v-model="form.code" label="Kode" :error="form.errors.code" required />
            <div class="col-span-2"><TextInput v-model="form.name" label="Nama kandang" :error="form.errors.name" required /></div>
        </div>
        <TextInput v-model="form.capacity" label="Kapasitas" type="number" inputmode="numeric" min="0" suffix="ekor" :error="form.errors.capacity" />
        <Toggle v-model="form.is_active" label="Aktif" hint="Kandang nonaktif tidak muncul di pilihan." />
        <TextArea v-model="form.notes" label="Catatan" :error="form.errors.notes" />
        <Btn type="submit" block :loading="form.processing">Simpan</Btn>
    </form>
</template>
