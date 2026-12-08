<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import HeaderAction from '../../Components/HeaderAction.vue';
import Card from '../../Components/Card.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import BottomSheet from '../../Components/BottomSheet.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import { date, eggs, num, rp, today } from '../../lib/format';

const props = defineProps({ sale: Object, permissions: Object, paymentMethods: Array });
const perTray = computed(() => usePage().props.farm.eggs_per_tray);

const paymentBadge = computed(() => {
    if (props.sale.status !== 'diposting') return { status: props.sale.status, label: props.sale.status_label };
    if (props.sale.is_overdue) return { status: 'danger', label: 'Lewat jatuh tempo' };
    return {
        lunas: { status: 'success', label: 'Lunas' },
        sebagian: { status: 'warning', label: 'Dibayar sebagian' },
        belum: { status: 'warning', label: 'Belum bayar' },
    }[props.sale.payment_status];
});

const sheet = ref(null);
const busy = ref(false);
const postAction = (url) =>
    router.post(url, {}, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => ((busy.value = false), (sheet.value = null)) });

const payForm = useForm({ amount: null, paid_date: today(), method: 'tunai', notes: '' });
const openPay = () => {
    payForm.reset();
    payForm.clearErrors();
    payForm.amount = props.sale.balance;
    sheet.value = 'bayar';
};
const doPay = () => payForm.post(`/penjualan/${props.sale.id}/bayar`, { preserveScroll: true, onSuccess: () => (sheet.value = null) });

const cancelForm = useForm({ reason: '' });
const doCancel = () => cancelForm.post(`/penjualan/${props.sale.id}/batal`, { preserveScroll: true, onSuccess: () => (sheet.value = null) });
</script>

