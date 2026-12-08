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
    <main class="mx-auto flex min-h-dvh max-w-lg flex-col bg-stone-100 px-6">
        <div class="pt-safe flex flex-1 flex-col">
            <div class="flex flex-1 flex-col justify-center py-10">
                <div class="mb-8 flex flex-col items-center text-center">
                    <img src="/icons/icon.svg" alt="" width="72" height="72" class="mb-4 size-18 rounded-2xl" />
                    <h1 class="text-2xl font-bold">ABM Farm Solution</h1>
                    <p class="mt-1 text-sm text-stone-700">Pencatatan populasi, pakan, dan telur</p>
                </div>

                <form class="surface flex flex-col gap-4 p-5" @submit.prevent="submit">
                    <p v-if="flashError" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ flashError }}</p>
                    <TextInput v-model="form.email" label="Email" type="email" autocomplete="username" inputmode="email" :error="form.errors.email" required autofocus />
                    <TextInput v-model="form.password" label="Kata sandi" type="password" autocomplete="current-password" :error="form.errors.password" required />
                    <label class="flex min-h-11 items-center gap-3 text-sm text-stone-700">
                        <input v-model="form.remember" type="checkbox" class="size-5 rounded accent-brand-700" />
                        Tetap masuk di perangkat ini
                    </label>
                    <Btn type="submit" block :loading="form.processing">Masuk</Btn>
                </form>
            </div>
        </div>
        <div class="pb-safe">
            <p class="py-6 text-center text-sm text-stone-700">Lupa kata sandi? Hubungi Owner.</p>
        </div>
    </main>
</template>
