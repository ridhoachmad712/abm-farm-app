<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Card from '../../Components/Card.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import BottomSheet from '../../Components/BottomSheet.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import HeaderAction from '../../Components/HeaderAction.vue';
import Pager from '../../Components/Pager.vue';
import { date, num, rp, today } from '../../lib/format';

const props = defineProps({ cycle: Object, movements: Object, movementTypes: Object, transferTargets: Array });
const can = computed(() => usePage().props.can);
const active = computed(() => props.cycle.status === 'aktif');

const sheet = ref(null); // 'mutasi' | 'pindah' | 'selesai'

const mutasi = useForm({ type: 'mati', movement_date: today(), quantity: null, cause: '', unit_price: null, buyer: '', notes: '' });
const submitMutasi = () =>
    mutasi.post(`/siklus/${props.cycle.id}/mutasi`, {
        preserveScroll: true,
        onSuccess: (p) => {
            if (!p.props.flash?.error) {
                sheet.value = null;
                mutasi.reset();
            }
        },
    });

const pindah = useForm({ to_cycle_id: null, date: today(), quantity: null, notes: '' });
const submitPindah = () =>
    pindah.post(`/siklus/${props.cycle.id}/pindah`, {
        preserveScroll: true,
        onSuccess: (p) => {
            if (!p.props.flash?.error) {
                sheet.value = null;
                pindah.reset();
            }
        },
    });

const closing = ref(false);
const closeCycle = () =>
    router.post(`/siklus/${props.cycle.id}/selesai`, {}, { preserveScroll: true, onStart: () => (closing.value = true), onFinish: () => ((closing.value = false), (sheet.value = null)) });

const toneText = { success: 'text-emerald-700', danger: 'text-red-700', warning: 'text-amber-800', gray: 'text-stone-700' };
</script>

