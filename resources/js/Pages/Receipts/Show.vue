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
import { date, qty, rp } from '../../lib/format';

const props = defineProps({ receipt: Object, permissions: Object });

const sheet = ref(null);
const posting = ref(false);
const doPost = () =>
    router.post(`/penerimaan/${props.receipt.id}/posting`, {}, { preserveScroll: true, onStart: () => (posting.value = true), onFinish: () => ((posting.value = false), (sheet.value = null)) });
const cancelForm = useForm({ reason: '' });
const doCancel = () => cancelForm.post(`/penerimaan/${props.receipt.id}/batal`, { preserveScroll: true, onSuccess: () => (sheet.value = null) });
</script>

<template>
    <Head :title="receipt.number" />
    <PageHeader :title="date(receipt.date)" :subtitle="`${receipt.number} · ${receipt.vendor ?? 'Tanpa vendor'}`" back="/penerimaan">
        <template #actions>
            <Link v-if="permissions.edit" :href="`/penerimaan/${receipt.id}/ubah`" class="flex size-10 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" aria-label="Ubah">
                <Icon name="pencil" class="size-5" />
            </Link>
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <Card>
            <div class="flex items-center justify-between">
                <StatusBadge :status="receipt.status" :label="receipt.status_label" />
                <span v-if="receipt.posted_at" class="text-xs text-stone-500">Diposting {{ receipt.posted_at }}</span>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-stone-500">No. faktur</dt><dd class="font-semibold">{{ receipt.invoice_number || '-' }}</dd></div>
                <div><dt class="text-stone-500">Tgl faktur</dt><dd class="font-semibold">{{ receipt.invoice_date ? date(receipt.invoice_date) : '-' }}</dd></div>
                <div v-if="receipt.status === 'diposting'" class="col-span-2 rounded-xl bg-stone-50 p-3">
                    <dt class="text-stone-500">Total nilai</dt>
                    <dd class="text-2xl font-bold">{{ rp(receipt.total) }}</dd>
                </div>
            </dl>
            <p v-if="receipt.cancel_reason" class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Alasan batal:</b> {{ receipt.cancel_reason }}</p>
            <p v-if="receipt.notes" class="mt-3 text-sm text-stone-600">{{ receipt.notes }}</p>
        </Card>

        <div v-for="l in receipt.lines" :key="l.id" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ l.item }}</p>
                    <p class="text-sm text-stone-500">{{ qty(l.quantity, l.unit) }} × {{ rp(l.unit_price) }}<span v-if="l.extra_cost"> + {{ rp(l.extra_cost) }}</span></p>
                </div>
                <p class="font-bold">{{ rp(l.line_total || l.quantity * l.unit_price + l.extra_cost) }}</p>
            </div>
            <p v-if="l.batch" class="mt-2 inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-xs font-medium text-emerald-800">
                <Icon name="cube" class="size-4" /> Batch {{ l.batch }}
            </p>
        </div>

        <div v-if="permissions.post || permissions.cancel" class="grid gap-3" :class="permissions.post && permissions.cancel ? 'grid-cols-2' : 'grid-cols-1'">
            <Btn v-if="permissions.cancel" variant="danger-soft" @click="sheet = 'batal'"><Icon name="x-circle" class="size-5" /> Batalkan</Btn>
            <Btn v-if="permissions.post" variant="success" @click="sheet = 'posting'"><Icon name="check-circle" class="size-5" /> Posting</Btn>
        </div>
    </div>

    <BottomSheet :open="sheet === 'posting'" title="Posting penerimaan?" @update:open="sheet = null">
        <p class="text-sm text-stone-600">Setiap baris menjadi batch FIFO dengan harganya sendiri dan stok bertambah. Setelah diposting, dokumen tidak dapat diubah.</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Batal</Btn>
            <Btn variant="success" :loading="posting" @click="doPost">Ya, posting</Btn>
        </div>
    </BottomSheet>

    <BottomSheet :open="sheet === 'batal'" title="Batalkan penerimaan" @update:open="sheet = null">
        <form class="flex flex-col gap-4" @submit.prevent="doCancel">
            <p class="text-sm text-stone-600">Dokumen tidak dihapus. Penerimaan yang batch-nya sudah terpakai tidak dapat dibatalkan.</p>
            <TextArea v-model="cancelForm.reason" label="Alasan pembatalan" :error="cancelForm.errors.reason" required />
            <Btn type="submit" variant="danger" block :loading="cancelForm.processing">Batalkan dokumen</Btn>
        </form>
    </BottomSheet>
</template>