<template>
    <Head :title="sale.number" />
    <PageHeader :title="sale.customer?.name ?? 'Pelanggan umum'" :subtitle="`${sale.number} · ${date(sale.date)}`" back="/penjualan">
        <template #actions>
            <HeaderAction v-if="permissions.edit" :href="`/penjualan/${sale.id}/ubah`" icon="pencil" label="Ubah penjualan" />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <Card>
            <div class="flex items-center justify-between gap-2">
                <StatusBadge v-bind="paymentBadge" />
                <span v-if="sale.posted_at" class="text-xs text-stone-600">Diposting {{ sale.posted_at }}</span>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-stone-600">Total</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ rp(sale.total) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">{{ sale.status === 'diposting' ? 'Sisa tagihan' : 'Rencana dibayar' }}</dt>
                    <dd class="text-xl font-bold tabular-nums" :class="sale.status === 'diposting' && sale.balance > 0 ? 'text-amber-800' : ''">
                        {{ rp(sale.status === 'diposting' ? sale.balance : sale.initial_payment) }}
                    </dd>
                </div>
                <div v-if="sale.due_date">
                    <dt class="text-stone-600">Jatuh tempo</dt>
                    <dd class="font-semibold" :class="sale.is_overdue ? 'text-red-700' : ''">{{ date(sale.due_date) }}</dd>
                </div>
                <div v-if="sale.status === 'diposting'">
                    <dt class="text-stone-600">Penyerahan</dt>
                    <dd class="font-semibold">{{ sale.delivery_status === 'diserahkan' ? 'Sudah diserahkan' : 'Belum diserahkan' }}</dd>
                </div>
            </dl>
            <p v-if="sale.customer?.phone || sale.customer?.address" class="mt-3 text-sm text-stone-600">{{ [sale.customer.phone, sale.customer.address].filter(Boolean).join(', ') }}</p>
            <p v-if="sale.cancel_reason" class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Alasan batal:</b> {{ sale.cancel_reason }}</p>
            <p v-if="sale.notes" class="mt-3 text-sm text-stone-600">{{ sale.notes }}</p>
        </Card>

        <Card title="Rincian" :padded="false">
            <ul class="divide-y divide-stone-200">
                <li v-for="l in sale.lines" :key="l.id" class="flex items-start justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-medium">{{ l.grade_label }}</p>
                        <p class="text-sm text-stone-600">{{ eggs(l.quantity, perTray) }} × {{ rp(l.price_per_tray) }}/rak</p>
                        <p class="text-xs text-stone-600">{{ num(l.quantity, 0) }} butir</p>
                    </div>
                    <span class="font-semibold tabular-nums">{{ rp(l.line_total) }}</span>
                </li>
            </ul>
            <dl class="border-t border-stone-200 px-4 py-3 text-sm">
                <div v-if="sale.discount > 0" class="flex justify-between py-0.5"><dt class="text-stone-600">Subtotal</dt><dd class="tabular-nums">{{ rp(sale.subtotal) }}</dd></div>
                <div v-if="sale.discount > 0" class="flex justify-between py-0.5"><dt class="text-stone-600">Diskon</dt><dd class="tabular-nums">-{{ rp(sale.discount) }}</dd></div>
                <div class="flex justify-between py-0.5 text-base font-bold"><dt>Total</dt><dd class="tabular-nums">{{ rp(sale.total) }}</dd></div>
            </dl>
        </Card>

        <Card v-if="sale.status === 'diposting'" title="Pembayaran" :padded="false">
            <ul v-if="sale.payments.length" class="divide-y divide-stone-200">
                <li v-for="p in sale.payments" :key="p.id" class="flex items-start justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ date(p.date) }}, {{ p.method }}</p>
                        <p class="text-sm text-stone-600">{{ [p.notes, p.by].filter(Boolean).join(' · ') }}</p>
                    </div>
                    <span class="font-semibold text-emerald-800 tabular-nums">{{ rp(p.amount) }}</span>
                </li>
            </ul>
            <p v-else class="px-4 pb-4 text-sm text-stone-600">Belum ada pembayaran.</p>
            <div v-if="permissions.pay" class="border-t border-stone-200 p-4">
                <Btn block variant="success" @click="openPay"><Icon name="banknotes" class="size-5" /> Catat pembayaran</Btn>
            </div>
        </Card>

        <Btn v-if="permissions.deliver" variant="secondary" block @click="sheet = 'serahkan'"><Icon name="check" class="size-5" /> Tandai sudah diserahkan</Btn>

        <div v-if="permissions.post || permissions.cancel" class="grid gap-3" :class="permissions.post && permissions.cancel ? 'grid-cols-2' : 'grid-cols-1'">
            <Btn v-if="permissions.cancel" variant="danger-soft" @click="sheet = 'batal'"><Icon name="x-circle" class="size-5" /> Batalkan</Btn>
            <Btn v-if="permissions.post" variant="success" @click="sheet = 'posting'"><Icon name="check-circle" class="size-5" /> Posting</Btn>
        </div>
    </div>

    <BottomSheet :open="sheet === 'posting'" title="Posting penjualan?" @update:open="(v) => !v && (sheet = null)">
        <p class="text-sm text-stone-600">
            Stok telur dikurangi sesuai rincian.<template v-if="sale.initial_payment > 0"> Pembayaran {{ rp(sale.initial_payment) }} ({{ sale.initial_payment_method }}) ikut dicatat.</template>
            Setelah diposting, penjualan tidak dapat diubah. Ditolak bila stok tidak cukup.
        </p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Kembali</Btn>
            <Btn variant="success" :loading="busy" @click="postAction(`/penjualan/${sale.id}/posting`)">Ya, posting</Btn>
        </div>
    </BottomSheet>

    <BottomSheet :open="sheet === 'serahkan'" title="Telur sudah diserahkan?" @update:open="(v) => !v && (sheet = null)">
        <p class="text-sm text-stone-600">Tandai bila telur sudah diterima pelanggan.</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Kembali</Btn>
            <Btn :loading="busy" @click="postAction(`/penjualan/${sale.id}/serahkan`)">Ya, sudah</Btn>
        </div>
    </BottomSheet>

    <BottomSheet :open="sheet === 'bayar'" title="Catat pembayaran" :description="`Sisa tagihan ${rp(sale.balance)}`" @update:open="(v) => !v && (sheet = null)">
        <form class="flex flex-col gap-4" @submit.prevent="doPay">
            <TextInput v-model="payForm.amount" label="Jumlah" type="number" inputmode="numeric" min="0" step="1" prefix="Rp" :error="payForm.errors.amount" required />
            <div class="grid grid-cols-2 gap-3">
                <TextInput v-model="payForm.paid_date" label="Tanggal" type="date" :max="today()" :error="payForm.errors.paid_date" required />
                <SelectInput v-model="payForm.method" label="Cara bayar" :options="paymentMethods" :allow-empty="false" :error="payForm.errors.method" />
            </div>
            <TextArea v-model="payForm.notes" label="Catatan" :rows="2" :error="payForm.errors.notes" />
            <Btn type="submit" variant="success" block :loading="payForm.processing">Simpan pembayaran</Btn>
        </form>
    </BottomSheet>

    <BottomSheet :open="sheet === 'batal'" title="Batalkan penjualan" @update:open="(v) => !v && (sheet = null)">
        <form class="flex flex-col gap-4" @submit.prevent="doCancel">
            <p class="text-sm text-stone-600">
                Penjualan tidak dihapus. Statusnya menjadi Dibatalkan{{ sale.status === 'diposting' ? ' dan telurnya dikembalikan ke stok. Ditolak bila sudah ada pembayaran' : '' }}.
            </p>
            <TextArea v-model="cancelForm.reason" label="Alasan pembatalan" :error="cancelForm.errors.reason" required />
            <Btn type="submit" variant="danger" block :loading="cancelForm.processing">Batalkan penjualan</Btn>
        </form>
    </BottomSheet>
</template>
