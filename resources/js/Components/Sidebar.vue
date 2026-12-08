<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['toggle', 'close-mobile']);

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const companyName = computed(() => page.props.app?.company_name || 'YumaMotor');

const hoveredItem = ref(null);
const tooltipTop = ref(0);
const expandedGroups = ref({});
const flyoutMenuId = ref(null);
const flyoutTop = ref(0);
const flyoutEl = ref(null);

const icons = {
    home: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    cart: 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
    box: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    clipboard: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    refresh: 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
    cash: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
    sparkles: 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
    chart: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    cog: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
};

const menus = computed(() => {
    const list = [
        {
            id: 'dashboard',
            type: 'link',
            name: 'Dashboard',
            icon: 'home',
            url: '/dashboard',
        },
        {
            id: 'transaksi',
            type: 'group',
            name: 'Transaksi',
            icon: 'cart',
            children: [
                { id: 'pos', name: 'POS Penjualan', url: '/pos' },
                { id: 'transactions', name: 'Riwayat Transaksi', url: '/transactions' },
                { id: 'service-orders', name: 'Service Order', url: '/service-orders' },
                { id: 'cashier-shifts', name: 'Shift Kasir', url: '/cashier-shifts' },
                { id: 'mechanics', name: 'Mekanik & Komisi', url: '/mechanics' },
            ],
        },
        {
            id: 'inventori',
            type: 'group',
            name: 'Inventori',
            icon: 'box',
            children: [
                { id: 'items', name: 'Barang', url: '/items' },
                { id: 'services', name: 'Jasa', url: '/services' },
                { id: 'inventory-dashboard', name: 'Dashboard Stok', url: '/inventory', exact: true },
                { id: 'inventory-movements', name: 'Laporan Pergerakan', url: '/inventory/movements' },
                { id: 'inventory-purchase', name: 'Pembelian/Restok', url: '/inventory/purchase' },
                { id: 'inventory-adjustment', name: 'Penyesuaian Stok', url: '/inventory/adjustment' },
                { id: 'inventory-opname', name: 'Stock Opname', url: '/inventory/opname' },
            ],
        },
        {
            id: 'purchase-order',
            type: 'group',
            name: 'Purchase Order',
            icon: 'clipboard',
            children: [
                { id: 'po-list', name: 'Daftar PO', url: '/purchase-orders', exact: true },
                { id: 'po-create', name: 'Buat PO', url: '/purchase-orders/create' },
                { id: 'po-alerts', name: 'Reorder Alerts', url: '/purchase-orders/reorder-alerts' },
                { id: 'po-suppliers', name: 'Suppliers', url: '/purchase-orders/suppliers' },
            ],
        },
        {
            id: 'retur-garansi',
            type: 'group',
            name: 'Retur & Garansi',
            icon: 'refresh',
            children: [
                { id: 'returns-list', name: 'Daftar Retur', url: '/returns', exact: true },
                { id: 'returns-create', name: 'Buat Retur', url: '/returns/create' },
                { id: 'warranties', name: 'Garansi Aktif', url: '/returns/warranties' },
                { id: 'returns-movements', name: 'Pergerakan Stok Retur', url: '/returns/inventory-movements' },
            ],
        },
        {
            id: 'keuangan',
            type: 'group',
            name: 'Keuangan',
            icon: 'cash',
            children: [
                { id: 'customers', name: 'Customer', url: '/customers' },
                { id: 'receivables', name: 'Piutang', url: '/receivables' },
                { id: 'payables', name: 'Utang Supplier', url: '/payables' },
                { id: 'cashflow', name: 'Cashflow', url: '/cashflow' },
                { id: 'budgets', name: 'Budget', url: '/budgets' },
            ],
        },
        {
            id: 'akuntansi',
            type: 'group',
            name: 'Akuntansi (COA)',
            icon: 'chart',
            children: [
                { id: 'accounting-coa', name: 'Chart of Accounts', url: '/accounting/coa' },
                { id: 'accounting-journals', name: 'Jurnal Umum', url: '/accounting/journals' },
                { id: 'accounting-ledger', name: 'Buku Besar', url: '/accounting/ledger' },
                { id: 'accounting-reports', name: 'Laba Rugi & Neraca', url: '/accounting/reports' },
            ],
        },
        {
            id: 'ai-analytics',
            type: 'group',
            name: 'AI Analytics',
            badge: 'NEW',
            icon: 'sparkles',
            children: [
                { id: 'ai-insights', name: 'Business Insights', url: '/ai-analytics', exact: true },
                { id: 'ai-prediction', name: 'Prediksi Penjualan', url: '/ai-analytics/prediction' },
                { id: 'ai-chat', name: 'Tanya AI', url: '/ai-analytics/chat' },
            ],
        },
        {
            id: 'laporan',
            type: 'group',
            name: 'Laporan',
            icon: 'chart',
            children: [
                { id: 'reports', name: 'Semua Laporan', url: '/reports' },
                { id: 'export', name: 'Export/Import', url: '/export' },
            ],
        },
    ];

    if (isAdmin.value) {
        list.push({ id: 'div-admin', type: 'divider' });
        list.push({
            id: 'pengaturan',
            type: 'group',
            name: 'Pengaturan',
            icon: 'cog',
            children: [
                { id: 'settings-system', name: 'Setup Sistem', url: '/settings/system' },
                { id: 'categories', name: 'Kategori', url: '/categories' },
                { id: 'brands', name: 'Brand/Merk', url: '/brands' },
                { id: 'suppliers', name: 'Supplier', url: '/suppliers' },
                { id: 'settings-credit', name: 'Pengaturan Kredit', url: '/settings/credit' },
                { id: 'api-tokens', name: 'API & Token Mobile', url: '/settings/api-tokens' },
                { id: 'users', name: 'Pengguna', url: '/users' },
                { id: 'activity-logs', name: 'Log Aktivitas', url: '/activity-logs' },
            ],
        });
    }

    return list;
});

