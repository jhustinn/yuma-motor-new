<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDate, formatDateTime, formatDateRange } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    filters: Object,
    categories: { type: Array, default: () => [] },
    kpi: Object,
    operations: Object,
    inventoryMetrics: Object,
    payablesSummary: Object,
    periodComparison: { type: Array, default: () => [] },
    insights: { type: Array, default: () => [] },
    charts: Object,
    posBalances: Object,
    receivablesSummary: Object,
    lowStockItems: { type: Array, default: () => [] },
    deadStockItems: { type: Array, default: () => [] },
    overduePiutang: { type: Array, default: () => [] },
    overdueTotalCount: { type: Number, default: 0 },
    topProducts: { type: Array, default: () => [] },
    topCustomers: { type: Array, default: () => [] },
    recentTransactions: { type: Array, default: () => [] },
});

const filterForm = reactive({
    period: props.filters?.period || 'month',
    selected_date: props.filters?.selected_date || new Date().toISOString().slice(0, 10),
    selected_month: props.filters?.selected_month || new Date().toISOString().slice(0, 7),
    selected_year: String(props.filters?.selected_year || new Date().getFullYear()),
    date_from: props.filters?.date_from || '',
    date_to: props.filters?.date_to || '',
    category_id: props.filters?.category_id ? String(props.filters.category_id) : '',
    customer_type: props.filters?.customer_type || 'all',
});

const isFiltering = ref(false);

// Interactive Chart States
const trendMode = ref('profit'); // 'profit' (Omzet vs Laba Kotor) | 'channel' (POS vs Service Order)
const hoveredDayIndex = ref(null);
const mixTab = ref('part_service'); // 'part_service' | 'customer' | 'payment'
const workshopTab = ref('mechanics'); // 'mechanics' | 'services'
const inventoryTab = ref('top_products'); // 'top_products' | 'dead_stock'

const periodOptions = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'month', label: 'Bulanan' },
    { value: 'year', label: 'Tahunan' },
    { value: 'custom', label: 'Rentang Tanggal' },
    { value: 'all', label: 'Semua Waktu' },
];

const customerTypeOptions = [
    { value: 'all', label: 'Semua Pelanggan' },
    { value: 'retail', label: 'Retail (Umum)' },
    { value: 'bengkel', label: 'Bengkel (Mitra)' },
];

const categoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori' },
    ...(props.categories || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const monthOptions = computed(() => {
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const now = new Date();
    const list = [];
    const seen = new Set();

    for (let i = 0; i < 24; i += 1) {
        const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
        const val = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        seen.add(val);
        list.push({
            value: val,
            label: `${monthNames[d.getMonth()]} ${d.getFullYear()}`,
        });
    }

    if (filterForm.selected_month && !seen.has(filterForm.selected_month)) {
        const [y, m] = filterForm.selected_month.split('-');
        const mIdx = Number(m) - 1;
        list.unshift({
            value: filterForm.selected_month,
            label: `${monthNames[mIdx] || m} ${y}`,
        });
    }

    return list;
});

const yearOptions = computed(() => {
    const cur = new Date().getFullYear();
    const opts = [];
    for (let y = cur; y >= cur - 5; y -= 1) {
        opts.push({ value: String(y), label: `Tahun ${y}` });
    }
    return opts;
});

const partialReloadKeys = [
    'filters',
    'kpi',
    'operations',
    'inventoryMetrics',
    'payablesSummary',
    'periodComparison',
    'insights',
    'charts',
    'posBalances',
    'receivablesSummary',
    'lowStockItems',
    'deadStockItems',
    'overduePiutang',
    'overdueTotalCount',
    'topProducts',
    'topCustomers',
    'recentTransactions',
];

const buildFilterQuery = () => {
    const q = {
        period: filterForm.period,
        customer_type: filterForm.customer_type,
    };
    if (filterForm.category_id) q.category_id = filterForm.category_id;
    if (filterForm.period === 'daily' || filterForm.period === 'weekly') {
        q.selected_date = filterForm.selected_date;
    } else if (filterForm.period === 'month') {
        q.selected_month = filterForm.selected_month;
    } else if (filterForm.period === 'year') {
        q.selected_year = filterForm.selected_year;
    } else if (filterForm.period === 'custom') {
        if (filterForm.date_from) q.date_from = filterForm.date_from;
        if (filterForm.date_to) q.date_to = filterForm.date_to;
    }
    return q;
};

const applyFilters = () => {
    router.get(route('dashboard'), buildFilterQuery(), {
        only: partialReloadKeys,
        preserveState: true,
        preserveScroll: true,
        replace: true,
        showProgress: false,
        onStart: () => { isFiltering.value = true; },
        onFinish: () => { isFiltering.value = false; },
    });
};

const resetFilters = () => {
    const now = new Date();
    filterForm.period = 'month';
    filterForm.selected_date = now.toISOString().slice(0, 10);
    filterForm.selected_month = now.toISOString().slice(0, 7);
    filterForm.selected_year = String(now.getFullYear());
    filterForm.date_from = '';
    filterForm.date_to = '';
    filterForm.category_id = '';
    filterForm.customer_type = 'all';
    applyFilters();
};

const rp = (val) => `Rp ${Number(val || 0).toLocaleString('id-ID')}`;

const rpShort = (val) => {
    const num = Number(val || 0);
    const abs = Math.abs(num);
    const sign = num < 0 ? '-' : '';
    if (abs >= 1_000_000_000) return `${sign}Rp ${(abs / 1_000_000_000).toFixed(1)} M`;
    if (abs >= 1_000_000) return `${sign}Rp ${(abs / 1_000_000).toFixed(1)} Jt`;
    if (abs >= 1_000) return `${sign}Rp ${(abs / 1_000).toFixed(0)} Rb`;
    return `${sign}Rp ${abs.toLocaleString('id-ID')}`;
};

const pctBadgeClass = (pct) => {
    const n = Number(pct || 0);
    if (n > 0) return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300';
    if (n < 0) return 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300';
    return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
};

const insightTone = (type) => {
    switch (type) {
        case 'danger':
            return {
                card: 'border-rose-200 bg-rose-50/70 dark:border-rose-500/30 dark:bg-rose-500/10',
                badge: 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                label: 'Kritis',
            };
        case 'warning':
            return {
                card: 'border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10',
                badge: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                label: 'Perhatian',
            };
        case 'success':
            return {
                card: 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/10',
                badge: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                label: 'Sehat',
            };
        default:
            return {
                card: 'border-sky-200 bg-sky-50/70 dark:border-sky-500/30 dark:bg-sky-500/10',
                badge: 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                label: 'Analisa',
            };
    }
};

// Active period description
const activePeriodLabel = computed(() => {
    if (filterForm.period === 'all') return 'Semua Waktu';
    if (filterForm.period === 'year') return `Tahun ${filterForm.selected_year}`;
    if (filterForm.period === 'month') {
        const match = monthOptions.value.find((m) => m.value === filterForm.selected_month);
        return match ? match.label : filterForm.selected_month;
    }
    if (filterForm.period === 'custom') {
        return formatDateRange(filterForm.date_from, filterForm.date_to) || 'Rentang Tanggal';
    }
    return formatDate(filterForm.selected_date);
});

// ==================== SVG DUAL-SERIES TREND CHART ====================
const chartW = 720;
const chartH = 250;
const padLeft = 64;
const padRight = 18;
const padTop = 18;
const padBottom = 34;

const dailySales = computed(() => props.charts?.daily_sales || []);

const chartMaxVal = computed(() => {
    const rows = dailySales.value;
    if (!rows.length) return 100000;
    const vals = rows.flatMap((d) =>
        trendMode.value === 'profit'
            ? [Number(d.total || 0), Math.max(0, Number(d.profit || 0))]
            : [Number(d.pos_total || 0), Number(d.so_total || 0), Number(d.total || 0)]
    );
    const max = Math.max(...vals, 0);
    return max > 0 ? max * 1.15 : 100000;
});

const chartPoints = computed(() => {
    const rows = dailySales.value;
    const plotW = chartW - padLeft - padRight;
    const plotH = chartH - padTop - padBottom;
    const maxV = chartMaxVal.value;

    return rows.map((d, idx) => {
        const x = rows.length === 1
            ? padLeft + plotW / 2
            : padLeft + (idx / (rows.length - 1)) * plotW;

        const yFor = (v) => padTop + plotH - (Math.max(0, Number(v || 0)) / maxV) * plotH;

        return {
            ...d,
            idx,
            x,
            yTotal: yFor(d.total),
            yProfit: yFor(d.profit),
            yPos: yFor(d.pos_total),
            ySo: yFor(d.so_total),
        };
    });
});

const buildPolyline = (getter) => chartPoints.value.map((p) => `${p.x.toFixed(1)},${getter(p).toFixed(1)}`).join(' ');

const buildArea = (getter) => {
    const pts = chartPoints.value;
    if (!pts.length) return '';
    const baseY = chartH - padBottom;
    const first = `${pts[0].x.toFixed(1)},${baseY}`;
    const line = pts.map((p) => `${p.x.toFixed(1)},${getter(p).toFixed(1)}`).join(' ');
    const last = `${pts[pts.length - 1].x.toFixed(1)},${baseY}`;
    return `${first} ${line} ${last}`;
};

const yTicks = computed(() => {
    const maxV = chartMaxVal.value;
    const plotH = chartH - padTop - padBottom;
    return [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
        y: padTop + plotH - ratio * plotH,
        label: rpShort(ratio * maxV),
    }));
});

const hoveredDay = computed(() => {
    if (hoveredDayIndex.value === null) return null;
    return chartPoints.value[hoveredDayIndex.value] || null;
});

// ==================== SVG DONUT REVENUE MIX CHART ====================
const donutPalette = ['#0ea5e9', '#10b981', '#f59e0b', '#8b5cf6', '#f43f5e', '#64748b'];

const activeMixItems = computed(() => {
    const mix = props.charts?.revenue_mix || {};
    let raw = [];

    if (mixTab.value === 'part_service') {
        raw = [
            { label: 'Penjualan Sparepart / Barang', value: Number(mix.parts_revenue || 0) },
            { label: 'Pendapatan Jasa Servis', value: Number(mix.services_revenue || 0) },
        ];
    } else if (mixTab.value === 'customer') {
        raw = [
            { label: 'Customer Retail (Umum)', value: Number(mix.retail_revenue || 0) },
            { label: 'Customer Bengkel (Mitra)', value: Number(mix.bengkel_revenue || 0) },
        ];
    } else {
        raw = (mix.payment_methods || []).map((m) => ({
            label: m.method ? m.method.toUpperCase() : 'LAINNYA',
            value: Number(m.total || 0),
            count: Number(m.count || 0),
        }));
    }

    const total = raw.reduce((acc, item) => acc + item.value, 0);
    const radius = 52;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;

    return {
        total,
        circumference,
        segments: raw.map((item, idx) => {
            const pct = total > 0 ? (item.value / total) * 100 : 0;
            const dash = total > 0 ? (item.value / total) * circumference : 0;
            const seg = {
                ...item,
                color: donutPalette[idx % donutPalette.length],
                pct: Number(pct.toFixed(1)),
                dasharray: `${dash.toFixed(2)} ${(circumference - dash).toFixed(2)}`,
                dashoffset: (-offset).toFixed(2),
            };
            offset += dash;
            return seg;
        }),
    };
});

