<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    categories: Array,
    kpi: Object,
    periodComparison: Array,
    insights: Array,
    charts: Object,
    posBalances: Object,
    receivablesSummary: Object,
    lowStockItems: Array,
    overduePiutang: Array,
    overdueTotalCount: Number,
    topProducts: Array,
    topCustomers: Array,
    recentTransactions: Array,
});

const period = ref(props.filters.period || 'month');
const selectedDate = ref(props.filters.selected_date || new Date().toISOString().slice(0, 10));
const selectedMonth = ref(props.filters.selected_month || new Date().toISOString().slice(0, 7));
const selectedYear = ref(props.filters.selected_year || String(new Date().getFullYear()));
const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const categoryId = ref(props.filters.category_id || '');
const customerType = ref(props.filters.customer_type || 'all');

const periodButtons = [
    { key: 'daily', label: 'Harian' },
    { key: 'weekly', label: 'Mingguan' },
    { key: 'month', label: 'Bulanan' },
    { key: 'year', label: 'Tahunan' },
    { key: 'custom', label: 'Custom' },
    { key: 'all', label: 'Semua Tahun' },
];

const currentYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 6 }, (_, i) => String(currentYear - 5 + i));

const applyFilters = () => {
    router.get(
        route('dashboard'),
        {
            period: period.value,
            selected_date: selectedDate.value,
            selected_month: selectedMonth.value,
            selected_year: selectedYear.value,
            date_from: period.value === 'custom' ? dateFrom.value : undefined,
            date_to: period.value === 'custom' ? dateTo.value : undefined,
            category_id: categoryId.value || undefined,
            customer_type: customerType.value,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    period.value = 'month';
    categoryId.value = '';
    customerType.value = 'all';
    router.get(route('dashboard'));
};

const setPeriodAndApply = (key) => {
    period.value = key;
    if (key === 'all' || key === 'year' || key === 'month') {
        applyFilters();
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const formatDateTime = (val) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(d);
};

// SVG Line chart points for daily_sales
const salesChartPoints = computed(() => {
    const rows = props.charts?.daily_sales || [];
    if (!rows.length) return { polyline: '', area: '', max: 0, rows: [] };
    const maxVal = Math.max(...rows.map((r) => Number(r.total || 0)), 1);
    const w = 600;
    const h = 160;
    const pad = 12;
    const stepX = rows.length > 1 ? (w - pad * 2) / (rows.length - 1) : 0;

    const coords = rows.map((r, i) => {
        const x = rows.length === 1 ? w / 2 : pad + i * stepX;
        const y = h - pad - ((Number(r.total || 0) / maxVal) * (h - pad * 2));
        return { x: Math.round(x), y: Math.round(y), ...r };
    });

    const polyline = coords.map((c) => `${c.x},${c.y}`).join(' ');
    const area = `${coords[0].x},${h - pad} ${polyline} ${coords[coords.length - 1].x},${h - pad}`;
    return { polyline, area, max: maxVal, rows: coords };
});

const categoryMax = computed(() => {
    const rows = props.charts?.category_distribution || [];
    return Math.max(...rows.map((r) => Number(r.total || 0)), 1);
});

const agingLabels = [
    { key: 'Current', label: 'Lancar', cls: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' },
    { key: '1-30 days', label: '1-30 hari', cls: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300' },
    { key: '31-60 days', label: '31-60 hari', cls: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' },
    { key: '61-90 days', label: '61-90 hari', cls: 'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300' },
    { key: 'Over 90 days', label: '>90 hari', cls: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout title="Dashboard">
        <div class="space-y-5">
            <!-- 1. Filter Panel (identik CI3 _filter_panel.php) -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm space-y-4">
                <div>
                    <div class="text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">Tipe Periode</div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="btn in periodButtons"
                            :key="btn.key"
                            type="button"
                            @click="setPeriodAndApply(btn.key)"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors border"
                            :class="period === btn.key
                                ? 'bg-[#435ebe] border-[#435ebe] text-white'
                                : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'"
                        >
                            {{ btn.label }}
                        </button>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div v-if="period === 'daily' || period === 'weekly'" class="lg:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">
                            {{ period === 'daily' ? 'Pilih Tanggal' : 'Pilih Tanggal dalam Minggu' }}
                        </label>
                        <input v-model="selectedDate" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>

                    <div v-else-if="period === 'month'" class="lg:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Pilih Bulan</label>
                        <input v-model="selectedMonth" type="month" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>

                    <div v-else-if="period === 'year'" class="lg:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Pilih Tahun</label>
                        <SelectInput
                            v-model="selectedYear"
                            :options="yearOptions.map((y) => ({ value: y, label: `Tahun ${y}` }))"
                        />
                    </div>

                    <template v-else-if="period === 'custom'">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Dari Tanggal</label>
                            <input v-model="dateFrom" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Sampai Tanggal</label>
                            <input v-model="dateTo" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                    </template>

                    <div v-else class="lg:col-span-2 text-xs text-gray-500 py-2">
                        Menampilkan data dari seluruh tahun.
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kategori Produk</label>
                        <SelectInput
                            v-model="categoryId"
                            :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tipe Customer</label>
                        <SelectInput
                            v-model="customerType"
                            :options="[
                                { value: 'all', label: 'Semua Tipe' },
                                { value: 'biasa', label: 'Biasa (Retail)' },
                                { value: 'bengkel', label: 'Bengkel (Wholesale)' },
                            ]"
                        />
                    </div>

                    <div class="lg:col-span-2 flex gap-2">
                        <button type="button" @click="applyFilters" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                            Terapkan Filter
                        </button>
                        <button type="button" @click="resetFilters" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. KPI Cards (identik CI3 _kpi_cards.php) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <Link :href="route('transactions.index')" class="bg-white dark:bg-gray-900 rounded-xl p-5 border border-gray-200 dark:border-gray-800 border-l-4 border-l-[#435ebe] shadow-sm hover:shadow-md transition">
                    <div class="text-xs font-medium text-gray-500 uppercase">Penjualan</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ formatRp(kpi.total_revenue) }}</div>
                    <div class="mt-1 flex items-center gap-2 text-xs">
                        <span class="font-semibold" :class="kpi.change_percent >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                            {{ kpi.change_percent >= 0 ? '↑' : '↓' }} {{ Math.abs(kpi.change_percent) }}%
                        </span>
                        <span class="text-gray-500">{{ kpi.total_orders }} transaksi</span>
                    </div>
                </Link>

                <Link :href="route('reports.index')" class="bg-white dark:bg-gray-900 rounded-xl p-5 border border-gray-200 dark:border-gray-800 border-l-4 border-l-emerald-500 shadow-sm hover:shadow-md transition">
                    <div class="text-xs font-medium text-gray-500 uppercase">Keuntungan Periode</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(kpi.gross_profit) }}</div>
                    <div class="mt-1 text-xs text-gray-500">Margin kotor: {{ kpi.profit_margin }}%</div>
                </Link>

                <Link :href="route('receivables.index')" class="bg-white dark:bg-gray-900 rounded-xl p-5 border border-gray-200 dark:border-gray-800 border-l-4 border-l-amber-500 shadow-sm hover:shadow-md transition">
                    <div class="text-xs font-medium text-gray-500 uppercase">Tagihan Belum Dibayar</div>
                    <div class="mt-2 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ formatRp(receivablesSummary.total_amount) }}</div>
                    <div class="mt-1 text-xs" :class="receivablesSummary.overdue_count > 0 ? 'text-rose-600 font-semibold' : 'text-gray-500'">
                        {{ receivablesSummary.overdue_count }} jatuh tempo • {{ receivablesSummary.total_count }} tagihan
                    </div>
                </Link>

                <Link :href="route('purchase-orders.reorder-alerts')" class="bg-white dark:bg-gray-900 rounded-xl p-5 border border-gray-200 dark:border-gray-800 border-l-4 border-l-rose-500 shadow-sm hover:shadow-md transition">
                    <div class="text-xs font-medium text-gray-500 uppercase">Barang Perlu Restok</div>
                    <div class="mt-2 text-2xl font-bold" :class="kpi.low_stock_count > 0 ? 'text-rose-600' : 'text-emerald-600'">
                        {{ kpi.low_stock_count }}
                    </div>
                    <div class="mt-1 text-xs text-gray-500">Stok ≤ batas minimum</div>
                </Link>
            </div>

            <!-- 3. Period Comparison (identik CI3 _period_comparison.php) -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">Perbandingan Periode</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div v-for="comp in periodComparison" :key="comp.key" class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="text-xs font-semibold text-gray-500 uppercase">{{ comp.title }}</div>
                                <div class="text-[11px] text-gray-400">{{ comp.subtitle }}</div>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="comp.change_percent >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                            >
                                {{ comp.change_percent >= 0 ? '↑' : '↓' }} {{ Math.abs(comp.change_percent) }}%
                            </span>
                        </div>
                        <div class="mt-3 text-lg font-bold text-gray-900 dark:text-white">{{ formatRp(comp.current) }}</div>
                        <div class="text-xs text-gray-500">Sebelumnya: {{ formatRp(comp.previous) }}</div>
                    </div>
                </div>
            </div>

            <!-- 4. Insights Panel -->
            <div v-if="insights?.length" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div
                    v-for="(ins, idx) in insights"
                    :key="idx"
                    class="rounded-xl p-4 border text-sm flex items-start gap-2"
                    :class="ins.type === 'danger' ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200' : ins.type === 'warning' ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200' : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'"
                >
                    <span class="font-semibold">{{ ins.title }}:</span>
                    <span>{{ ins.message }}</span>
                </div>
            </div>

            <!-- 5. Charts Section (identik CI3 _charts.php) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-8 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-sm font-semibold">Tren Penjualan ({{ filters.date_from }} s/d {{ filters.date_to }})</h3>
                        <span class="text-xs text-gray-400">{{ charts?.daily_sales?.length || 0 }} titik data</span>
                    </div>
                    <div v-if="!salesChartPoints.rows.length" class="py-12 text-center text-sm text-gray-400">
                        Belum ada data penjualan pada periode ini.
                    </div>
                    <div v-else class="w-full overflow-x-auto">
                        <svg viewBox="0 0 600 175" class="w-full h-44">
                            <polygon :points="salesChartPoints.area" fill="rgba(67, 94, 190, 0.14)" />
                            <polyline fill="none" stroke="#435ebe" stroke-width="2.5" stroke-linejoin="round" :points="salesChartPoints.polyline" />
                            <circle
                                v-for="(pt, idx) in salesChartPoints.rows"
                                :key="idx"
                                :cx="pt.x"
                                :cy="pt.y"
                                r="3.5"
                                fill="#435ebe"
                            >
                                <title>{{ pt.date }}: {{ formatRp(pt.total) }} ({{ pt.count }} trx)</title>
                            </circle>
                        </svg>
                    </div>
                </div>

                <div class="lg:col-span-4 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-3">
                    <h3 class="text-sm font-semibold">Distribusi Kategori</h3>
                    <div v-if="!charts?.category_distribution?.length" class="py-10 text-center text-sm text-gray-400">
                        Belum ada data kategori.
                    </div>
                    <div v-for="cat in charts?.category_distribution || []" :key="cat.category" class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-medium truncate pr-2">{{ cat.category }}</span>
                            <span class="font-semibold">{{ formatRp(cat.total) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full bg-[#435ebe]" :style="{ width: `${(Number(cat.total) / categoryMax) * 100}%` }" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. 3 Tables Section (identik CI3 _tables.php) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                        <h3 class="font-semibold text-sm">Produk Terlaris</h3>
                        <Link :href="route('reports.index')" class="text-xs text-[#435ebe] hover:underline">Lihat Semua →</Link>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-if="!topProducts?.length" class="p-5 text-sm text-gray-500">Belum ada data produk.</div>
                        <div v-for="(prod, idx) in topProducts" :key="prod.item_name" class="px-5 py-3 flex justify-between items-center text-sm">
                            <div class="flex items-center gap-2 min-w-0 pr-2">
                                <span class="w-5 text-center text-xs">{{ idx === 0 ? '🥇' : idx === 1 ? '🥈' : idx === 2 ? '🥉' : idx + 1 }}</span>
                                <div class="min-w-0">
                                    <div class="font-medium truncate">{{ prod.item_name }}</div>
                                    <div class="text-xs text-gray-500">{{ prod.qty_sold }} terjual</div>
                                </div>
                            </div>
                            <div class="font-semibold text-xs">{{ formatRp(prod.revenue) }}</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                        <h3 class="font-semibold text-sm">Customer dengan Tagihan</h3>
                        <Link :href="route('receivables.index')" class="text-xs text-[#435ebe] hover:underline">Lihat Semua →</Link>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-if="!topCustomers?.length" class="p-5 text-sm text-gray-500">Tidak ada tagihan aktif.</div>
                        <div v-for="cust in topCustomers" :key="cust.id" class="px-5 py-3 flex justify-between items-center text-sm">
                            <div class="min-w-0 pr-2">
                                <div class="font-medium truncate">{{ cust.name }}</div>
                                <div class="text-xs text-gray-500 capitalize">{{ cust.customer_type }} • {{ cust.phone || '-' }}</div>
                            </div>
                            <div class="font-semibold text-xs text-rose-600">{{ formatRp(cust.total_piutang) }}</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                        <h3 class="font-semibold text-sm">Transaksi Terbaru</h3>
                        <Link :href="route('transactions.index')" class="text-xs text-[#435ebe] hover:underline">Lihat Semua →</Link>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-for="trx in recentTransactions" :key="trx.id" class="px-5 py-3 flex justify-between items-center text-sm">
                            <div>
                                <div class="font-medium">{{ trx.invoice_number }}</div>
                                <div class="text-xs text-gray-500">{{ trx.customer_name || 'Umum' }} • {{ formatDateTime(trx.transaction_date) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-xs">{{ formatRp(trx.total) }}</div>
                                <span class="text-[11px] uppercase" :class="trx.payment_status === 'lunas' ? 'text-emerald-600' : 'text-amber-600'">
                                    {{ trx.payment_status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. POS Balances Row (identik CI3) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-xl p-5 text-white shadow-sm bg-gradient-to-br from-[#667eea] to-[#764ba2]">
                    <div class="text-xs opacity-90 uppercase">POS Operasional</div>
                    <div class="mt-2 text-2xl font-bold">{{ formatRp(posBalances.operasional) }}</div>
                    <div class="text-xs opacity-75 mt-1">Pendapatan Jasa</div>
                </div>
                <div class="rounded-xl p-5 text-white shadow-sm bg-gradient-to-br from-[#11998e] to-[#38ef7d]">
                    <div class="text-xs opacity-90 uppercase">POS Restok</div>
                    <div class="mt-2 text-2xl font-bold">{{ formatRp(posBalances.restok) }}</div>
                    <div class="text-xs opacity-75 mt-1">Dana Pembelian Stok</div>
                </div>
                <div class="rounded-xl p-5 text-white shadow-sm bg-gradient-to-br from-[#eb3349] to-[#f45c43]">
                    <div class="text-xs opacity-90 uppercase">POS Laba &amp; Cadangan</div>
                    <div class="mt-2 text-2xl font-bold">{{ formatRp(posBalances.laba) }}</div>
                    <div class="text-xs opacity-75 mt-1">Keuntungan Bersih</div>
                </div>
            </div>

            <!-- 8. Ringkasan Piutang + Aging -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="font-semibold text-sm">Ringkasan Piutang</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="receivablesSummary.overdue_count > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'">
                        {{ receivablesSummary.overdue_count > 0 ? `${receivablesSummary.overdue_count} Jatuh Tempo` : 'Semua Lancar' }}
                    </span>
                </div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                    <div class="md:col-span-3 text-center md:border-r border-gray-200 dark:border-gray-800">
                        <div class="text-xs text-gray-500">Total Piutang</div>
                        <div class="text-lg font-bold text-[#435ebe]">{{ formatRp(receivablesSummary.total_amount) }}</div>
                        <div class="text-xs text-gray-400">{{ receivablesSummary.total_count }} tagihan aktif</div>
                    </div>
                    <div class="md:col-span-2 text-center md:border-r border-gray-200 dark:border-gray-800">
                        <div class="text-xs text-gray-500">Jatuh Tempo</div>
                        <div class="text-lg font-bold" :class="receivablesSummary.overdue_count > 0 ? 'text-rose-600' : 'text-emerald-600'">{{ receivablesSummary.overdue_count }}</div>
                        <div class="text-xs text-gray-400">tagihan overdue</div>
                    </div>
                    <div class="md:col-span-7 grid grid-cols-5 gap-2 text-center">
                        <div v-for="bucket in agingLabels" :key="bucket.key">
                            <div class="text-[11px] text-gray-500 mb-1">{{ bucket.label }}</div>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="bucket.cls">{{ receivablesSummary.aging[bucket.key]?.count || 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 9. Low Stock Alerts & 10. Overdue Piutang Alerts (identik CI3) -->
            <div v-if="lowStockItems?.length" class="bg-white dark:bg-gray-900 rounded-xl border border-amber-300 dark:border-amber-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-amber-400/90 text-gray-950 font-semibold text-sm flex justify-between items-center">
                    <span>Peringatan Stok Rendah ({{ lowStockItems.length }} item)</span>
                    <Link :href="route('inventory.index')" class="text-xs underline">Kelola Stok</Link>
                </div>
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Barang</th>
                            <th class="px-4 py-2.5 text-left">Kategori</th>
                            <th class="px-4 py-2.5 text-center">Stok</th>
                            <th class="px-4 py-2.5 text-center">Min. Stok</th>
                            <th class="px-4 py-2.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="item in lowStockItems.slice(0, 5)" :key="item.id">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ item.code }}</td>
                            <td class="px-4 py-2.5 font-medium">{{ item.name }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ item.category?.name || '-' }}</td>
                            <td class="px-4 py-2.5 text-center"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">{{ item.stock }}</span></td>
                            <td class="px-4 py-2.5 text-center">{{ item.min_stock }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <Link :href="route('inventory.purchase')" class="px-2.5 py-1 rounded border border-[#435ebe] text-[#435ebe] text-xs font-medium">+ Restok</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="overduePiutang?.length" class="bg-white dark:bg-gray-900 rounded-xl border border-rose-300 dark:border-rose-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-rose-600 text-white font-semibold text-sm flex justify-between items-center">
                    <span>Piutang Jatuh Tempo ({{ overdueTotalCount }} tagihan)</span>
                    <Link :href="route('receivables.index', { status: 'overdue' })" class="text-xs underline">Lihat Semua</Link>
                </div>
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">No. Invoice</th>
                            <th class="px-4 py-2.5 text-left">Customer</th>
                            <th class="px-4 py-2.5 text-left">Jatuh Tempo</th>
                            <th class="px-4 py-2.5 text-center">Terlambat</th>
                            <th class="px-4 py-2.5 text-right">Sisa Tagihan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="p in overduePiutang" :key="p.id">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ p.invoice_number }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium">{{ p.customer_name }}</div>
                                <div class="text-xs text-gray-400">{{ p.customer_phone || '' }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ p.due_date }}</td>
                            <td class="px-4 py-2.5 text-center"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">{{ p.days_overdue }} hari</span></td>
                            <td class="px-4 py-2.5 text-right font-bold text-rose-600">{{ formatRp(p.remaining_amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
