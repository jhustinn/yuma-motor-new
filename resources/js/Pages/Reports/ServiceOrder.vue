<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDateTime as formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    yearOptions: Array,
    summary: Object,
    customerStats: Array,
    vehicleStats: Array,
    orders: Array,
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
        route('reports.service-order'),
        { month: month.value, year: year.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const applyMonthly = () => {
    dateFrom.value = '';
    dateTo.value = '';
    router.get(route('reports.service-order'), { month: month.value, year: year.value }, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const statusLabel = (s) => ({ pending: 'Pending', in_progress: 'Proses', completed: 'Selesai', cancelled: 'Batal' }[s] || s);
const statusClass = (s) =>
    ({
        pending: 'bg-amber-100 text-amber-800',
        in_progress: 'bg-sky-100 text-sky-700',
        completed: 'bg-emerald-100 text-emerald-700',
        cancelled: 'bg-rose-100 text-rose-700',
    }[s] || 'bg-gray-100 text-gray-700');
</script>

<template>
    <Head title="Laporan Service Order" />
    <AuthenticatedLayout title="Laporan Service Order">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Service Order</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Statistik service order, pelanggan, dan jenis kendaraan</p>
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

            <!-- Order Summary -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Total Order</div>
                    <div class="text-2xl font-bold text-[#435ebe] mt-1">{{ summary.total_orders }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Selesai</div>
                    <div class="text-2xl font-bold text-emerald-600 mt-1">{{ summary.completed }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Pending</div>
                    <div class="text-2xl font-bold text-amber-500 mt-1">{{ summary.pending }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Dibatalkan</div>
                    <div class="text-2xl font-bold text-rose-600 mt-1">{{ summary.cancelled }}</div>
                </div>
            </div>

            <!-- Revenue Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-emerald-600 text-white p-5 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Pendapatan</div>
                    <div class="text-2xl font-bold mt-1">{{ formatRp(summary.total_revenue) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">Dari order yang selesai</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Pendapatan Jasa</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ formatRp(summary.total_services) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Pendapatan Parts</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ formatRp(summary.total_parts) }}</div>
                </div>
            </div>

            <!-- Top 10 Customers & Vehicle Types -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Top 10 Pelanggan</div>
                    <div class="p-4">
                        <table v-if="customerStats && customerStats.length" class="min-w-full text-sm">
                            <thead class="text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                                <tr>
                                    <th class="py-2 text-left">Pelanggan</th>
                                    <th class="py-2 text-center">Order</th>
                                    <th class="py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="c in customerStats" :key="c.name">
                                    <td class="py-2 font-medium">{{ c.name }}</td>
                                    <td class="py-2 text-center">{{ c.count }}</td>
                                    <td class="py-2 text-right">{{ formatRp(c.total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="text-center text-sm text-gray-500 py-4">Tidak ada data</p>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Jenis Kendaraan</div>
                    <div class="p-4">
                        <table v-if="vehicleStats && vehicleStats.length" class="min-w-full text-sm">
                            <thead class="text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                                <tr>
                                    <th class="py-2 text-left">Tipe Kendaraan</th>
                                    <th class="py-2 text-center">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="v in vehicleStats" :key="v.type">
                                    <td class="py-2 font-medium">{{ v.type }}</td>
                                    <td class="py-2 text-center">{{ v.count }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="text-center text-sm text-gray-500 py-4">Tidak ada data</p>
                    </div>
                </div>
            </div>

            <!-- Order List -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden mb-4">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Daftar Service Order</div>
                <div class="overflow-x-auto max-h-[420px]">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3 text-left">No. WO</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Pelanggan</th>
                                <th class="px-4 py-3 text-left">Kendaraan</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="o in orders" :key="o.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 font-semibold">
                                    <Link :href="route('service-orders.show', o.id)" class="text-[#435ebe] dark:text-indigo-400 hover:underline">{{ o.wo_number }}</Link>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500">{{ formatDate(o.order_date) }}</td>
                                <td class="px-4 py-2.5">{{ o.customer_name }}</td>
                                <td class="px-4 py-2.5">
                                    <div>{{ o.vehicle_plate }}</div>
                                    <div v-if="o.vehicle_type" class="text-xs text-gray-500">{{ o.vehicle_type }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ formatRp(o.total) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="statusClass(o.status)">
                                        {{ statusLabel(o.status) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!orders || orders.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada service order pada bulan ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
