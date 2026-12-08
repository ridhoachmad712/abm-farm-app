<script setup>
import { computed } from 'vue';
import {
    ArrowLeftRight,
    Banknote,
    Calculator,
    Check,
    ChevronLeft,
    ChevronRight,
    CircleCheck,
    CircleMinus,
    CircleX,
    ClipboardList,
    Clock,
    Egg,
    FileText,
    FlaskConical,
    HeartCrack,
    House,
    Inbox,
    KeyRound,
    LayoutGrid,
    List,
    Lock,
    LogOut,
    Package,
    Pencil,
    Plus,
    Trash2,
    TriangleAlert,
    Truck,
    User,
    Users,
    Warehouse,
    X,
} from '@lucide/vue';

/**
 * Ikon aplikasi berdasarkan nama pendek. Gambar ikonnya dari Lucide,
 * sehingga halaman cukup menulis <Icon name="..." />.
 */
const icons = {
    home: House,
    users: Users,
    user: User,
    plus: Plus,
    cube: Package,
    menu: LayoutGrid,
    'chevron-left': ChevronLeft,
    'chevron-right': ChevronRight,
    x: X,
    check: Check,
    'check-circle': CircleCheck,
    'x-circle': CircleX,
    'minus-circle': CircleMinus,
    warning: TriangleAlert,
    document: FileText,
    logout: LogOut,
    transfer: ArrowLeftRight,
    pencil: Pencil,
    inbox: Inbox,
    upload: ClipboardList,
    beaker: FlaskConical,
    barn: Warehouse,
    truck: Truck,
    heart: HeartCrack,
    clock: Clock,
    lock: Lock,
    trash: Trash2,
    calculator: Calculator,
    list: List,
    key: KeyRound,
    banknotes: Banknote,
    egg: Egg,
};

const props = defineProps({
    name: { type: String, required: true },
    strokeWidth: { type: [Number, String], default: 2 },
});
const component = computed(() => icons[props.name] ?? FileText);
</script>

<template>
    <component :is="component" :stroke-width="strokeWidth" aria-hidden="true" />
</template>
