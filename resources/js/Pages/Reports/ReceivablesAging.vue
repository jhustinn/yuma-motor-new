<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDateTime as formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    filters: Object,
    groupedPiutang: Object,
    bucketTotals: Object,
    grandTotal: Number,
    totalCount: Number,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);

const applyFilter = () => {
    router.get(route('reports.receivables-aging'), { date_from: dateFrom.value, date_to: dateTo.value }, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const bucketBadgeClass = (bucket) =>
    ({
        Current: 'bg-emerald-100 text-emerald-700',
        '1-30 days': 'bg-sky-100 text-sky-700',
        '31-60 days': 'bg-amber-100 text-amber-800',
        '61-90 days': 'bg-orange-100 text-orange-700',
        'Over 90 days': 'bg-rose-100 text-rose-700',
    }[bucket] || 'bg-gray-100 text-gray-700');

const bucketBarClass = (bucket) =>
    ({
        Current: 'bg-emerald-500',
        '1-30 days': 'bg-sky-500',
        '31-60 days': 'bg-amber-400',
        '61-90 days': 'bg-orange-500',
        'Over 90 days': 'bg-rose-500',
    }[bucket] || 'bg-gray-400');
</script>

<template>
    <Head title="Laporan Aging Piutang" />
    <AuthenticatedLayout title="Laporan Aging Piutang">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Aging Piutang</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Analisis umur piutang berdasarkan jatuh tempo</p>
                </div>
                <Link :href="route('reports.index')" class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>

            <!-- Filter & Export -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                    <a
                        :href="route('reports.export-receivables', { type: 'aging', date_from: dateFrom, date_to: dateTo })"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium"
                    >
                        Export JSON
                    </a>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Piutang</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(grandTotal) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ totalCount }} piutang aktif</div>
                </div>
                <div class="bg-emerald-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Current (Belum Jatuh Tempo)</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(bucketTotals['Current']?.total_amount) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ bucketTotals['Current']?.count || 0 }} piutang</div>
                </div>
                <div class="bg-amber-400 text-gray-900 p-4 rounded-xl shadow-sm">
                    <div class="text-xs font-medium">1-30 Hari</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(bucketTotals['1-30 days']?.total_amount) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ bucketTotals['1-30 days']?.count || 0 }} piutang</div>
                </div>
                <div class="bg-rose-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Lebih dari 90 Hari</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(bucketTotals['Over 90 days']?.total_amount) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ bucketTotals['Over 90 days']?.count || 0 }} piutang</div>
                </div>
            </div>

            <!-- Distribusi Aging -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Distribusi Aging</div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                    <div class="space-y-3 text-xs">
                        <div v-for="(data, bucket) in bucketTotals" :key="bucket">
                            <div class="flex justify-between mb-1">
                                <span class="font-medium">{{ bucket }}</span>
                                <span>{{ grandTotal > 0 ? ((data.total_amount / grandTotal) * 100).toFixed(1) : '0.0' }}%</span>
                            </div>
                            <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full rounded-full" :class="bucketBarClass(bucket)" :style="{ width: (grandTotal > 0 ? (data.total_amount / grandTotal) * 100 : 0) + '%' }" />
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Kategori Aging</th>
                                    <th class="px-3 py-2 text-center">Jumlah</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                    <th class="px-3 py-2 text-right">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(data, bucket) in bucketTotals" :key="'tbl-' + bucket">
                                    <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="bucketBadgeClass(bucket)">{{ bucket }}</span></td>
                                    <td class="px-3 py-2 text-center">{{ data.count }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(data.total_amount) }}</td>
                                    <td class="px-3 py-2 text-right">{{ grandTotal > 0 ? ((data.total_amount / grandTotal) * 100).toFixed(1) : '0.0' }}%</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                                <tr>
                                    <td class="px-3 py-2">Total</td>
                                    <td class="px-3 py-2 text-center">{{ totalCount }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(grandTotal) }}</td>
                                    <td class="px-3 py-2 text-right">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Detailed Bucket Tables -->
            <template v-for="(items, bucket) in groupedPiutang" :key="'grp-' + bucket">
                <div v-if="items && items.length > 0" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center gap-2 font-bold text-sm">
                        <span class="px-2.5 py-0.5 rounded-full text-xs" :class="bucketBadgeClass(bucket)">{{ bucket }}</span>
                        <span>{{ items.length }} piutang - {{ formatRp(bucketTotals[bucket]?.total_amount) }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800/80 text-xs uppercase text-gray-600 dark:text-gray-300">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">No. Invoice</th>
                                    <th class="px-4 py-2.5 text-left">Customer</th>
                                    <th class="px-4 py-2.5 text-left">Tgl Transaksi</th>
                                    <th class="px-4 py-2.5 text-left">Jatuh Tempo</th>
                                    <th class="px-4 py-2.5 text-center">Hari Lewat</th>
                                    <th class="px-4 py-2.5 text-right">Total</th>
                                    <th class="px-4 py-2.5 text-right">Terbayar</th>
                                    <th class="px-4 py-2.5 text-right">Sisa</th>
                                    <th class="px-4 py-2.5 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="p in items" :key="p.id">
                                    <td class="px-4 py-2.5 font-semibold text-[#435ebe]">{{ p.invoice_number }}</td>
                                    <td class="px-4 py-2.5">
                                        <div>{{ p.customer_name }}</div>
                                        <div class="text-xs text-gray-500">{{ p.customer_phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5">{{ formatDate(p.transaction_date) }}</td>
                                    <td class="px-4 py-2.5">{{ formatDate(p.due_date) }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span v-if="p.days_overdue > 0" class="px-2 py-0.5 rounded-full text-xs bg-rose-100 text-rose-700 font-semibold">{{ p.days_overdue }} hari</span>
                                        <span v-else class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700 font-semibold">-</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">{{ formatRp(p.total_amount) }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ formatRp(p.paid_amount) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold">{{ formatRp(p.remaining_amount) }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        <Link :href="route('receivables.index')" class="px-2.5 py-1 rounded bg-[#435ebe] text-white text-xs hover:bg-[#364fa8]">Bayar</Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
