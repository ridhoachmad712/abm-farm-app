<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import Card from '../../../Components/Card.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Btn from '../../../Components/Btn.vue';
import { eggs, num, today } from '../../../lib/format';

const props = defineProps({ grades: Array, types: Array, stock: Object });
const perTray = computed(() => usePage().props.farm.eggs_per_tray);

const form = useForm({
    movement_date: today(),
    grade: 'a',
    type: 'rusak',
    quantity: 0,
    notes: '',
});

// Jumlah boleh diisi dalam rak, butir, atau keduanya; yang dikirim selalu total butir.
const trays = ref(null);
const loose = ref(null);
watch([trays, loose], () => {
    form.quantity = Math.max(0, Math.trunc(Number(trays.value) || 0)) * perTray.value + Math.max(0, Math.trunc(Number(loose.value) || 0));
});

const isIncrease = computed(() => form.type === 'penyesuaian_tambah');
const available = computed(() => props.stock[form.grade] ?? 0);
const after = computed(() => available.value + (isIncrease.value ? form.quantity : -form.quantity));

const submit = () => form.post('/stok-telur');
</script>

<template>
    <Head title="Catat stok telur" />
    <PageHeader title="Catat stok telur" subtitle="Telur keluar atau penyesuaian" back="/stok-telur" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <Card>
            <div class="flex flex-col gap-3">
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-stone-800">Grade</legend>
                    <div class="grid grid-cols-4 gap-2">
                        <button
                            v-for="g in grades"
                            :key="g.value"
                            type="button"
                            class="flex min-h-11 items-center justify-center rounded-xl px-2 text-sm font-semibold transition-colors"
                            :class="form.grade === g.value ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300 active:bg-stone-100'"
                            :aria-pressed="form.grade === g.value"
                            @click="form.grade = g.value"
                        >
                            {{ g.value === 'pecah' ? 'Pecah' : g.value.toUpperCase() }}
                        </button>
                    </div>
                    <p v-if="form.errors.grade" class="mt-1 text-sm text-red-700">{{ form.errors.grade }}</p>
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <SelectInput v-model="form.type" label="Jenis" :options="types" :allow-empty="false" :error="form.errors.type" required />
                    <TextInput v-model="form.movement_date" label="Tanggal" type="date" :max="today()" :error="form.errors.movement_date" required />
                </div>
            </div>
        </Card>

        <Card title="Jumlah">
            <div class="grid grid-cols-2 gap-3">
                <TextInput v-model="trays" label="Rak" type="number" inputmode="numeric" min="0" step="1" suffix="rak" :hint="`1 rak = ${perTray} butir`" />
                <TextInput v-model="loose" label="Butir" type="number" inputmode="numeric" min="0" step="1" suffix="butir" />
            </div>
            <p v-if="form.errors.quantity" class="mt-2 text-sm text-red-700">{{ form.errors.quantity }}</p>
            <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-stone-200 pt-4 text-sm">
                <div>
                    <dt class="text-stone-600">Stok sekarang</dt>
                    <dd class="font-semibold tabular-nums">{{ num(available, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">{{ isIncrease ? 'Ditambah' : 'Dikurangi' }}</dt>
                    <dd class="font-semibold tabular-nums">{{ num(form.quantity, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Sesudahnya</dt>
                    <dd class="font-semibold tabular-nums" :class="after < 0 ? 'text-red-700' : ''">{{ num(after, 0) }}</dd>
                </div>
            </dl>
            <p class="mt-1 text-xs text-stone-600">Dalam butir. Sesudahnya: {{ after < 0 ? 'stok tidak cukup' : eggs(after, perTray) }}.</p>
        </Card>

        <TextArea v-model="form.notes" label="Keterangan" :rows="2" hint="Contoh: dibuang karena retak, konsumsi karyawan, hasil hitung ulang gudang" :error="form.errors.notes" required />

        <Btn type="submit" block :loading="form.processing" :disabled="form.quantity <= 0 || after < 0">Simpan</Btn>
    </form>
</template>
