<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime as formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    payments: Array,
    summary: Object,
    customers: Array,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const customerId = ref(props.filters.customer_id || '');

const customerOptions = computed(() => [
    { value: '', label: 'Semua Customer' },
    ...(props.customers || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const applyFilter = () => {
    router.get(
        route('reports.receivables-payments'),
        { date_from: dateFrom.value, date_to: dateTo.value, customer_id: customerId.value },
        { preserveState: true }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const methodList = [
    { key: 'cash', name: 'Cash', bar: 'bg-emerald-500', badge: 'bg-emerald-100 text-emerald-700' },
    { key: 'transfer', name: 'Transfer', bar: 'bg-sky-500', badge: 'bg-sky-100 text-sky-700' },
    { key: 'check', name: 'Cek/Giro', bar: 'bg-amber-400', badge: 'bg-amber-100 text-amber-800' },
];
</script>

<template>
    <Head title="Laporan Riwayat Pembayaran Piutang" />
    <AuthenticatedLayout title="Laporan Riwayat Pembayaran Piutang">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Riwayat Pembayaran Piutang</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Riwayat pembayaran cicilan piutang</p>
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
                    <div class="w-56">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Customer</label>
                        <SelectInput v-model="customerId" :options="customerOptions" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                    <a
                        :href="route('reports.export-receivables', { type: 'payments', date_from: dateFrom, date_to: dateTo })"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium"
                    >
                        Export JSON
                    </a>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-emerald-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Pembayaran</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.total_amount) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ summary.total_payments }} transaksi</div>
                </div>
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Pembayaran Cash</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.by_method.cash.total) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ summary.by_method.cash.count }} transaksi</div>
                </div>
                <div class="bg-sky-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Pembayaran Transfer</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.by_method.transfer.total) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ summary.by_method.transfer.count }} transaksi</div>
                </div>
                <div class="bg-amber-400 text-gray-900 p-4 rounded-xl shadow-sm">
                    <div class="text-xs font-medium">Pembayaran Cek</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.by_method.check.total) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">{{ summary.by_method.check.count }} transaksi</div>
                </div>
            </div>

            <!-- Method Breakdown -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <h4 class="font-bold text-sm mb-4">Distribusi Metode Pembayaran</h4>
                    <div class="space-y-3 text-xs">
                        <div v-for="m in methodList" :key="m.key">
                            <div class="flex justify-between mb-1">
                                <span class="font-medium">{{ m.name }}</span>
                                <span>{{ summary.total_amount > 0 ? ((summary.by_method[m.key].total / summary.total_amount) * 100).toFixed(1) : '0.0' }}%</span>
                            </div>
                            <div class="w-full h-3 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="h-full rounded-full" :class="m.bar" :style="{ width: (summary.total_amount > 0 ? (summary.by_method[m.key].total / summary.total_amount) * 100 : 0) + '%' }" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                    <h4 class="font-bold text-sm mb-3">Ringkasan per Metode</h4>
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs">
                            <tr>
                                <th class="px-3 py-2 text-left">Metode</th>
                                <th class="px-3 py-2 text-center">Jumlah</th>
                                <th class="px-3 py-2 text-right">Total</th>
                                <th class="px-3 py-2 text-right">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="m in methodList" :key="'row-' + m.key">
                                <td class="px-3 py-2 font-medium">{{ m.name }}</td>
                                <td class="px-3 py-2 text-center">{{ summary.by_method[m.key].count }}</td>
                                <td class="px-3 py-2 text-right">{{ formatRp(summary.by_method[m.key].total) }}</td>
                                <td class="px-3 py-2 text-right">{{ summary.total_amount > 0 ? ((summary.by_method[m.key].total / summary.total_amount) * 100).toFixed(1) : '0.0' }}%</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                            <tr>
                                <td class="px-3 py-2">Total</td>
                                <td class="px-3 py-2 text-center">{{ summary.total_payments }}</td>
                                <td class="px-3 py-2 text-right">{{ formatRp(summary.total_amount) }}</td>
                                <td class="px-3 py-2 text-right">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Payment History Table -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden mb-4">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Riwayat Pembayaran</div>
                <div v-if="!payments || payments.length === 0" class="p-4 text-sm text-sky-700 bg-sky-50 dark:bg-sky-950/40 dark:text-sky-200">
                    Tidak ada data pembayaran untuk periode yang dipilih.
                </div>
                <div v-else class="overflow-x-auto max-h-[420px]">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">No. Invoice</th>
                                <th class="px-4 py-3 text-left">Customer</th>
                                <th class="px-4 py-3 text-left">Metode</th>
                                <th class="px-4 py-3 text-right">Jumlah Bayar</th>
                                <th class="px-4 py-3 text-right">Sisa Setelah Bayar</th>
                                <th class="px-4 py-3 text-left">Diterima Oleh</th>
                                <th class="px-4 py-3 text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="p in payments" :key="p.id">
                                <td class="px-4 py-2.5">{{ formatDate(p.payment_date) }}</td>
                                <td class="px-4 py-2.5 font-semibold text-[#435ebe]">{{ p.invoice_number }}</td>
                                <td class="px-4 py-2.5">
                                    <div>{{ p.customer_name }}</div>
                                    <div class="text-xs text-gray-500">{{ p.customer_phone || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize"
                                        :class="p.payment_method === 'cash' ? 'bg-emerald-100 text-emerald-700' : p.payment_method === 'transfer' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ p.payment_method || 'cash' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-emerald-600">{{ formatRp(p.payment_amount) }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <span v-if="Number(p.remaining_after_payment) <= 0" class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700 font-semibold">LUNAS</span>
                                    <span v-else>{{ formatRp(p.remaining_after_payment) }}</span>
                                </td>
                                <td class="px-4 py-2.5">{{ p.received_by_name || '-' }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ p.notes || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
