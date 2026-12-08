<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Card from '../../Components/Card.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import TextArea from '../../Components/TextArea.vue';
import Btn from '../../Components/Btn.vue';
import Icon from '../../Components/Icon.vue';
import SubmitBar from '../../Components/SubmitBar.vue';
import { eggs, num, rp, today } from '../../lib/format';

const props = defineProps({
    sale: Object,
    defaults: Object,
    customers: Array,
    grades: Array,
    paymentMethods: Array,
});

const page = usePage();
const perTray = computed(() => page.props.farm.eggs_per_tray);
const can = computed(() => page.props.can);
const editing = computed(() => !!props.sale);
const gradeBy = computed(() => Object.fromEntries(props.grades.map((g) => [g.value, g])));
const missingPrices = computed(() => props.grades.filter((g) => g.price === null));

/** Jumlah diisi sebagai rak + butir; yang dikirim ke server selalu total butir. */
const toLine = (l) => ({
    grade: l.grade,
    trays: l.quantity ? Math.floor(l.quantity / perTray.value) : null,
    loose: l.quantity ? l.quantity % perTray.value || null : null,
    price_per_tray: l.price_per_tray,
});
const blankLine = () => {
    const used = new Set(form.lines.map((l) => l.grade));
    const grade = props.grades.find((g) => !used.has(g.value))?.value ?? 'a';
    return { grade, trays: null, loose: null, price_per_tray: gradeBy.value[grade]?.price ?? null };
};

const form = useForm({
    sale_date: props.sale?.sale_date ?? today(),
    customer_id: props.sale?.customer_id ?? props.defaults?.customer_id ?? null,
    discount: props.sale?.discount ?? null,
    initial_payment: props.sale?.initial_payment ?? null,
    initial_payment_method: props.sale?.initial_payment_method ?? 'tunai',
    due_date: props.sale?.due_date ?? null,
    notes: props.sale?.notes ?? '',
    lines: props.sale?.lines?.map(toLine) ?? [],
});
if (!form.lines.length) {
    form.lines.push(blankLine());
}

const int = (v) => Math.max(0, Math.trunc(Number(v) || 0));
const quantityOf = (l) => int(l.trays) * perTray.value + int(l.loose);
const lineTotal = (l) => Math.round((quantityOf(l) * (Number(l.price_per_tray) || 0)) / perTray.value);
const subtotal = computed(() => form.lines.reduce((s, l) => s + lineTotal(l), 0));
const total = computed(() => subtotal.value - (Number(form.discount) || 0));
const paidNow = computed(() => Number(form.initial_payment) || 0);
const remaining = computed(() => total.value - paidNow.value);

/** Butir yang sudah dipakai baris lain dengan grade sama, untuk peringatan stok. */
const requested = (grade) => form.lines.filter((l) => l.grade === grade).reduce((s, l) => s + quantityOf(l), 0);
const exceedsStock = (l) => requested(l.grade) > (gradeBy.value[l.grade]?.stock ?? 0);

function selectGrade(line, grade) {
    line.grade = grade;
    line.price_per_tray = gradeBy.value[grade]?.price ?? line.price_per_tray;
}
const removeLine = (i) => form.lines.splice(i, 1);
const payInFull = () => (form.initial_payment = Math.max(0, total.value));
const payLater = () => (form.initial_payment = 0);

// Bila sudah dibayar penuh, jatuh tempo tidak diperlukan.
watch(remaining, (r) => {
    if (r <= 0) form.due_date = null;
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        lines: data.lines.map((l) => ({ grade: l.grade, quantity: quantityOf(l), price_per_tray: l.price_per_tray })),
    }));
    editing.value ? form.put(`/penjualan/${props.sale.id}`) : form.post('/penjualan');
};
</script>

