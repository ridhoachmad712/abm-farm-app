<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import TextInput from '../../Components/TextInput.vue';
import Btn from '../../Components/Btn.vue';

defineOptions({ layout: null });

const page = usePage();
const flashError = computed(() => page.props.flash?.error);

const form = useForm({ email: '', password: '', remember: true });
const submit = () => form.post('/masuk', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Masuk" />
    <div class="mx-auto flex min-h-dvh max-w-lg flex-col bg-gradient-to-b from-brand-100 via-brand-50 to-stone-100 px-6">
        <div class="pt-safe flex flex-1 flex-col justify-center py-10">
            <div class="mb-8 flex flex-col items-center text-center">
                <img src="/icons/icon.svg" alt="" class="mb-4 size-20 rounded-3xl shadow-lg shadow-brand-500/30" />
                <h1 class="text-2xl font-bold">ABM Farm Solution</h1>
                <p class="mt-1 text-sm text-stone-600">Manajemen peternakan ayam petelur</p>
            </div>

            <form class="flex flex-col gap-4 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-stone-200/70" @submit.prevent="submit">
                <p v-if="flashError" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{{ flashError }}</p>
                <TextInput v-model="form.email" label="Email" type="email" autocomplete="username" inputmode="email" :error="form.errors.email" required autofocus />
                <TextInput v-model="form.password" label="Kata sandi" type="password" autocomplete="current-password" :error="form.errors.password" required />
                <label class="flex items-center gap-2 text-sm text-stone-600">
                    <input v-model="form.remember" type="checkbox" class="size-5 rounded accent-brand-500" />
                    Tetap masuk di perangkat ini
                </label>
                <Btn type="submit" block :loading="form.processing">Masuk</Btn>
            </form>
        </div>
        <p class="pb-safe py-6 text-center text-xs text-stone-500">Lupa kata sandi? Hubungi Owner.</p>
    </div>
</template>
