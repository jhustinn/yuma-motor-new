<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    categoryReport: Array,
    totals: Object,
});

const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');

const applyFilter = () => {
    router.get(route('reports.category'), { date_from: dateFrom.value, date_to: dateTo.value }, { preserveState: true });
};

const resetFilter = () => {
    dateFrom.value = '';
    dateTo.value = '';
    router.get(route('reports.category'), {}, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const totalMarginPct = computed(() => {
    if (!props.totals?.total_value) return 0;
    return Number(((props.totals.total_potential_margin / props.totals.total_value) * 100).toFixed(2));
});

const maxPotentialMargin = computed(() =>
    Math.max(1, ...(props.categoryReport || []).map((c) => Number(c.potential_margin || 0)))
);

const maxTotalValue = computed(() =>
    Math.max(1, ...(props.categoryReport || []).map((c) => Number(c.total_value || 0)))
);
</script>

<template>
    <Head title="Laporan per Kategori" />
    <AuthenticatedLayout title="Laporan per Kategori">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan per Kategori</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Ringkasan nilai stok dan potensi margin per kategori barang</p>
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
                    <button v-if="dateFrom || dateTo" type="button" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-xs" @click="resetFilter">
                        Reset
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Total Kategori</div>
                    <div class="text-2xl font-bold text-[#435ebe] mt-1">{{ categoryReport.length }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Total Item</div>
                    <div class="text-2xl font-bold text-sky-600 mt-1">{{ totals.total_items }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Total Nilai Stok</div>
                    <div class="text-xl font-bold text-emerald-600 mt-1">{{ formatRp(totals.total_value) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Potensi Margin</div>
                    <div class="text-xl font-bold text-amber-500 mt-1">{{ formatRp(totals.total_potential_margin) }}</div>
                </div>
            </div>

            <!-- Category Table -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Detail per Kategori</div>
                <div class="overflow-x-auto max-h-[380px]">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3 text-left">Kategori</th>
                                <th class="px-4 py-3 text-center">Jumlah Item</th>
                                <th class="px-4 py-3 text-center">Total Stok</th>
                                <th class="px-4 py-3 text-right">Nilai Stok (HPP)</th>
                                <th class="px-4 py-3 text-right">Potensi Margin</th>
                                <th class="px-4 py-3 text-center">Avg Margin %</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="cat in categoryReport" :key="cat.category_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ cat.category_name }}</td>
                                <td class="px-4 py-3 text-center">{{ cat.item_count }}</td>
                                <td class="px-4 py-3 text-center">{{ cat.total_stock }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(cat.total_value) }}</td>
                                <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-400 font-medium">{{ formatRp(cat.potential_margin) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                        :class="cat.avg_margin_pct >= 30 ? 'bg-emerald-100 text-emerald-700' : cat.avg_margin_pct >= 15 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700'"
                                    >
                                        {{ cat.avg_margin_pct }}%
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                            <tr>
                                <td class="px-4 py-3">TOTAL</td>
                                <td class="px-4 py-3 text-center">{{ totals.total_items }}</td>
                                <td class="px-4 py-3 text-center">{{ totals.total_stock }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(totals.total_value) }}</td>
                                <td class="px-4 py-3 text-right text-emerald-600">{{ formatRp(totals.total_potential_margin) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-[#435ebe] text-white">{{ totalMarginPct }}%</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pb-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <h4 class="font-bold text-sm mb-4">Distribusi Nilai Stok</h4>
                    <div class="space-y-3 text-xs">
                        <div v-for="cat in categoryReport" :key="'val-' + cat.category_id">
                            <div class="flex justify-between mb-1">
                                <span class="font-medium">{{ cat.category_name }}</span>
                                <span>{{ formatRp(cat.total_value) }}</span>
                            </div>
                            <div class="w-full h-2.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full bg-[#435ebe] rounded-full" :style="{ width: (cat.total_value / maxTotalValue * 100) + '%' }" />
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <h4 class="font-bold text-sm mb-4">Distribusi Potensi Margin</h4>
                    <div class="space-y-3 text-xs">
                        <div v-for="cat in categoryReport" :key="'mar-' + cat.category_id">
                            <div class="flex justify-between mb-1">
                                <span class="font-medium">{{ cat.category_name }}</span>
                                <span class="text-emerald-600 font-semibold">{{ formatRp(cat.potential_margin) }}</span>
                            </div>
                            <div class="w-full h-2.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" :style="{ width: (Math.max(0, cat.potential_margin) / maxPotentialMargin * 100) + '%' }" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
