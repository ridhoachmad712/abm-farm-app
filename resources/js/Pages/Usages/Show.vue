<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Card from '../../Components/Card.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import BottomSheet from '../../Components/BottomSheet.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import { date, num, pct, qty, rp } from '../../lib/format';

const props = defineProps({ usage: Object, permissions: Object, tolerance: Number });

const sheet = ref(null);
const posting = ref(false);
const doPost = () =>
    router.post(`/pemakaian/${props.usage.id}/posting`, {}, { preserveScroll: true, onStart: () => (posting.value = true), onFinish: () => ((posting.value = false), (sheet.value = null)) });

const cancelForm = useForm({ reason: '' });
const doCancel = () => cancelForm.post(`/pemakaian/${props.usage.id}/batal`, { preserveScroll: true, onSuccess: () => (sheet.value = null) });
</script>

<template>
    <Head :title="usage.number" />
    <PageHeader :title="date(usage.date)" :subtitle="`${usage.number} · ${usage.house ?? 'Seluruh peternakan'}`" back="/pemakaian">
        <template #actions>
            <Link v-if="permissions.edit" :href="`/pemakaian/${usage.id}/ubah`" class="flex size-10 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" aria-label="Ubah">
                <Icon name="pencil" class="size-5" />
            </Link>
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <Card>
            <div class="flex items-center justify-between">
                <StatusBadge :status="usage.status" :label="usage.status_label" />
                <span v-if="usage.posted_at" class="text-xs text-stone-500">Diposting {{ usage.posted_at }}</span>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-stone-500">Populasi acuan</dt><dd class="font-semibold">{{ usage.population !== null ? num(usage.population, 0) + ' ekor' : '-' }}</dd></div>
                <div><dt class="text-stone-500">Formulasi</dt><dd class="font-semibold">{{ usage.formulation ?? '-' }}</dd></div>
                <div v-if="usage.total_cost !== null && usage.status === 'diposting'" class="col-span-2 rounded-xl bg-emerald-50 p-3">
                    <dt class="text-emerald-800">Biaya konsumsi (FIFO)</dt>
                    <dd class="text-2xl font-bold text-emerald-900">{{ rp(usage.total_cost) }}</dd>
                </div>
            </dl>
            <p v-if="usage.cancel_reason" class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Alasan batal:</b> {{ usage.cancel_reason }}</p>
            <p v-if="usage.notes" class="mt-3 text-sm text-stone-600">{{ usage.notes }}</p>
        </Card>

        <div v-for="l in usage.lines" :key="l.id" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ l.item }}</p>
                    <p class="text-sm text-stone-500">Target {{ l.target !== null ? qty(l.target, l.unit) : '-' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-lg font-bold">{{ qty(l.actual, l.unit) }}</p>
                    <p v-if="l.variance_pct !== null" class="text-sm font-semibold" :class="Math.abs(l.variance_pct) > tolerance ? 'text-red-600' : 'text-emerald-700'">{{ pct(l.variance_pct) }}</p>
                </div>
            </div>
            <p v-if="l.variance_note" class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ l.variance_note }}</p>
            <div v-if="l.allocations.length" class="mt-3 border-t border-stone-100 pt-3">
                <p class="mb-1.5 text-xs font-semibold text-stone-500 uppercase">Alokasi batch FIFO</p>
                <div v-for="a in l.allocations" :key="a.batch" class="flex justify-between py-0.5 text-sm">
                    <span class="text-stone-600">{{ a.batch }}</span>
                    <span>{{ qty(a.quantity, l.unit) }} × {{ rp(a.unit_cost) }} = <b>{{ rp(a.cost) }}</b></span>
                </div>
            </div>
        </div>

        <div v-if="permissions.post || permissions.cancel" class="grid gap-3" :class="permissions.post && permissions.cancel ? 'grid-cols-2' : 'grid-cols-1'">
            <Btn v-if="permissions.cancel" variant="danger-soft" @click="sheet = 'batal'"><Icon name="x-circle" class="size-5" /> Batalkan</Btn>
            <Btn v-if="permissions.post" variant="success" @click="sheet = 'posting'"><Icon name="check-circle" class="size-5" /> Posting</Btn>
        </div>
    </div>

    <BottomSheet :open="sheet === 'posting'" title="Posting pemakaian?" @update:open="sheet = null">
        <p class="text-sm text-stone-600">Stok akan dikurangi dari batch tertua (FIFO) dan biaya konsumsi dihitung. Setelah diposting, laporan tidak dapat diubah. Ditolak bila stok tidak cukup.</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Batal</Btn>
            <Btn variant="success" :loading="posting" @click="doPost">Ya, posting</Btn>
        </div>
    </BottomSheet>

    <BottomSheet :open="sheet === 'batal'" title="Batalkan pemakaian" @update:open="sheet = null">
        <form class="flex flex-col gap-4" @submit.prevent="doCancel">
            <p class="text-sm text-stone-600">Dokumen tidak dihapus. Statusnya menjadi Dibatalkan{{ usage.status === 'diposting' ? ' dan stok dikembalikan ke batch asal' : '' }}.</p>
            <TextArea v-model="cancelForm.reason" label="Alasan pembatalan" :error="cancelForm.errors.reason" required />
            <Btn type="submit" variant="danger" block :loading="cancelForm.processing">Batalkan dokumen</Btn>
        </form>
    </BottomSheet>
</template>
