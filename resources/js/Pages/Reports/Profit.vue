<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    yearOptions: Array,
    report: Object,
});

const month = ref(Number(props.filters.month));
const year = ref(Number(props.filters.year));
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const monthOptions = [
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

const yearSelectOptions = computed(() =>
    (props.yearOptions || []).map((y) => ({ value: Number(y), label: String(y) }))
);

const applyFilter = () => {
    router.get(
        route('reports.profit'),
        { month: month.value, year: year.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const applyMonthly = () => {
    dateFrom.value = '';
    dateTo.value = '';
    router.get(route('reports.profit'), { month: month.value, year: year.value }, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const badgePctClass = (pct, high = 20, mid = 10) => {
    if (pct >= high) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (pct >= mid) return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
    return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
};

const maxComparisonVal = computed(() => {
    const b = props.report.customer_type_data.biasa;
    const w = props.report.customer_type_data.bengkel;
    return Math.max(1, b.revenue, b.hpp, w.revenue, w.hpp);
});

const totalPositiveMargin = computed(() => {
    const mBiasa = Math.max(0, props.report.customer_type_data.biasa.margin);
    const mBengkel = Math.max(0, props.report.customer_type_data.bengkel.margin);
    return mBiasa + mBengkel;
});

const biasaMarginShare = computed(() => {
    if (totalPositiveMargin.value <= 0) return 50;
    return (Math.max(0, props.report.customer_type_data.biasa.margin) / totalPositiveMargin.value) * 100;
});
</script>

<template>
    <Head title="Laporan Profit & Margin" />
    <AuthenticatedLayout title="Laporan Profit & Margin">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Profit &amp; Margin</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Analisis keuntungan dari penjualan produk dan jasa</p>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-medium text-sm"
                        @click="applyFilter"
                    >
                        Filter
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Total Pendapatan</div>
                    <div class="mt-1 text-2xl font-bold text-[#435ebe] dark:text-indigo-400">{{ formatRp(report.total_revenue) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ report.transaction_count }} transaksi, {{ report.service_order_count }} service order
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Total HPP</div>
                    <div class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ formatRp(report.total_hpp) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Harga Pokok Penjualan</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Total Margin</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(report.total_margin) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ report.total_margin_pct }}% dari pendapatan</div>
                </div>
            </div>

            <!-- Customer Type Comparison -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm text-gray-900 dark:text-white">
                    Perbandingan Tipe Customer (Biasa vs Bengkel)
                </div>
                <div class="p-5 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 dark:bg-gray-800/60 rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                            <h4 class="font-bold text-sm text-[#435ebe] dark:text-indigo-400 mb-3">Customer Biasa (Retail)</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Pendapatan</span><span class="font-bold text-gray-900 dark:text-white">{{ formatRp(report.customer_type_data.biasa.revenue) }}</span></div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">HPP</span><span class="text-rose-600 dark:text-rose-400">{{ formatRp(report.customer_type_data.biasa.hpp) }}</span></div>
                                <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700"><span class="font-bold">Margin</span><span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(report.customer_type_data.biasa.margin) }}</span></div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 dark:text-gray-300">Persentase Margin</span>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="badgePctClass(report.customer_type_data.biasa.margin_pct, 20, 10)">
                                        {{ report.customer_type_data.biasa.margin_pct }}%
                                    </span>
                                </div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Jumlah Transaksi</span><span>{{ report.customer_type_data.biasa.transaction_count }} transaksi</span></div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Jumlah Service Order</span><span>{{ report.customer_type_data.biasa.service_order_count }} order</span></div>
                            </div>
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-800/60 rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                            <h4 class="font-bold text-sm text-sky-600 dark:text-sky-400 mb-3">Customer Bengkel (Wholesale)</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Pendapatan</span><span class="font-bold text-gray-900 dark:text-white">{{ formatRp(report.customer_type_data.bengkel.revenue) }}</span></div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">HPP</span><span class="text-rose-600 dark:text-rose-400">{{ formatRp(report.customer_type_data.bengkel.hpp) }}</span></div>
                                <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700"><span class="font-bold">Margin</span><span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(report.customer_type_data.bengkel.margin) }}</span></div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 dark:text-gray-300">Persentase Margin</span>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="badgePctClass(report.customer_type_data.bengkel.margin_pct, 15, 5)">
                                        {{ report.customer_type_data.bengkel.margin_pct }}%
                                    </span>
                                </div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Jumlah Transaksi</span><span>{{ report.customer_type_data.bengkel.transaction_count }} transaksi</span></div>
                                <div class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Jumlah Service Order</span><span>{{ report.customer_type_data.bengkel.service_order_count }} order</span></div>
                            </div>
                        </div>
                    </div>

                    <!-- Comparison Charts -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                        <div>
                            <h5 class="text-center text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Perbandingan Pendapatan vs HPP</h5>
                            <div class="space-y-3 text-xs">
                                <div>
                                    <div class="flex justify-between mb-1"><span>Customer Biasa - Pendapatan</span><span class="font-semibold">{{ formatRp(report.customer_type_data.biasa.revenue) }}</span></div>
                                    <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-sky-500 rounded-full" :style="{ width: (report.customer_type_data.biasa.revenue / maxComparisonVal * 100) + '%' }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between mb-1"><span>Customer Biasa - HPP</span><span class="font-semibold">{{ formatRp(report.customer_type_data.biasa.hpp) }}</span></div>
                                    <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-rose-500 rounded-full" :style="{ width: (report.customer_type_data.biasa.hpp / maxComparisonVal * 100) + '%' }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between mb-1"><span>Customer Bengkel - Pendapatan</span><span class="font-semibold">{{ formatRp(report.customer_type_data.bengkel.revenue) }}</span></div>
                                    <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-teal-500 rounded-full" :style="{ width: (report.customer_type_data.bengkel.revenue / maxComparisonVal * 100) + '%' }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between mb-1"><span>Customer Bengkel - HPP</span><span class="font-semibold">{{ formatRp(report.customer_type_data.bengkel.hpp) }}</span></div>
                                    <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-amber-500 rounded-full" :style="{ width: (report.customer_type_data.bengkel.hpp / maxComparisonVal * 100) + '%' }" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col items-center justify-center">
                            <h5 class="text-center text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Perbandingan Margin</h5>
                            <div class="relative w-40 h-40">
                                <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                                    <circle cx="18" cy="18" r="15.915" fill="none" stroke="currentColor" class="text-teal-500" stroke-width="5" />
                                    <circle
                                        cx="18"
                                        cy="18"
                                        r="15.915"
                                        fill="none"
                                        stroke="currentColor"
                                        class="text-sky-500"
                                        stroke-width="5"
                                        :stroke-dasharray="`${biasaMarginShare} ${100 - biasaMarginShare}`"
                                    />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-[10px] text-gray-500">Total Margin</span>
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ formatRp(totalPositiveMargin) }}</span>
                                </div>
                            </div>
                            <div class="flex gap-4 mt-3 text-xs">
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500" />Biasa ({{ biasaMarginShare.toFixed(1) }}%)</span>
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-teal-500" />Bengkel ({{ (100 - biasaMarginShare).toFixed(1) }}%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Margin Breakdown -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Margin Produk</div>
                    <div class="p-5 space-y-2.5 text-sm">
                        <div class="flex justify-between"><span>Pendapatan Produk</span><span class="font-bold">{{ formatRp(report.product_revenue) }}</span></div>
                        <div class="flex justify-between"><span>HPP Produk</span><span class="text-rose-600 dark:text-rose-400">{{ formatRp(report.product_hpp) }}</span></div>
                        <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800"><span class="font-bold">Margin Produk</span><span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(report.product_margin) }}</span></div>
                        <div class="flex justify-between items-center">
                            <span>Persentase Margin</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="badgePctClass(report.product_margin_pct, 20, 10)">{{ report.product_margin_pct }}%</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Margin Jasa</div>
                    <div class="p-5 space-y-2.5 text-sm">
                        <div class="flex justify-between"><span>Pendapatan Jasa</span><span class="font-bold">{{ formatRp(report.service_revenue) }}</span></div>
                        <div class="flex justify-between"><span>HPP Jasa</span><span class="text-rose-600 dark:text-rose-400">{{ formatRp(report.service_hpp) }}</span></div>
                        <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800"><span class="font-bold">Margin Jasa</span><span class="font-bold text-emerald-600 dark:text-emerald-400">{{ formatRp(report.service_margin) }}</span></div>
                        <div class="flex justify-between items-center">
                            <span>Persentase Margin</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="badgePctClass(report.service_margin_pct, 50, 30)">{{ report.service_margin_pct }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Service Health Indicator -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Kesehatan Jasa</div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between"><span>Pendapatan Jasa</span><span>{{ formatRp(report.service_revenue) }}</span></div>
                        <div class="flex justify-between"><span>Biaya Mekanik</span><span>{{ formatRp(report.mechanic_cost) }}</span></div>
                        <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800">
                            <span class="font-bold">Selisih</span>
                            <span class="font-bold" :class="(report.service_revenue - report.mechanic_cost) >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                {{ formatRp(report.service_revenue - report.mechanic_cost) }}
                            </span>
                        </div>
                    </div>
                    <div
                        class="p-4 rounded-xl text-center border"
                        :class="report.service_health === 'healthy'
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900 dark:text-emerald-300'
                            : 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-900 dark:text-rose-300'"
                    >
                        <div class="font-bold text-sm">{{ report.service_health === 'healthy' ? 'SEHAT' : 'PERLU PERHATIAN' }}</div>
                        <div class="text-xs mt-1">
                            {{ report.service_health === 'healthy' ? 'Pendapatan jasa mencukupi biaya mekanik' : 'Pendapatan jasa belum mencukupi biaya mekanik' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="pb-4">
                <Link :href="route('reports.index')" class="inline-flex items-center px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
