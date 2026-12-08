<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import TextInput from '../../../Components/TextInput.vue';
import Toggle from '../../../Components/Toggle.vue';
import Btn from '../../../Components/Btn.vue';
import Icon from '../../../Components/Icon.vue';

const props = defineProps({ user: Object, roles: Object });
const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    is_active: props.user?.is_active ?? true,
    roles: props.user?.roles ? [...props.user.roles] : [],
});
const toggleRole = (r) => (form.roles = form.roles.includes(r) ? form.roles.filter((x) => x !== r) : [...form.roles, r]);
const submit = () => (props.user ? form.put(`/master/pengguna/${props.user.id}`) : form.post('/master/pengguna'));
</script>

<template>
    <Head :title="user ? 'Ubah pengguna' : 'Tambah pengguna'" />
    <PageHeader :title="user ? 'Ubah pengguna' : 'Tambah pengguna'" back="/master/pengguna" />
    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <TextInput v-model="form.name" label="Nama" :error="form.errors.name" required />
        <TextInput v-model="form.email" label="Email" type="email" inputmode="email" autocomplete="off" :error="form.errors.email" required />
        <TextInput
            v-model="form.password"
            label="Kata sandi"
            type="password"
            autocomplete="new-password"
            :hint="user ? 'Kosongkan bila tidak diubah. Minimal 8 karakter.' : 'Minimal 8 karakter.'"
            :error="form.errors.password"
            :required="!user"
        />
        <fieldset>
            <legend class="mb-1.5 text-sm font-semibold text-stone-700">Peran <span class="text-red-700" aria-hidden="true">*</span></legend>
            <div class="flex flex-col gap-2">
                <button
                    v-for="(label, value) in roles"
                    :key="value"
                    type="button"
                    role="checkbox"
                    :aria-checked="form.roles.includes(value)"
                    class="flex min-h-12 items-center justify-between rounded-xl border px-3 py-3 text-left transition-colors"
                    :class="form.roles.includes(value) ? 'border-brand-700 bg-brand-50' : 'border-stone-300 bg-white active:bg-stone-50'"
                    @click="toggleRole(value)"
                >
                    <span class="font-medium">{{ label }}</span>
                    <span class="flex size-6 items-center justify-center rounded-md border" :class="form.roles.includes(value) ? 'border-brand-700 bg-brand-700 text-white' : 'border-stone-400'">
                        <Icon v-if="form.roles.includes(value)" name="check" class="size-4" />
                    </span>
                </button>
            </div>
            <p v-if="form.errors.roles" class="mt-1 text-sm text-red-700">{{ form.errors.roles }}</p>
        </fieldset>
        <Toggle v-model="form.is_active" label="Akun aktif" hint="Akun nonaktif tidak dapat masuk." />
        <Btn type="submit" block :loading="form.processing">Simpan</Btn>
    </form>
</template>