const currentPath = computed(() => {
    const raw = page.url || '/';
    return raw.split('?')[0];
});

const isActive = (item) => {
    if (!item.url) return false;
    if (item.exact || item.url === '/dashboard') {
        return currentPath.value === item.url;
    }
    return currentPath.value === item.url || currentPath.value.startsWith(item.url + '/');
};

const isGroupExpanded = (group) => {
    if (expandedGroups.value[group.id] !== undefined) {
        return expandedGroups.value[group.id];
    }
    return Boolean(group.children?.some((child) => isActive(child)));
};

const toggleGroup = (group) => {
    expandedGroups.value[group.id] = !isGroupExpanded(group);
};

const itemClass = (item) => [
    'flex items-center rounded-lg transition-colors relative',
    isActive(item)
        ? 'bg-[#435ebe]/20 text-blue-300 font-semibold shadow-sm'
        : 'text-slate-300 hover:bg-white/5 hover:text-white',
];

const onmouseenter = (name, event) => {
    if (props.collapsed && !flyoutMenuId.value) {
        const li = event.target.closest('li');
        if (li) {
            const rect = li.getBoundingClientRect();
            tooltipTop.value = rect.top + rect.height / 2 - 12;
        }
        hoveredItem.value = name;
    }
};

const onmouseleave = () => {
    hoveredItem.value = null;
};

const flyoutGroup = computed(() => {
    if (!flyoutMenuId.value) return null;
    return menus.value.find((m) => m.id === flyoutMenuId.value) || null;
});

const openFlyout = (item, event) => {
    if (!props.collapsed || !item.children?.length) return;
    const li = event.currentTarget.closest('li');
    if (li) {
        const rect = li.getBoundingClientRect();
        flyoutTop.value = Math.min(rect.top, window.innerHeight - 320);
    }
    flyoutMenuId.value = flyoutMenuId.value === item.id ? null : item.id;
    hoveredItem.value = null;
};

