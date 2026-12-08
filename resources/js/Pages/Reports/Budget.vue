<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    yearOptions: Array,
    yearlySummary: Array,
    monthlyData: Array,
    yearlyTotals: Object,
});

const year = ref(Number(props.filters.year));
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const yearSelectOptions = computed(() =>
    (props.yearOptions || []).map((y) => ({ value: Number(y), label: String(y) }))
);

const applyFilter = () => {
    router.get(
        route('reports.budget'),
        { year: year.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const applyYearly = () => {
    dateFrom.value = '';
    dateTo.value = '';
    router.get(route('reports.budget'), { year: year.value }, { preserveState: true });
};

const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const shortMonths = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const totalPct = computed(() => {
    if (!props.yearlyTotals?.total_budget) return 0;
    return Number(((props.yearlyTotals.total_realisasi / props.yearlyTotals.total_budget) * 100).toFixed(1));
});

const maxMonthlyVal = computed(() =>
    Math.max(1, ...(props.monthlyData || []).flatMap((m) => [Number(m.budget_amount || 0), Number(m.realisasi || 0)]))
);
</script>

<template>
    <Head title="Laporan Budget Tahunan" />
    <AuthenticatedLayout title="Laporan Budget Tahunan">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Budget Tahunan</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perbandingan budget vs realisasi per kategori</p>
                </div>
                <Link :href="route('reports.index')" class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                </div>
            </div>

            <!-- Yearly Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 text-center shadow-sm">
                    <div class="text-xs text-gray-500">Total Budget {{ filters.year }}</div>
                    <div class="text-2xl font-bold text-[#435ebe] mt-1">{{ formatRp(yearlyTotals.total_budget) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 text-center shadow-sm">
                    <div class="text-xs text-gray-500">Total Realisasi</div>
                    <div class="text-2xl font-bold text-sky-600 mt-1">{{ formatRp(yearlyTotals.total_realisasi) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 text-center shadow-sm">
                    <div class="text-xs text-gray-500">Total Selisih</div>
                    <div class="text-2xl font-bold mt-1" :class="yearlyTotals.total_variance >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                        {{ formatRp(yearlyTotals.total_variance) }}
                    </div>
                </div>
            </div>

            <!-- Yearly Summary by Category -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">
                    Ringkasan per Kategori - Tahun {{ filters.year }}
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Kategori</th>
                                <th class="px-4 py-3 text-right">Total Budget</th>
                                <th class="px-4 py-3 text-right">Total Realisasi</th>
                                <th class="px-4 py-3 text-right">Selisih</th>
                                <th class="px-4 py-3 text-center w-44">% Terpakai</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="cat in yearlySummary" :key="cat.category_id">
                                <td class="px-4 py-3 font-semibold">{{ cat.category_name }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(cat.total_budget) }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(cat.total_realisasi) }}</td>
                                <td class="px-4 py-3 text-right" :class="cat.total_variance >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                    {{ formatRp(cat.total_variance) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="w-full h-5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden relative">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="cat.total_realisasi > cat.total_budget ? 'bg-rose-500' : (cat.total_budget > 0 && (cat.total_realisasi / cat.total_budget) * 100 > 80) ? 'bg-amber-400' : 'bg-emerald-500'"
                                            :style="{ width: Math.min(cat.total_budget > 0 ? (cat.total_realisasi / cat.total_budget) * 100 : 0, 100) + '%' }"
                                        />
                                        <span class="absolute inset-0 flex items-center justify-center text-[11px] font-bold text-gray-900 dark:text-white">
                                            {{ cat.total_budget > 0 ? ((cat.total_realisasi / cat.total_budget) * 100).toFixed(1) : '0.0' }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                        :class="cat.total_realisasi > cat.total_budget ? 'bg-rose-100 text-rose-700' : (cat.total_budget > 0 && (cat.total_realisasi / cat.total_budget) * 100 > 80) ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'"
                                    >
                                        {{ cat.total_realisasi > cat.total_budget ? 'Over Budget' : (cat.total_budget > 0 && (cat.total_realisasi / cat.total_budget) * 100 > 80) ? 'Hampir Penuh' : 'Normal' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                            <tr>
                                <td class="px-4 py-3">TOTAL</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(yearlyTotals.total_budget) }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(yearlyTotals.total_realisasi) }}</td>
                                <td class="px-4 py-3 text-right" :class="yearlyTotals.total_variance >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                    {{ formatRp(yearlyTotals.total_variance) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs bg-[#435ebe] text-white">{{ totalPct }}%</span>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Monthly Breakdown & Chart -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pb-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Breakdown Bulanan</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300">
                                <tr>
                                    <th class="px-3 py-2 text-left">Bulan</th>
                                    <th class="px-3 py-2 text-right">Budget</th>
                                    <th class="px-3 py-2 text-right">Realisasi</th>
                                    <th class="px-3 py-2 text-right">Selisih</th>
                                    <th class="px-3 py-2 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="m in monthlyData" :key="m.month">
                                    <td class="px-3 py-2 font-medium">{{ monthNames[m.month] }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(m.budget_amount) }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(m.realisasi) }}</td>
                                    <td class="px-3 py-2 text-right" :class="m.variance >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                        {{ formatRp(m.variance) }}
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span v-if="m.budget_amount === 0 && m.realisasi === 0" class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-500">-</span>
                                        <span v-else-if="m.realisasi > m.budget_amount && m.budget_amount > 0" class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-semibold">Over</span>
                                        <span v-else class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">OK</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-bold text-sm">Grafik Budget vs Realisasi</h4>
                        <div class="flex gap-3 text-xs">
                            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-[#435ebe]" />Budget</span>
                            <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-500" />Realisasi</span>
                        </div>
                    </div>
                    <div class="space-y-2.5 text-xs">
                        <div v-for="m in monthlyData" :key="'chart-' + m.month" class="flex items-center gap-2">
                            <span class="w-8 font-medium text-gray-500">{{ shortMonths[m.month] }}</span>
                            <div class="flex-1 space-y-1">
                                <div class="w-full h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#435ebe] rounded-full" :style="{ width: (m.budget_amount / maxMonthlyVal * 100) + '%' }" />
                                </div>
                                <div class="w-full h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" :style="{ width: (m.realisasi / maxMonthlyVal * 100) + '%' }" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
