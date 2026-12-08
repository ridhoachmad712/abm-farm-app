<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import Card from '../../../Components/Card.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import BottomSheet from '../../../Components/BottomSheet.vue';
import TextInput from '../../../Components/TextInput.vue';
import TextArea from '../../../Components/TextArea.vue';
import Btn from '../../../Components/Btn.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import Icon from '../../../Components/Icon.vue';
import { date, rp, today } from '../../../lib/format';

defineProps({ current: Array, history: Array, grades: Array });
const page = usePage();
const can = computed(() => page.props.can);
const perTray = computed(() => page.props.farm.eggs_per_tray);

const sheetOpen = ref(false);
const form = useForm({ grade: 'a', price_per_tray: null, effective_date: today(), notes: '' });
const openFor = (grade) => {
    form.reset();
    form.clearErrors();
    form.grade = grade;
    sheetOpen.value = true;
};
const submit = () => form.post('/master/harga-telur', { preserveScroll: true, onSuccess: () => (sheetOpen.value = false) });
</script>

<template>
    <Head title="Harga telur" />
    <PageHeader title="Harga telur" subtitle="Harga jual per rak" back="/menu">
        <template #actions>
            <button
                v-if="can['kelola-harga-telur']"
                type="button"
                class="flex size-11 items-center justify-center rounded-full bg-brand-700 text-white transition-colors active:bg-brand-800"
                aria-label="Atur harga baru"
                @click="openFor('a')"
            >
                <Icon name="plus" class="size-6" />
            </button>
        </template>
    </PageHeader>

    <div class="flex flex-col gap-4 p-4">
        <ul class="grid grid-cols-3 gap-3" aria-label="Harga berlaku hari ini">
            <li v-for="g in current" :key="g.value">
                <component
                    :is="can['kelola-harga-telur'] ? 'button' : 'div'"
                    :type="can['kelola-harga-telur'] ? 'button' : undefined"
                    class="surface flex w-full flex-col items-start p-3 text-left"
                    :class="can['kelola-harga-telur'] && 'transition-colors active:bg-stone-50'"
                    @click="can['kelola-harga-telur'] && openFor(g.value)"
                >
                    <span class="text-sm text-stone-600">{{ g.label }}</span>
                    <span class="mt-1 font-bold tabular-nums" :class="g.price === null ? 'text-red-700' : ''">{{ g.price === null ? 'Belum ada' : rp(g.price) }}</span>
                    <span class="text-xs text-stone-600">per rak</span>
                </component>
            </li>
        </ul>
        <p class="text-sm text-stone-600">1 rak = {{ perTray }} butir. Transaksi menyimpan harga saat itu, jadi mengubah harga tidak mengubah transaksi lama.</p>

        <Card title="Riwayat harga" :padded="false">
            <ul v-if="history.length" class="divide-y divide-stone-200">
                <li v-for="h in history" :key="h.id" class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ h.grade_label }}</p>
                        <p class="text-sm text-stone-600">Berlaku {{ date(h.effective_date) }}<template v-if="h.by"> · {{ h.by }}</template></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge v-if="h.is_future" status="warning" label="Akan berlaku" />
                        <span class="font-semibold tabular-nums">{{ rp(h.price) }}</span>
                    </div>
                </li>
            </ul>
            <EmptyState v-else icon="banknotes" title="Belum ada harga" :text="can['kelola-harga-telur'] ? 'Atur harga per rak tiap grade sebelum mencatat penjualan.' : 'Owner perlu mengatur harga sebelum penjualan dicatat.'" />
        </Card>
    </div>

    <BottomSheet v-model:open="sheetOpen" title="Atur harga baru">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <fieldset>
                <legend class="mb-1.5 text-sm font-medium text-stone-800">Grade</legend>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="g in grades"
                        :key="g.value"
                        type="button"
                        class="flex min-h-11 items-center justify-center rounded-xl text-sm font-semibold transition-colors"
                        :class="form.grade === g.value ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300 active:bg-stone-100'"
                        :aria-pressed="form.grade === g.value"
                        @click="form.grade = g.value"
                    >
                        {{ g.label }}
                    </button>
                </div>
            </fieldset>
            <TextInput v-model="form.price_per_tray" label="Harga per rak" type="number" inputmode="numeric" min="0" step="1" prefix="Rp" :error="form.errors.price_per_tray" required />
            <TextInput v-model="form.effective_date" label="Berlaku mulai" type="date" :error="form.errors.effective_date" required />
            <TextArea v-model="form.notes" label="Catatan" :rows="2" :error="form.errors.notes" />
            <Btn type="submit" block :loading="form.processing">Simpan harga</Btn>
        </form>
    </BottomSheet>
</template>