<template>
    <Head :title="editing ? 'Ubah penjualan' : 'Penjualan baru'" />
    <PageHeader :title="editing ? 'Ubah penjualan' : 'Penjualan telur'" :subtitle="sale?.number" :back="editing ? `/penjualan/${sale.id}` : '/penjualan'" />

    <form class="flex flex-col gap-4 p-4" @submit.prevent="submit">
        <p v-if="missingPrices.length" class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900" role="status">
            Harga {{ missingPrices.map((g) => g.label).join(', ') }} belum diatur Owner. Isi harga per rak secara manual, atau
            <Link href="/master/harga-telur" class="font-semibold underline underline-offset-4">lihat harga telur</Link>.
        </p>

        <Card>
            <div class="flex flex-col gap-3">
                <SelectInput v-model="form.customer_id" label="Pelanggan" :options="customers" placeholder="Pelanggan umum" :error="form.errors.customer_id" />
                <p v-if="can['kelola-pelanggan']" class="-mt-1 text-sm">
                    <Link href="/master/pelanggan/baru" class="inline-flex min-h-11 items-center font-semibold text-brand-800 underline underline-offset-4">Tambah pelanggan baru</Link>
                </p>
                <TextInput v-model="form.sale_date" label="Tanggal" type="date" :max="today()" :error="form.errors.sale_date" required />
            </div>
        </Card>

        <p v-if="form.errors.lines" class="text-sm text-red-700">{{ form.errors.lines }}</p>

        <section v-for="(line, i) in form.lines" :key="i" class="surface p-4" :aria-label="`Baris ${i + 1}`">
            <div class="flex items-center gap-2">
                <div class="grid flex-1 grid-cols-3 gap-2" role="group" aria-label="Grade">
                    <button
                        v-for="g in grades"
                        :key="g.value"
                        type="button"
                        class="flex min-h-11 items-center justify-center rounded-xl text-sm font-semibold transition-colors"
                        :class="line.grade === g.value ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300 active:bg-stone-100'"
                        :aria-pressed="line.grade === g.value"
                        @click="selectGrade(line, g.value)"
                    >
                        {{ g.label }}
                    </button>
                </div>
                <button v-if="form.lines.length > 1" type="button" class="flex size-11 shrink-0 items-center justify-center rounded-full text-stone-600 active:bg-stone-100" aria-label="Hapus baris" @click="removeLine(i)">
                    <Icon name="trash" class="size-5" />
                </button>
            </div>
            <p class="mt-2 text-sm" :class="exceedsStock(line) ? 'font-semibold text-red-700' : 'text-stone-600'">
                Stok {{ eggs(gradeBy[line.grade]?.stock ?? 0, perTray) }}{{ exceedsStock(line) ? ', tidak cukup' : '' }}
            </p>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <TextInput v-model="line.trays" label="Rak" type="number" inputmode="numeric" min="0" step="1" suffix="rak" />
                <TextInput v-model="line.loose" label="Butir" type="number" inputmode="numeric" min="0" step="1" suffix="butir" />
            </div>
            <p v-if="form.errors[`lines.${i}.quantity`]" class="mt-1 text-sm text-red-700">{{ form.errors[`lines.${i}.quantity`] }}</p>
            <div class="mt-3">
                <TextInput v-model="line.price_per_tray" label="Harga per rak" type="number" inputmode="numeric" min="0" step="1" prefix="Rp" :error="form.errors[`lines.${i}.price_per_tray`]" required />
            </div>
            <div class="mt-3 flex items-baseline justify-between border-t border-stone-200 pt-3 text-sm">
                <span class="text-stone-600">{{ num(quantityOf(line), 0) }} butir</span>
                <b class="text-base tabular-nums">{{ rp(lineTotal(line)) }}</b>
            </div>
        </section>

        <Btn v-if="form.lines.length < grades.length * 2" variant="secondary" block @click="form.lines.push(blankLine())"><Icon name="plus" class="size-5" /> Tambah grade lain</Btn>

        <Card title="Pembayaran">
            <div class="flex flex-col gap-3">
                <TextInput v-model="form.discount" label="Diskon" type="number" inputmode="numeric" min="0" step="1" prefix="Rp" :error="form.errors.discount" />
                <dl class="flex items-baseline justify-between rounded-xl bg-stone-50 px-3 py-2">
                    <dt class="text-sm text-stone-600">Total</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ rp(total) }}</dd>
                </dl>
                <div class="grid grid-cols-2 gap-2">
                    <Btn size="sm" variant="secondary" @click="payInFull">Dibayar lunas</Btn>
                    <Btn size="sm" variant="secondary" @click="payLater">Bayar nanti</Btn>
                </div>
                <TextInput v-model="form.initial_payment" label="Dibayar sekarang" type="number" inputmode="numeric" min="0" step="1" prefix="Rp" :error="form.errors.initial_payment" />
                <SelectInput v-if="paidNow > 0" v-model="form.initial_payment_method" label="Cara bayar" :options="paymentMethods" :allow-empty="false" />
                <template v-if="remaining > 0 && form.lines.some((l) => quantityOf(l) > 0)">
                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900">Sisa {{ rp(remaining) }} dicatat sebagai piutang.</p>
                    <TextInput v-model="form.due_date" label="Jatuh tempo pelunasan" type="date" :min="form.sale_date" :error="form.errors.due_date" required />
                </template>
            </div>
        </Card>

        <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />

        <SubmitBar
            summary-label="Total"
            :summary-value="rp(total)"
            :label="editing ? 'Simpan perubahan' : 'Simpan draft'"
            :loading="form.processing"
            :disabled="!form.lines.some((l) => quantityOf(l) > 0)"
            note="Stok telur berkurang setelah penjualan diposting."
        />
    </form>
</template>
