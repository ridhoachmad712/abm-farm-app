<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import HeaderAction from '../../../Components/HeaderAction.vue';
import Card from '../../../Components/Card.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import BottomSheet from '../../../Components/BottomSheet.vue';
import TextArea from '../../../Components/TextArea.vue';
import Btn from '../../../Components/Btn.vue';
import Icon from '../../../Components/Icon.vue';
import EggComposition from '../../../Components/EggComposition.vue';
import { date, eggs, num, pct } from '../../../lib/format';

const props = defineProps({ production: Object, permissions: Object });
const perTray = computed(() => usePage().props.farm.eggs_per_tray);

const henDay = computed(() => (props.production.population ? (props.production.total / props.production.population) * 100 : null));
const change = computed(() =>
    props.production.previous_total ? ((props.production.total - props.production.previous_total) / props.production.previous_total) * 100 : null,
);

const sheet = ref(null);
const posting = ref(false);
const doPost = () =>
    router.post(`/produksi-telur/${props.production.id}/posting`, {}, { preserveScroll: true, onStart: () => (posting.value = true), onFinish: () => ((posting.value = false), (sheet.value = null)) });

const cancelForm = useForm({ reason: '' });
const doCancel = () => cancelForm.post(`/produksi-telur/${props.production.id}/batal`, { preserveScroll: true, onSuccess: () => (sheet.value = null) });
</script>

<template>
    <Head :title="production.number" />
    <PageHeader :title="date(production.date)" :subtitle="`${production.number} · ${production.house}`" back="/produksi-telur">
        <template #actions>
            <HeaderAction v-if="permissions.edit" :href="`/produksi-telur/${production.id}/ubah`" icon="pencil" label="Ubah laporan" />
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <Card>
            <div class="flex items-center justify-between">
                <StatusBadge :status="production.status" :label="production.status_label" />
                <span v-if="production.posted_at" class="text-xs text-stone-600">Diposting {{ production.posted_at }}</span>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-stone-600">Total produksi</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ num(production.total, 0) }} butir</dd>
                    <dd class="text-stone-700">{{ eggs(production.total, perTray) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Utuh, layak jual</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ num(production.saleable, 0) }} butir</dd>
                    <dd class="text-stone-700">{{ eggs(production.saleable, perTray) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Produksi per ekor (HD)</dt>
                    <dd class="font-semibold tabular-nums">{{ henDay !== null ? num(henDay, 1) + '%' : '-' }}</dd>
                    <dd v-if="production.population" class="text-xs text-stone-600">dari {{ num(production.population, 0) }} ekor hidup</dd>
                </div>
                <div>
                    <dt class="text-stone-600">Dibanding kemarin</dt>
                    <dd class="font-semibold tabular-nums">{{ change !== null ? pct(change, 1) : '-' }}</dd>
                    <dd class="text-xs text-stone-600">{{ production.previous_total !== null ? `${num(production.previous_total, 0)} butir` : 'Tidak ada laporan kemarin' }}</dd>
                </div>
            </dl>
            <p v-if="production.cancel_reason" class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Alasan batal:</b> {{ production.cancel_reason }}</p>
            <p v-if="production.notes" class="mt-3 text-sm text-stone-600">{{ production.notes }}</p>
        </Card>

        <Card title="Per grade" :padded="false">
            <ul class="divide-y divide-stone-200">
                <li v-for="g in production.grades" :key="g.value" class="flex items-center justify-between gap-3 px-4 py-3">
                    <span class="font-medium">{{ g.label }}</span>
                    <span class="text-right">
                        <span class="block font-semibold tabular-nums">{{ num(g.quantity, 0) }} butir</span>
                        <span class="block text-sm text-stone-600">{{ eggs(g.quantity, perTray) }}</span>
                    </span>
                </li>
            </ul>
            <div class="border-t border-stone-200 p-4">
                <EggComposition :grades="production.grades" />
            </div>
        </Card>

        <div v-if="permissions.post || permissions.cancel" class="grid gap-3" :class="permissions.post && permissions.cancel ? 'grid-cols-2' : 'grid-cols-1'">
            <Btn v-if="permissions.cancel" variant="danger-soft" @click="sheet = 'batal'"><Icon name="x-circle" class="size-5" /> Batalkan</Btn>
            <Btn v-if="permissions.post" variant="success" @click="sheet = 'posting'"><Icon name="check-circle" class="size-5" /> Posting</Btn>
        </div>
        <p v-else-if="production.status === 'draft'" class="text-center text-sm text-stone-600">Menunggu Supervisor memeriksa dan memposting laporan ini.</p>
    </div>

    <BottomSheet :open="sheet === 'posting'" title="Posting produksi?" @update:open="(v) => !v && (sheet = null)">
        <p class="text-sm text-stone-600">Stok telur bertambah sesuai jumlah tiap grade. Setelah diposting, laporan tidak dapat diubah.</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <Btn variant="secondary" @click="sheet = null">Kembali</Btn>
            <Btn variant="success" :loading="posting" @click="doPost">Ya, posting</Btn>
        </div>
    </BottomSheet>

    <BottomSheet :open="sheet === 'batal'" title="Batalkan laporan produksi" @update:open="(v) => !v && (sheet = null)">
        <form class="flex flex-col gap-4" @submit.prevent="doCancel">
            <p class="text-sm text-stone-600">
                Laporan tidak dihapus. Statusnya menjadi Dibatalkan{{ production.status === 'diposting' ? ' dan telurnya ditarik dari stok. Ditolak bila telur itu sudah keluar dari stok' : '' }}.
            </p>
            <TextArea v-model="cancelForm.reason" label="Alasan pembatalan" :error="cancelForm.errors.reason" required />
            <Btn type="submit" variant="danger" block :loading="cancelForm.processing">Batalkan laporan</Btn>
        </form>
    </BottomSheet>
</template>