// ==================== CATEGORY MARGIN & AGING HELPERS ====================
const categoryDistribution = computed(() => props.charts?.category_distribution || []);
const maxCategoryRev = computed(() => Math.max(...categoryDistribution.value.map((c) => Number(c.total || 0)), 1));

const agingOrder = [
    { key: 'Current', label: 'Belum Jatuh Tempo', color: 'bg-emerald-500' },
    { key: '1-30 days', label: 'Telat 1–30 Hari', color: 'bg-amber-400' },
    { key: '31-60 days', label: 'Telat 31–60 Hari', color: 'bg-orange-500' },
    { key: '61-90 days', label: 'Telat 61–90 Hari', color: 'bg-rose-500' },
    { key: 'Over 90 days', label: 'Macet > 90 Hari', color: 'bg-rose-700' },
];

const workingCapitalGap = computed(() => {
    const rec = Number(props.receivablesSummary?.total_amount || 0);
    const pay = Number(props.payablesSummary?.total_amount || 0);
    return rec - pay;
});
</script>

<template>
    <Head title="Dashboard Analis Bisnis" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            Executive Business Dashboard
                        </h2>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                            {{ activePeriodLabel }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Pusat kendali profitabilitas, kesehatan modal kerja, perputaran stok, dan operasional bengkel untuk owner.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('pos')"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                    >
                        + Transaksi POS
                    </Link>
                    <Link
                        :href="route('service-orders.create')"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        + Work Order
                    </Link>
                    <Link
                        :href="route('reports.index')"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        Laporan Lengkap
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- ==================== EXECUTIVE FILTER BAR ==================== -->
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Periode Analisis
                        </label>
                        <SelectInput
                            v-model="filterForm.period"
                            :options="periodOptions"
                            size="sm"
                        />
                    </div>

                    <div v-if="filterForm.period === 'daily' || filterForm.period === 'weekly'">
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Pilih Tanggal
                        </label>
                        <DatePicker v-model="filterForm.selected_date" />
                    </div>

                    <div v-else-if="filterForm.period === 'month'">
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Pilih Bulan
                        </label>
                        <SelectInput
                            v-model="filterForm.selected_month"
                            :options="monthOptions"
                            size="sm"
                            searchable
                        />
                    </div>

                    <div v-else-if="filterForm.period === 'year'">
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Pilih Tahun
                        </label>
                        <SelectInput
                            v-model="filterForm.selected_year"
                            :options="yearOptions"
                            size="sm"
                        />
                    </div>

                    <div v-else-if="filterForm.period === 'custom'" class="sm:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Rentang Tanggal
                        </label>
                        <DatePicker
                            range
                            v-model:from="filterForm.date_from"
                            v-model:to="filterForm.date_to"
                            clearable
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Segmen Pelanggan
                        </label>
                        <SelectInput
                            v-model="filterForm.customer_type"
                            :options="customerTypeOptions"
                            size="sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Kategori Barang
                        </label>
                        <SelectInput
                            v-model="filterForm.category_id"
                            :options="categoryOptions"
                            size="sm"
                            searchable
                        />
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="button"
                            @click="applyFilters"
                            :disabled="isFiltering"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                        >
                            <span v-if="isFiltering">Memuat...</span>
                            <span v-else>Terapkan</span>
                        </button>
                        <button
                            type="button"
                            @click="resetFilters"
                            :disabled="isFiltering"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 1: 4 FINANCIAL OWNER KPI CARDS ==================== -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- 1. Total Omzet -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Total Omzet
                            </p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ rp(kpi?.total_revenue) }}
                            </p>
                        </div>
                        <span
                            class="rounded-lg px-2 py-1 text-xs font-bold"
                            :class="pctBadgeClass(kpi?.change_percent)"
                        >
                            {{ Number(kpi?.change_percent || 0) >= 0 ? '+' : '' }}{{ kpi?.change_percent || 0 }}%
                        </span>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span>{{ kpi?.total_orders || 0 }} order (POS {{ kpi?.pos_count || 0 }} • SO {{ kpi?.so_count || 0 }})</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">AOV {{ rpShort(kpi?.avg_order_value) }}</span>
                    </div>
                </div>

                <!-- 2. Laba Kotor & Laba Bersih -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Laba Kotor &amp; Net Profit
                            </p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">
                                {{ rp(kpi?.gross_profit) }}
                            </p>
                        </div>
                        <span class="rounded-lg bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                            Margin {{ kpi?.profit_margin || 0 }}%
                        </span>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                        <span class="text-slate-500 dark:text-slate-400">
                            Net:
                            <strong :class="Number(kpi?.net_profit || 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                {{ rp(kpi?.net_profit) }}
                            </strong>
                        </span>
                        <span class="font-medium text-slate-500 dark:text-slate-400">
                            Net Margin {{ kpi?.net_margin || 0 }}%
                        </span>
                    </div>
                </div>

                <!-- 3. Modal & Potensi Nilai Inventory -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Modal Tertanam di Stok
                            </p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ rp(inventoryMetrics?.capital_value) }}
                            </p>
                        </div>
                        <span class="rounded-lg bg-sky-50 px-2 py-1 text-xs font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                            {{ inventoryMetrics?.sku_count || 0 }} SKU
                        </span>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span>Potensi Jual: <strong class="text-slate-700 dark:text-slate-200">{{ rpShort(inventoryMetrics?.retail_value) }}</strong></span>
                        <span
                            :class="Number(inventoryMetrics?.dead_stock_count || 0) > 0 ? 'font-semibold text-amber-600 dark:text-amber-400' : ''"
                        >
                            {{ inventoryMetrics?.dead_stock_count || 0 }} Dead Stock
                        </span>
                    </div>
                </div>

                <!-- 4. Posisi Piutang vs Utang Supplier -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Piutang vs Utang Usaha
                            </p>
                            <p
                                class="mt-2 text-2xl font-bold tracking-tight"
                                :class="workingCapitalGap >= 0 ? 'text-sky-600 dark:text-sky-400' : 'text-rose-600 dark:text-rose-400'"
                            >
                                {{ workingCapitalGap >= 0 ? '+' : '' }}{{ rp(workingCapitalGap) }}
                            </p>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Net AR - AP
                        </span>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span>Piutang: <strong class="text-amber-600 dark:text-amber-400">{{ rpShort(receivablesSummary?.total_amount) }}</strong></span>
                        <span>Utang: <strong class="text-rose-600 dark:text-rose-400">{{ rpShort(payablesSummary?.total_amount) }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 2: 4 OPERATIONS PULSE STRIP CARDS ==================== -->
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Link
                    :href="route('service-orders.index')"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-sky-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-500/40"
                >
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">Service Order Aktif</p>
                        <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">{{ operations?.active_so_count || 0 }} Unit</p>
                    </div>
                    <span class="rounded-lg bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                        Bengkel
                    </span>
                </Link>

                <Link
                    :href="route('purchase-orders.index')"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-amber-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-500/40"
                >
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">PO Menunggu Terima</p>
                        <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">
                            {{ operations?.pending_po_count || 0 }} PO
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">({{ rpShort(operations?.pending_po_total) }})</span>
                        </p>
                    </div>
                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                        Restok
                    </span>
                </Link>

                <Link
                    :href="route('purchase-orders.reorder-alerts')"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-rose-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-500/40"
                >
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">Alert Stok Kritis</p>
                        <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">
                            {{ kpi?.low_stock_count || 0 }} Menipis
                            <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">• {{ kpi?.out_of_stock_count || 0 }} Habis</span>
                        </p>
                    </div>
                    <span class="rounded-lg bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                        Reorder
                    </span>
                </Link>

                <Link
                    :href="route('cashier-shifts.index')"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/40"
                >
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">Shift Kasir Terbuka</p>
                        <p class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">
                            {{ operations?.open_shift_count || 0 }} Shift
                            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">({{ rpShort(operations?.open_shift_cash) }})</span>
                        </p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Laci Kas
                    </span>
                </Link>
            </div>

            <!-- ==================== ROW 3: CLICKABLE BUSINESS ANALYST INSIGHTS ==================== -->
            <div v-if="insights.length" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <Link
                    v-for="(ins, idx) in insights"
                    :key="idx"
                    :href="ins.url || route('dashboard')"
                    class="group flex flex-col justify-between rounded-2xl border p-4 transition hover:shadow-md"
                    :class="insightTone(ins.type).card"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide" :class="insightTone(ins.type).badge">
                                {{ insightTone(ins.type).label }}
                            </span>
                            <span class="text-[11px] font-semibold text-slate-500 transition group-hover:translate-x-0.5 dark:text-slate-400">
                                Tindak lanjuti →
                            </span>
                        </div>
                        <p class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ ins.title }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ ins.message }}</p>
                    </div>
                </Link>
            </div>

            <!-- ==================== ROW 4: 4-PERIOD REVENUE COMPARISON ==================== -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="comp in periodComparison"
                    :key="comp.key"
                    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ comp.title }}</p>
                            <p class="text-[11px] text-slate-400">{{ comp.subtitle }}</p>
                        </div>
                        <span class="rounded-md px-2 py-0.5 text-[11px] font-bold" :class="pctBadgeClass(comp.change_percent)">
                            {{ Number(comp.change_percent) >= 0 ? '+' : '' }}{{ comp.change_percent }}%
                        </span>
                    </div>
                    <p class="mt-3 text-lg font-bold text-slate-900 dark:text-white">{{ rp(comp.current) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Periode sebelumnya: {{ rp(comp.previous) }}
                    </p>
                </div>
            </div>

            <!-- ==================== ROW 5: CHARTS SECTION (TREND + DONUT MIX) ==================== -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <!-- Chart 1: Interactive Dual-Series SVG Trend Chart -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                Tren Harian Pendapatan &amp; Profitabilitas
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Arahkan kursor ke titik grafik untuk melihat rincian POS, Service Order, dan laba harian.
                            </p>
                        </div>
                        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800">
                            <button
                                type="button"
                                @click="trendMode = 'profit'"
                                class="rounded-lg px-3 py-1 text-xs font-semibold transition"
                                :class="trendMode === 'profit'
                                    ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                            >
                                Omzet vs Laba
                            </button>
                            <button
                                type="button"
                                @click="trendMode = 'channel'"
                                class="rounded-lg px-3 py-1 text-xs font-semibold transition"
                                :class="trendMode === 'channel'
                                    ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                            >
                                POS vs Bengkel (SO)
                            </button>
                        </div>
                    </div>

                    <div v-if="chartPoints.length" class="relative">
                        <svg
                            :viewBox="`0 0 ${chartW} ${chartH}`"
                            class="h-64 w-full select-none overflow-visible"
                            @mouseleave="hoveredDayIndex = null"
                        >
                            <!-- Horizontal grid lines + Y-axis labels -->
                            <g v-for="(tick, i) in yTicks" :key="i">
                                <line
                                    :x1="padLeft"
                                    :x2="chartW - padRight"
                                    :y1="tick.y"
                                    :y2="tick.y"
                                    stroke="currentColor"
                                    class="text-slate-200 dark:text-slate-800"
                                    stroke-dasharray="4 4"
                                />
                                <text
                                    :x="padLeft - 8"
                                    :y="tick.y + 4"
                                    text-anchor="end"
                                    class="fill-slate-400 text-[10px]"
                                >
                                    {{ tick.label }}
                                </text>
                            </g>

                            <!-- Mode 1: Omzet vs Laba Kotor -->
                            <template v-if="trendMode === 'profit'">
                                <polygon
                                    :points="buildArea((p) => p.yTotal)"
                                    class="fill-sky-500/10 dark:fill-sky-400/10"
                                />
                                <polygon
                                    :points="buildArea((p) => p.yProfit)"
                                    class="fill-emerald-500/15 dark:fill-emerald-400/15"
                                />
                                <polyline
                                    fill="none"
                                    stroke="#0ea5e9"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :points="buildPolyline((p) => p.yTotal)"
                                />
                                <polyline
                                    fill="none"
                                    stroke="#10b981"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :points="buildPolyline((p) => p.yProfit)"
                                />
                            </template>

                            <!-- Mode 2: POS vs Service Order -->
                            <template v-else>
                                <polygon
                                    :points="buildArea((p) => p.yPos)"
                                    class="fill-sky-500/10 dark:fill-sky-400/10"
                                />
                                <polygon
                                    :points="buildArea((p) => p.ySo)"
                                    class="fill-violet-500/15 dark:fill-violet-400/15"
                                />
                                <polyline
                                    fill="none"
                                    stroke="#0ea5e9"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :points="buildPolyline((p) => p.yPos)"
                                />
                                <polyline
                                    fill="none"
                                    stroke="#8b5cf6"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :points="buildPolyline((p) => p.ySo)"
                                />
                            </template>

                            <!-- Hover crosshair -->
                            <line
                                v-if="hoveredDay"
                                :x1="hoveredDay.x"
                                :x2="hoveredDay.x"
                                :y1="padTop"
                                :y2="chartH - padBottom"
                                stroke="currentColor"
                                class="text-slate-400 dark:text-slate-600"
                                stroke-dasharray="3 3"
                            />

                            <!-- Interactive Data Dots + X-axis Sparse Labels -->
                            <g v-for="pt in chartPoints" :key="pt.date">
                                <circle
                                    :cx="pt.x"
                                    :cy="trendMode === 'profit' ? pt.yTotal : pt.yPos"
                                    :r="hoveredDayIndex === pt.idx ? 5 : 3"
                                    fill="#0ea5e9"
                                />
                                <circle
                                    :cx="pt.x"
                                    :cy="trendMode === 'profit' ? pt.yProfit : pt.ySo"
                                    :r="hoveredDayIndex === pt.idx ? 5 : 3"
                                    :fill="trendMode === 'profit' ? '#10b981' : '#8b5cf6'"
                                />
                                <text
                                    v-if="chartPoints.length <= 10 || pt.idx === 0 || pt.idx === chartPoints.length - 1 || pt.idx % Math.ceil(chartPoints.length / 6) === 0"
                                    :x="pt.x"
                                    :y="chartH - 10"
                                    text-anchor="middle"
                                    class="fill-slate-400 text-[10px]"
                                >
                                    {{ formatDate(pt.date).slice(0, 6) }}
                                </text>
                                <!-- Wide invisible hover hitbox -->
                                <rect
                                    :x="pt.x - (chartW / Math.max(chartPoints.length, 1)) / 2"
                                    :y="padTop"
                                    :width="Math.max(14, (chartW - padLeft - padRight) / Math.max(chartPoints.length, 1))"
                                    :height="chartH - padTop - padBottom"
                                    fill="transparent"
                                    class="cursor-pointer"
                                    @mouseenter="hoveredDayIndex = pt.idx"
                                />
                            </g>
                        </svg>

                        <!-- Interactive Tooltip Box -->
                        <div
                            v-if="hoveredDay"
                            class="mt-2 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800/80"
                        >
                            <span class="font-bold text-slate-900 dark:text-white">{{ formatDate(hoveredDay.date) }}</span>
                            <span>Total: <strong class="text-sky-600 dark:text-sky-400">{{ rp(hoveredDay.total) }}</strong></span>
                            <span>POS: <strong>{{ rp(hoveredDay.pos_total) }}</strong></span>
                            <span>SO Bengkel: <strong class="text-violet-600 dark:text-violet-400">{{ rp(hoveredDay.so_total) }}</strong></span>
                            <span>Laba Kotor: <strong class="text-emerald-600 dark:text-emerald-400">{{ rp(hoveredDay.profit) }}</strong></span>
                            <span class="text-slate-500 dark:text-slate-400">{{ hoveredDay.count }} order</span>
                        </div>
                        <div v-else class="mt-2 flex flex-wrap items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span>
                                {{ trendMode === 'profit' ? 'Total Omzet' : 'Penjualan POS' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span
                                    class="h-2.5 w-2.5 rounded-full"
                                    :class="trendMode === 'profit' ? 'bg-emerald-500' : 'bg-violet-500'"
                                ></span>
                                {{ trendMode === 'profit' ? 'Laba Kotor' : 'Service Order (Bengkel)' }}
                            </span>
                        </div>
                    </div>

                    <div v-else class="flex h-56 items-center justify-center rounded-xl border border-dashed border-slate-200 text-xs text-slate-400 dark:border-slate-800">
                        Belum ada data penjualan pada periode yang dipilih.
                    </div>
                </div>

                <!-- Chart 2: Interactive SVG Donut Revenue Mix -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Komposisi Pendapatan</h3>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11px] dark:border-slate-700 dark:bg-slate-800">
                            <button
                                type="button"
                                @click="mixTab = 'part_service'"
                                class="rounded-md px-2 py-1 font-semibold"
                                :class="mixTab === 'part_service' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Part/Jasa
                            </button>
                            <button
                                type="button"
                                @click="mixTab = 'customer'"
                                class="rounded-md px-2 py-1 font-semibold"
                                :class="mixTab === 'customer' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Segmen
                            </button>
                            <button
                                type="button"
                                @click="mixTab = 'payment'"
                                class="rounded-md px-2 py-1 font-semibold"
                                :class="mixTab === 'payment' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Bayar
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col items-center">
                        <div class="relative flex h-36 w-36 items-center justify-center">
                            <svg viewBox="0 0 140 140" class="h-36 w-36 -rotate-90">
                                <circle
                                    cx="70"
                                    cy="70"
                                    r="52"
                                    fill="transparent"
                                    stroke-width="18"
                                    class="stroke-slate-100 dark:stroke-slate-800"
                                />
                                <circle
                                    v-for="(seg, idx) in activeMixItems.segments"
                                    :key="idx"
                                    cx="70"
                                    cy="70"
                                    r="52"
                                    fill="transparent"
                                    stroke-width="18"
                                    :stroke="seg.color"
                                    :stroke-dasharray="seg.dasharray"
                                    :stroke-dashoffset="seg.dashoffset"
                                    class="transition-all duration-300"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-[10px] font-semibold uppercase text-slate-400">Total</span>
                                <span class="text-xs font-bold text-slate-900 dark:text-white">{{ rpShort(activeMixItems.total) }}</span>
                            </div>
                        </div>

                        <div class="mt-4 w-full space-y-2">
                            <div
                                v-for="(seg, idx) in activeMixItems.segments"
                                :key="idx"
                                class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs dark:bg-slate-800/60"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: seg.color }"></span>
                                    <span class="truncate font-medium text-slate-700 dark:text-slate-200">{{ seg.label }}</span>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="font-bold text-slate-900 dark:text-white">{{ seg.pct }}%</span>
                                    <span class="ml-1.5 text-[11px] text-slate-500 dark:text-slate-400">{{ rpShort(seg.value) }}</span>
                                </div>
                            </div>
                            <p v-if="!activeMixItems.segments.length" class="py-4 text-center text-xs text-slate-400">
                                Belum ada data komposisi.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 6: CATEGORY PROFITABILITY + MECHANIC & SERVICE PERFORMANCE ==================== -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <!-- Chart 3: Profitabilitas per Kategori Barang -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Profitabilitas per Kategori Barang</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Omzet, kontribusi laba kotor, dan margin % tiap kategori.</p>
                        </div>
                    </div>

                    <div v-if="categoryDistribution.length" class="space-y-3">
                        <div v-for="(cat, idx) in categoryDistribution" :key="idx" class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">{{ cat.category }}</span>
                                    <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        Margin {{ cat.margin_pct }}%
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-slate-900 dark:text-white">{{ rp(cat.total) }}</span>
                                    <span class="ml-2 text-[11px] text-emerald-600 dark:text-emerald-400">(Laba {{ rpShort(cat.profit) }})</span>
                                </div>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500 transition-all duration-500"
                                    :style="{ width: `${Math.max(4, (Number(cat.total || 0) / maxCategoryRev) * 100)}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="py-10 text-center text-xs text-slate-400">Belum ada penjualan per kategori pada periode ini.</p>
                </div>

                <!-- Chart 4: Performa Mekanik & Jasa Terlaris -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Produktivitas Bengkel &amp; Mekanik</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Output Work Order, jasa servis, dan estimasi komisi.</p>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <button
                                type="button"
                                @click="workshopTab = 'mechanics'"
                                class="rounded-md px-2.5 py-1 font-semibold"
                                :class="workshopTab === 'mechanics' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Performa Mekanik
                            </button>
                            <button
                                type="button"
                                @click="workshopTab = 'services'"
                                class="rounded-md px-2.5 py-1 font-semibold"
                                :class="workshopTab === 'services' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Jasa Terlaris
                            </button>
                        </div>
                    </div>

                    <div v-if="workshopTab === 'mechanics'" class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 text-[11px] uppercase text-slate-400 dark:border-slate-800">
                                <tr>
                                    <th class="pb-2 font-semibold">Mekanik</th>
                                    <th class="pb-2 text-right font-semibold">WO</th>
                                    <th class="pb-2 text-right font-semibold">Omzet Jasa</th>
                                    <th class="pb-2 text-right font-semibold">Total Omzet</th>
                                    <th class="pb-2 text-right font-semibold">Est. Komisi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="m in (charts?.mechanic_performance || [])" :key="m.id">
                                    <td class="py-2.5">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ m.name }}</p>
                                        <p v-if="m.specialty" class="text-[11px] text-slate-400">{{ m.specialty }}</p>
                                    </td>
                                    <td class="py-2.5 text-right font-semibold text-slate-700 dark:text-slate-200">{{ m.wo_count }}</td>
                                    <td class="py-2.5 text-right text-slate-600 dark:text-slate-300">{{ rp(m.services_revenue) }}</td>
                                    <td class="py-2.5 text-right font-bold text-slate-900 dark:text-white">{{ rp(m.total_revenue) }}</td>
                                    <td class="py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">{{ rp(m.commission) }}</td>
                                </tr>
                                <tr v-if="!(charts?.mechanic_performance || []).length">
                                    <td colspan="5" class="py-8 text-center text-slate-400">Belum ada Work Order selesai mekanik pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 text-[11px] uppercase text-slate-400 dark:border-slate-800">
                                <tr>
                                    <th class="pb-2 font-semibold">Nama Jasa Servis</th>
                                    <th class="pb-2 text-right font-semibold">Dikerjakan</th>
                                    <th class="pb-2 text-right font-semibold">Total Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="(srv, idx) in (charts?.top_services || [])" :key="idx">
                                    <td class="py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ srv.item_name }}</td>
                                    <td class="py-2.5 text-right font-semibold text-slate-700 dark:text-slate-200">{{ srv.qty_sold }}x</td>
                                    <td class="py-2.5 text-right font-bold text-emerald-600 dark:text-emerald-400">{{ rp(srv.revenue) }}</td>
                                </tr>
                                <tr v-if="!(charts?.top_services || []).length">
                                    <td colspan="3" class="py-8 text-center text-slate-400">Belum ada jasa servis tercatat pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 7: WORKING CAPITAL & CASHFLOW POS ==================== -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <!-- Alokasi Kas & Biaya Operasional -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Saldo Pos Kas &amp; Beban Periode</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Likuiditas real-time tiap kantong kas bisnis.</p>
                        </div>
                        <Link :href="route('cashflow.index')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Kelola Kas →
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">POS Operasional</p>
                            <p class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ rp(posBalances?.operasional) }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">POS Restok</p>
                            <p class="mt-1 text-sm font-bold text-sky-600 dark:text-sky-400">{{ rp(posBalances?.restok) }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">POS Laba</p>
                            <p class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400">{{ rp(posBalances?.laba) }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between rounded-xl border border-rose-200/70 bg-rose-50/60 px-4 py-3 text-xs dark:border-rose-500/30 dark:bg-rose-500/10">
                        <div>
                            <p class="font-semibold text-rose-800 dark:text-rose-200">Total Beban Operasional Periode Ini</p>
                            <p class="text-[11px] text-rose-600/80 dark:text-rose-300/80">Mengurangi Laba Kotor menjadi Net Profit</p>
                        </div>
                        <Link :href="route('budgets.index')" class="text-sm font-bold text-rose-700 hover:underline dark:text-rose-300">
                            {{ rp(kpi?.operating_expenses) }}
                        </Link>
                    </div>
                </div>

                <!-- Aging Piutang & Ringkasan Utang Supplier -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Analisis Aging Piutang Pelanggan</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Total {{ receivablesSummary?.total_count || 0 }} faktur belum lunas ({{ receivablesSummary?.overdue_count || 0 }} melewati jatuh tempo).
                            </p>
                        </div>
                        <Link :href="route('receivables.index')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Lihat Piutang →
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-5">
                        <div
                            v-for="bucket in agingOrder"
                            :key="bucket.key"
                            class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50"
                        >
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" :class="bucket.color"></span>
                                <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ bucket.label }}</span>
                            </div>
                            <p class="mt-2 text-xs font-bold text-slate-900 dark:text-white">
                                {{ rpShort(receivablesSummary?.aging?.[bucket.key]?.total_amount) }}
                            </p>
                            <p class="text-[10px] text-slate-400">
                                {{ receivablesSummary?.aging?.[bucket.key]?.count || 0 }} faktur
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                        <span class="text-slate-500 dark:text-slate-400">
                            Utang Supplier Aktif:
                            <strong class="text-slate-900 dark:text-white">{{ rp(payablesSummary?.total_amount) }}</strong>
                            ({{ payablesSummary?.total_count || 0 }} faktur •
                            <span class="text-rose-600 dark:text-rose-400">{{ payablesSummary?.overdue_count || 0 }} jatuh tempo</span>)
                        </span>
                        <Link :href="route('payables.index')" class="font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Kelola Utang Supplier →
                        </Link>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 8: OWNER INVENTORY & CUSTOMER INTELLIGENCE ==================== -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <!-- Produk Terlaris & Dead Stock Analysis -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Analisa Performa Produk &amp; Stok Mati</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Bandingkan produk penyumbang laba terbesar vs modal macet > 90 hari.</p>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <button
                                type="button"
                                @click="inventoryTab = 'top_products'"
                                class="rounded-md px-2.5 py-1 font-semibold"
                                :class="inventoryTab === 'top_products' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Produk Terlaris
                            </button>
                            <button
                                type="button"
                                @click="inventoryTab = 'dead_stock'"
                                class="rounded-md px-2.5 py-1 font-semibold"
                                :class="inventoryTab === 'dead_stock' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
                            >
                                Dead Stock ({{ inventoryMetrics?.dead_stock_count || 0 }})
                            </button>
                        </div>
                    </div>

                    <div v-if="inventoryTab === 'top_products'" class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 text-[11px] uppercase text-slate-400 dark:border-slate-800">
                                <tr>
                                    <th class="pb-2 font-semibold">Nama Barang</th>
                                    <th class="pb-2 text-right font-semibold">Qty</th>
                                    <th class="pb-2 text-right font-semibold">Omzet</th>
                                    <th class="pb-2 text-right font-semibold">Laba</th>
                                    <th class="pb-2 text-right font-semibold">Margin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="(item, idx) in topProducts" :key="idx">
                                    <td class="py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ item.item_name }}</td>
                                    <td class="py-2.5 text-right text-slate-600 dark:text-slate-300">{{ item.qty_sold }}</td>
                                    <td class="py-2.5 text-right font-semibold text-slate-900 dark:text-white">{{ rp(item.revenue) }}</td>
                                    <td class="py-2.5 text-right font-bold text-emerald-600 dark:text-emerald-400">{{ rp(item.profit) }}</td>
                                    <td class="py-2.5 text-right">
                                        <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            {{ item.margin_pct }}%
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!topProducts.length">
                                    <td colspan="5" class="py-8 text-center text-slate-400">Belum ada penjualan barang pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <div v-if="Number(inventoryMetrics?.dead_stock_capital || 0) > 0" class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                            Total modal tertahan di <strong>{{ inventoryMetrics?.dead_stock_count }} SKU</strong> tidak terjual &gt; 90 hari:
                            <strong>{{ rp(inventoryMetrics?.dead_stock_capital) }}</strong>. Pertimbangkan promo bundling atau diskon cuci gudang.
                        </div>
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 text-[11px] uppercase text-slate-400 dark:border-slate-800">
                                <tr>
                                    <th class="pb-2 font-semibold">SKU / Barang</th>
                                    <th class="pb-2 text-right font-semibold">Stok</th>
                                    <th class="pb-2 text-right font-semibold">Modal Tertahan</th>
                                    <th class="pb-2 text-right font-semibold">Terakhir Terjual</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="ds in deadStockItems" :key="ds.id">
                                    <td class="py-2.5">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ ds.name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ ds.code }} • {{ ds.category }}</p>
                                    </td>
                                    <td class="py-2.5 text-right text-slate-600 dark:text-slate-300">{{ ds.stock }} {{ ds.unit }}</td>
                                    <td class="py-2.5 text-right font-bold text-amber-600 dark:text-amber-400">{{ rp(ds.tied_capital) }}</td>
                                    <td class="py-2.5 text-right text-slate-500 dark:text-slate-400">
                                        {{ ds.last_sale_date ? formatDate(ds.last_sale_date) : 'Belum pernah terjual' }}
                                    </td>
                                </tr>
                                <tr v-if="!deadStockItems.length">
                                    <td colspan="4" class="py-8 text-center text-emerald-600 dark:text-emerald-400">
                                        Tidak ada dead stock &gt; 90 hari. Perputaran inventory sehat!
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Transaksi Terbaru -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Transaksi Terbaru</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Aktivitas kasir POS real-time.</p>
                        </div>
                        <Link :href="route('transactions.index')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Semua →
                        </Link>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div v-for="trx in recentTransactions" :key="trx.id" class="flex items-center justify-between py-2.5 text-xs">
                            <div class="min-w-0 pr-3">
                                <Link :href="route('transactions.show', trx.id)" class="font-bold text-slate-900 hover:underline dark:text-white">
                                    {{ trx.invoice_number }}
                                </Link>
                                <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ trx.customer_name }} • {{ formatDateTime(trx.transaction_date) }}
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-bold text-slate-900 dark:text-white">{{ rp(trx.total) }}</p>
                                <span
                                    class="inline-block rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                    :class="trx.payment_status === 'paid'
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'"
                                >
                                    {{ trx.payment_status === 'paid' ? 'Lunas' : 'Tempo' }} • {{ trx.payment_method }}
                                </span>
                            </div>
                        </div>
                        <p v-if="!recentTransactions.length" class="py-8 text-center text-xs text-slate-400">
                            Belum ada transaksi tercatat.
                        </p>
                    </div>
                </div>
            </div>

            <!-- ==================== ROW 9: EXECUTIVE ACTION ALERTS (STOCK, RECEIVABLES, PAYABLES) ==================== -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Alert 1: Stok Menipis -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Stok Perlu Restok</h3>
                        <Link :href="route('purchase-orders.reorder-alerts')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Buat PO →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <div v-for="item in lowStockItems" :key="item.id" class="flex items-center justify-between py-2.5">
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ item.name }}</p>
                                <p class="text-[11px] text-slate-400">{{ item.code }} • {{ item.category?.name || '-' }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-lg px-2 py-1 text-[11px] font-bold"
                                :class="Number(item.stock) <= 0
                                    ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                                    : 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'"
                            >
                                {{ item.stock }} / min {{ item.min_stock }}
                            </span>
                        </div>
                        <p v-if="!lowStockItems.length" class="py-6 text-center text-emerald-600 dark:text-emerald-400">
                            Semua stok aman di atas batas minimum.
                        </p>
                    </div>
                </div>

                <!-- Alert 2: Piutang Jatuh Tempo -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            Piutang Jatuh Tempo
                            <span v-if="overdueTotalCount" class="ml-1 text-xs font-semibold text-rose-600 dark:text-rose-400">({{ overdueTotalCount }})</span>
                        </h3>
                        <Link :href="route('receivables.index')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Tagih →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <div v-for="p in overduePiutang" :key="p.id" class="flex items-center justify-between py-2.5">
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ p.customer_name }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ p.invoice_number }} • Tempo {{ formatDate(p.due_date) }}
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-bold text-rose-600 dark:text-rose-400">{{ rp(p.remaining_amount) }}</p>
                                <p class="text-[10px] font-semibold text-rose-500">Telat {{ p.days_overdue }} hari</p>
                            </div>
                        </div>
                        <p v-if="!overduePiutang.length" class="py-6 text-center text-emerald-600 dark:text-emerald-400">
                            Tidak ada piutang yang melewati jatuh tempo.
                        </p>
                    </div>
                </div>

                <!-- Alert 3: Utang Supplier & Top Piutang Mitra -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Utang Supplier Jatuh Tempo</h3>
                        <Link :href="route('payables.index')" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Bayar →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <div v-for="ap in (payablesSummary?.due_soon_list || [])" :key="ap.id" class="flex items-center justify-between py-2.5">
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ ap.supplier_name }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ ap.invoice_number }} • Tempo {{ formatDate(ap.due_date) }}
                                </p>
                            </div>
                            <p class="shrink-0 font-bold text-amber-600 dark:text-amber-400">{{ rp(ap.remaining_amount) }}</p>
                        </div>
                        <p v-if="!(payablesSummary?.due_soon_list || []).length" class="py-6 text-center text-emerald-600 dark:text-emerald-400">
                            Tidak ada tagihan supplier jatuh tempo.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
