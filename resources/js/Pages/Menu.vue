<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../Components/PageHeader.vue';
import Card from '../Components/Card.vue';
import ListLink from '../Components/ListLink.vue';
import Icon from '../Components/Icon.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.can);

const groups = computed(() =>
    [
        {
            title: 'Operasional',
            links: [
                can.value['lihat-populasi'] && { href: '/siklus', icon: 'users', title: 'Siklus & populasi' },
                can.value['lihat-populasi'] && { href: '/mutasi', icon: 'list', title: 'Riwayat mutasi ayam' },
                can.value['lihat-pemakaian'] && { href: '/pemakaian', icon: 'upload', title: 'Pemakaian pakan' },
                can.value['lihat-penerimaan'] && { href: '/penerimaan', icon: 'inbox', title: 'Penerimaan pakan' },
                can.value['lihat-stok'] && { href: '/stok', icon: 'cube', title: 'Stok & batch FIFO' },
            ],
        },
        {
            title: 'Telur',
            links: [
                can.value['lihat-produksi-telur'] && { href: '/produksi-telur', icon: 'egg', title: 'Produksi telur harian' },
                can.value['lihat-stok-telur'] && { href: '/stok-telur', icon: 'cube', title: 'Stok telur per grade' },
            ],
        },
        {
            title: 'Penjualan',
            links: [
                can.value['lihat-penjualan'] && { href: '/penjualan', icon: 'banknotes', title: 'Penjualan telur' },
                can.value['lihat-pelanggan'] && { href: '/master/pelanggan', icon: 'users', title: 'Pelanggan' },
                can.value['lihat-harga-telur'] && { href: '/master/harga-telur', icon: 'calculator', title: 'Harga telur per rak' },
            ],
        },
        {
            title: 'Master data',
            links: [
                can.value['lihat-master'] && { href: '/master/kandang', icon: 'barn', title: 'Kandang' },
                can.value['lihat-master'] && { href: '/master/bahan', icon: 'cube', title: 'Bahan pakan' },
                can.value['lihat-master'] && { href: '/master/formulasi', icon: 'beaker', title: 'Formulasi pakan' },
                can.value['lihat-master'] && { href: '/master/vendor', icon: 'truck', title: 'Vendor' },
                can.value['kelola-pengguna'] && { href: '/master/pengguna', icon: 'key', title: 'Pengguna & hak akses' },
            ],
        },
    ]
        .map((g) => ({ ...g, links: g.links.filter(Boolean) }))
        .filter((g) => g.links.length),
);
</script>

<template>
    <Head title="Menu" />
    <PageHeader title="Menu" />
    <div class="flex flex-col gap-4 p-4">
        <section class="surface flex items-center gap-4 p-4" aria-label="Akun">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-700 text-lg font-bold text-white" aria-hidden="true">{{ user.name.charAt(0) }}</span>
            <div class="min-w-0">
                <p class="truncate font-semibold">{{ user.name }}</p>
                <p class="truncate text-sm text-stone-600">{{ user.email }}</p>
                <p class="text-sm text-stone-600">{{ user.roles.join(', ') }}</p>
            </div>
        </section>

        <Card v-for="g in groups" :key="g.title" :title="g.title" :padded="false">
            <nav :aria-label="g.title" class="divide-y divide-stone-200">
                <ListLink v-for="l in g.links" :key="l.href" v-bind="l" />
            </nav>
        </Card>

        <Link href="/keluar" method="post" as="button" class="surface flex min-h-13 items-center justify-center gap-2 font-semibold text-red-700 active:bg-red-50">
            <Icon name="logout" class="size-5" />
            Keluar
        </Link>
        <p class="text-center text-xs text-stone-600">ABM Farm Solution, versi awal</p>
    </div>
</template>