const closeFlyout = () => {
    flyoutMenuId.value = null;
};

const onGroupClick = (item, event) => {
    if (props.collapsed) {
        openFlyout(item, event);
    } else {
        toggleGroup(item);
    }
};

const onKeydown = (e) => {
    if (e.key === 'Escape') closeFlyout();
};

const onDocumentClick = (e) => {
    if (!flyoutMenuId.value) return;
    const aside = flyoutEl.value?.closest?.('aside') || e.target.closest?.('aside');
    const panel = document.getElementById('sidebar-flyout');
    const clickedInside = (aside && aside.contains(e.target)) || (panel && panel.contains(e.target));
    if (!clickedInside) closeFlyout();
};

watch(() => props.collapsed, (v) => {
    if (!v) closeFlyout();
});

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick, true);
});

onUnmounted(() => {
    document.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick, true);
});
</script>

<template>
    <aside
        ref="flyoutEl"
        class="h-screen bg-[#0f172a] border-r border-slate-800 flex flex-col transition-all duration-300 relative shrink-0"
        :class="[
            mobileOpen ? 'fixed inset-y-0 left-0 z-40 flex w-64' : 'hidden md:flex',
            !mobileOpen && collapsed ? 'md:w-16' : 'md:w-64',
        ]"
    >
        <!-- Header: Logo + Toggle -->
        <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800/80">
            <Link href="/dashboard" class="flex items-center min-w-0">
                <div class="h-8 w-8 rounded-lg bg-[#435ebe] text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-sm">
                    YM
                </div>
                <div v-if="!collapsed || mobileOpen" class="ml-3 min-w-0">
                    <div class="font-semibold text-white text-sm whitespace-nowrap truncate">
                        {{ companyName }}
                    </div>
                    <div class="text-[10px] text-slate-400 truncate">Bengkel Finance</div>
                </div>
            </Link>
            <button
                v-if="mobileOpen"
                @click="emit('close-mobile')"
                class="md:hidden p-1.5 text-slate-400 hover:text-white hover:bg-white/5 rounded-md"
            >
                ✕
            </button>
            <button
                v-else
                @click="emit('toggle')"
                class="hidden md:inline-flex p-1.5 text-slate-400 hover:text-white hover:bg-white/5 rounded-md transition-colors shrink-0"
                :title="collapsed ? 'Expand' : 'Collapse'"
            >
                <svg
                    class="w-4 h-4 transition-transform duration-300"
                    :class="collapsed ? 'rotate-180' : ''"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.5"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                </svg>
            </button>
        </div>

        <!-- Menu -->
        <nav class="flex-1 py-4 overflow-y-auto overflow-x-hidden">
            <ul class="space-y-1 px-2">
                <template v-for="item in menus" :key="item.id">
                    <li v-if="item.type === 'divider'" class="my-2">
                        <hr class="border-slate-700/60" />
                    </li>

                    <!-- Group with children -->
                    <li v-else-if="item.type === 'group' && item.children" class="relative">
                        <div
                            class="relative flex items-center px-3 py-2.5 text-sm font-medium rounded-lg cursor-pointer transition-colors"
                            :class="[
                                collapsed && !mobileOpen ? 'justify-center' : '',
                                item.children.some((c) => isActive(c))
                                    ? 'text-blue-300 bg-white/5'
                                    : 'text-slate-300 hover:bg-white/5 hover:text-white',
                            ]"
                            @click="onGroupClick(item, $event)"
                            @mouseenter="(e) => onmouseenter(item.name, e)"
                            @mouseleave="onmouseleave"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="icons[item.icon] || icons.home" />
                            </svg>
                            <template v-if="!collapsed || mobileOpen">
                                <span class="ml-3 flex-1 text-left truncate">{{ item.name }}</span>
                                <span
                                    v-if="item.badge"
                                    class="mr-2 px-1.5 py-0.5 text-[10px] font-bold rounded bg-[#435ebe] text-white"
                                >
                                    {{ item.badge }}
                                </span>
                                <svg
                                    class="w-4 h-4 transition-transform duration-200 shrink-0"
                                    :class="isGroupExpanded(item) ? 'rotate-180' : ''"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </template>
                        </div>

                        <Transition
                            enter-active-class="transition-all duration-200 ease-out"
                            enter-from-class="opacity-0 max-h-0"
                            enter-to-class="opacity-100 max-h-96"
                            leave-active-class="transition-all duration-150 ease-in"
                            leave-from-class="opacity-100 max-h-96"
                            leave-to-class="opacity-0 max-h-0"
                        >
                            <ul
                                v-if="(!collapsed || mobileOpen) && isGroupExpanded(item)"
                                class="mt-1 space-y-1 overflow-hidden"
                            >
                                <li v-for="child in item.children" :key="child.id">
                                    <Link
                                        :href="child.url"
                                        class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors pl-9"
                                        :class="itemClass(child)"
                                        @click="emit('close-mobile')"
                                    >
                                        <span class="flex items-center gap-2 truncate">
                                            <span
                                                class="w-1.5 h-1.5 rounded-full shrink-0"
                                                :class="isActive(child) ? 'bg-blue-400' : 'bg-slate-500'"
                                            ></span>
                                            <span class="truncate">{{ child.name }}</span>
                                        </span>
                                    </Link>
                                </li>
                            </ul>
                        </Transition>
                    </li>

                    <!-- Single link -->
                    <li v-else>
                        <div class="relative">
                            <Link
                                :href="item.url"
                                class="px-3 py-2.5 text-sm"
                                :class="[itemClass(item), collapsed && !mobileOpen ? 'justify-center' : '']"
                                @mouseenter="(e) => onmouseenter(item.name, e)"
                                @mouseleave="onmouseleave"
                                @click="emit('close-mobile')"
                            >
                                <span
                                    v-if="isActive(item)"
                                    class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 rounded-r bg-blue-400"
                                ></span>
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="icons[item.icon] || icons.home" />
                                </svg>
                                <span v-if="!collapsed || mobileOpen" class="ml-3 truncate">{{ item.name }}</span>
                            </Link>
                        </div>
                    </li>
                </template>
            </ul>
        </nav>

        <!-- Tooltip when collapsed -->
        <Teleport to="body">
            <div
                v-if="collapsed && hoveredItem && !flyoutGroup"
                class="fixed left-16 ml-2 px-2.5 py-1.5 bg-slate-800 text-white text-xs font-medium rounded-md shadow-lg whitespace-nowrap z-50 pointer-events-none"
                :style="{ top: tooltipTop + 'px' }"
            >
                {{ hoveredItem }}
            </div>

            <!-- Flyout submenu when collapsed -->
            <div
                v-if="collapsed && flyoutGroup"
                id="sidebar-flyout"
                class="fixed left-16 ml-2 w-56 bg-[#0f172a] border border-slate-700 rounded-xl shadow-2xl py-2 z-50"
                :style="{ top: flyoutTop + 'px' }"
            >
                <div class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    {{ flyoutGroup.name }}
                </div>
                <ul class="mt-1 space-y-0.5 px-1.5">
                    <li v-for="child in flyoutGroup.children" :key="child.id">
                        <Link
                            :href="child.url"
                            class="flex items-center gap-2 px-3 py-2 text-sm rounded-lg transition-colors"
                            :class="itemClass(child)"
                            @click="closeFlyout"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="isActive(child) ? 'bg-blue-400' : 'bg-slate-500'"></span>
                            {{ child.name }}
                        </Link>
                    </li>
                </ul>
            </div>
        </Teleport>
    </aside>
</template>