<template>
    <Head :title="cycle.code" />
    <PageHeader :title="cycle.code" :subtitle="cycle.house" back="/siklus">
        <template #actions>
            <HeaderAction v-if="active && can['kelola-siklus']" :href="`/siklus/${cycle.id}/ubah`" icon="pencil" label="Ubah siklus" />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <section class="surface p-4" aria-label="Ringkasan populasi">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-stone-600">Populasi aktif</p>
                <StatusBadge :status="cycle.status" />
            </div>
            <p class="mt-1 text-4xl font-bold tabular-nums">{{ num(cycle.population, 0) }} <span class="text-lg font-medium text-stone-600">ekor</span></p>
            <p class="mt-1 text-sm text-stone-600">dari {{ num(cycle.initial_population, 0) }} ekor awal, umur {{ cycle.age_weeks }} minggu ({{ cycle.age_days }} hari)</p>
            <dl class="mt-4 grid grid-cols-3 divide-x divide-stone-200 rounded-xl bg-stone-100 py-2 text-center">
                <div>
                    <dt class="text-xs text-stone-600">Mati</dt>
                    <dd class="font-bold tabular-nums">{{ num(cycle.dead, 0) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Mortalitas</dt>
                    <dd class="font-bold tabular-nums">{{ num(cycle.mortality_pct, 2) }}%</dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-600">Afkir</dt>
                    <dd class="font-bold tabular-nums">{{ num(cycle.culled, 0) }}</dd>
                </div>
            </dl>
        </section>

        <div v-if="active && can['catat-mutasi']" class="grid grid-cols-2 gap-3">
            <Btn variant="danger-soft" @click="sheet = 'mutasi'"><Icon name="minus-circle" class="size-5" /> Mati atau afkir</Btn>
            <Btn variant="secondary" @click="sheet = 'pindah'"><Icon name="transfer" class="size-5" /> Pindah</Btn>
        </div>

        <Card title="Informasi siklus">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <div><dt class="text-stone-500">Strain</dt><dd class="font-medium">{{ cycle.strain || '-' }}</dd></div>
                <div><dt class="text-stone-500">Vendor</dt><dd class="font-medium">{{ cycle.vendor || '-' }}</dd></div>
                <div><dt class="text-stone-500">Menetas</dt><dd class="font-medium">{{ date(cycle.hatch_date) }}</dd></div>
                <div><dt class="text-stone-500">Masuk kandang</dt><dd class="font-medium">{{ date(cycle.checkin_date) }}</dd></div>
                <div v-if="cycle.price_per_bird !== null"><dt class="text-stone-500">Harga/ekor</dt><dd class="font-medium">{{ rp(cycle.price_per_bird) }}</dd></div>
                <div v-if="cycle.notes" class="col-span-2"><dt class="text-stone-500">Catatan</dt><dd>{{ cycle.notes }}</dd></div>
            </dl>
        </Card>

        <Card title="Riwayat mutasi" :padded="false">
            <ul class="divide-y divide-stone-200">
                <li v-for="m in movements.data" :key="m.id" class="flex items-start gap-3 px-4 py-3">
                    <div class="w-14 shrink-0 text-right text-lg font-bold tabular-nums" :class="toneText[m.color]">{{ m.sign > 0 ? '+' : '−' }}{{ num(m.quantity, 0) }}</div>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ m.type_label }}</p>
                        <p class="text-sm text-stone-600">{{ date(m.date) }}<span v-if="m.by">, oleh {{ m.by }}</span></p>
                        <p v-if="m.detail" class="mt-0.5 text-sm text-stone-600">{{ m.detail }}</p>
                    </div>
                </li>
            </ul>
            <div class="px-3"><Pager :paginator="movements" /></div>
        </Card>

        <Btn v-if="active && can['tutup-siklus']" variant="ghost" block @click="sheet = 'selesai'"><Icon name="lock" class="size-5" /> Selesaikan siklus</Btn>
    </div>

    <BottomSheet :open="sheet === 'mutasi'" title="Catat kematian atau afkir" @update:open="(v) => !v && (sheet = null)">
        <form class="flex flex-col gap-4" @submit.prevent="submitMutasi">
            <div class="grid grid-cols-3 gap-2">
                <button
                    v-for="(label, value) in movementTypes"
                    :key="value"
                    type="button"
                    class="min-h-11 rounded-xl border px-2 text-sm font-semibold transition-colors"
                    :class="mutasi.type === value ? 'border-brand-700 bg-brand-50 text-brand-900' : 'border-stone-300 text-stone-700 active:bg-stone-100'"
                    :aria-pressed="mutasi.type === value"
                    @click="mutasi.type = value"
                >
                    {{ label }}
                </button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <TextInput v-model="mutasi.quantity" label="Jumlah" type="number" inputmode="numeric" min="1" suffix="ekor" :error="mutasi.errors.quantity" required />
                <TextInput v-model="mutasi.movement_date" label="Tanggal" type="date" :max="today()" :error="mutasi.errors.movement_date" required />
            </div>
            <TextInput v-if="mutasi.type === 'mati'" v-model="mutasi.cause" label="Dugaan penyebab" placeholder="Opsional" :error="mutasi.errors.cause" />
            <div v-if="mutasi.type === 'afkir'" class="grid grid-cols-2 gap-3">
                <TextInput v-model="mutasi.unit_price" label="Harga/ekor" type="number" inputmode="decimal" prefix="Rp" :error="mutasi.errors.unit_price" />
                <TextInput v-model="mutasi.buyer" label="Pembeli" :error="mutasi.errors.buyer" />
            </div>
            <TextArea v-model="mutasi.notes" label="Catatan" :rows="2" :error="mutasi.errors.notes" />
            <p class="text-sm text-stone-600">Populasi saat ini {{ num(cycle.population, 0) }} ekor.</p>
            <Btn type="submit" block :loading="mutasi.processing">Simpan</Btn>
        </form>
    </BottomSheet>

    <BottomSheet :open="sheet === 'pindah'" title="Pindah kandang" @update:open="(v) => !v && (sheet = null)">
        <form class="flex flex-col gap-4" @submit.prevent="submitPindah">
            <SelectInput
                v-model="pindah.to_cycle_id"
                label="Siklus tujuan"
                :options="transferTargets"
                placeholder="Pilih siklus di kandang tujuan"
                hint="Siklus tujuan harus sudah ada di kandang tujuan."
                :error="pindah.errors.to_cycle_id"
                required
            />
            <div class="grid grid-cols-2 gap-3">
                <TextInput v-model="pindah.quantity" label="Jumlah" type="number" inputmode="numeric" min="1" suffix="ekor" :error="pindah.errors.quantity" required />
                <TextInput v-model="pindah.date" label="Tanggal" type="date" :max="today()" :error="pindah.errors.date" required />
            </div>
            <TextArea v-model="pindah.notes" label="Catatan" :rows="2" />
            <Btn type="submit" block :loading="pindah.processing" :disabled="!transferTargets.length">Simpan perpindahan</Btn>
        </form>
    </BottomSheet>

    <BottomSheet :open="sheet === 'selesai'" title="Selesaikan siklus?" @update:open="(v) => !v && (sheet = null)">
        <p class="text-sm text-stone-600">Siklus yang selesai tidak dapat menerima mutasi baru. Pastikan populasi sudah 0 (semua ayam afkir atau dipindahkan).</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Kembali</Btn>
            <Btn variant="danger" :loading="closing" @click="closeCycle">Selesaikan</Btn>
        </div>
    </BottomSheet>
</template>
