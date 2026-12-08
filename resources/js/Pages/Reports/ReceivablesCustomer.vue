<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime as formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    filters: Object,
    customerReceivables: Array,
    summary: Object,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const customerType = ref(props.filters.customer_type || '');

const typeOptions = [
    { value: '', label: 'Semua' },
    { value: 'biasa', label: 'Biasa' },
    { value: 'bengkel', label: 'Bengkel' },
];

const applyFilter = () => {
    router.get(
        route('reports.receivables-customer'),
        { date_from: dateFrom.value, date_to: dateTo.value, customer_type: customerType.value },
        { preserveState: true }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Laporan Piutang per Customer" />
    <AuthenticatedLayout title="Laporan Piutang per Customer">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Piutang per Customer</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Breakdown piutang berdasarkan customer</p>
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
                    <div class="w-40">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tipe Customer</label>
                        <SelectInput v-model="customerType" :options="typeOptions" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                    <a
                        :href="route('reports.export-receivables', { type: 'customer', date_from: dateFrom, date_to: dateTo })"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium"
                    >
                        Export JSON
                    </a>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Customer dengan Piutang</div>
                    <div class="text-2xl font-bold mt-1">{{ summary.total_customers }}</div>
                </div>
                <div class="bg-amber-400 text-gray-900 p-4 rounded-xl shadow-sm">
                    <div class="text-xs font-medium">Total Piutang Outstanding</div>
                    <div class="text-2xl font-bold mt-1">{{ formatRp(summary.total_outstanding) }}</div>
                </div>
                <div class="bg-sky-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Transaksi Piutang</div>
                    <div class="text-2xl font-bold mt-1">{{ summary.total_piutang_count }}</div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!customerReceivables || customerReceivables.length === 0" class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-900 text-sky-800 dark:text-sky-200 rounded-xl p-4 text-sm">
                Tidak ada data piutang untuk periode yang dipilih.
            </div>

            <!-- Customer Cards -->
            <div v-for="cr in customerReceivables" :key="cr.customer.id" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 font-bold text-base text-gray-900 dark:text-white">
                            <span>{{ cr.customer.name }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-xs capitalize"
                                :class="cr.customer.customer_type === 'bengkel' ? 'bg-sky-100 text-sky-700' : 'bg-gray-100 text-gray-700'"
                            >
                                {{ cr.customer.customer_type }}
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ cr.customer.phone || '-' }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-bold text-rose-600">{{ formatRp(cr.total_outstanding) }}</div>
                        <div class="text-xs text-gray-500">{{ cr.piutang_count }} piutang aktif</div>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-50 dark:bg-gray-800/60 rounded-xl p-4 border border-gray-200 dark:border-gray-700 text-xs space-y-2">
                            <div class="font-bold text-gray-600 dark:text-gray-300 uppercase">Informasi Kredit</div>
                            <div class="flex justify-between"><span>Credit Limit</span><span>{{ formatRp(cr.customer.credit_limit) }}</span></div>
                            <div class="flex justify-between"><span>Total Piutang</span><span class="text-rose-600 font-semibold">{{ formatRp(cr.total_outstanding) }}</span></div>
                            <div class="flex justify-between"><span>Sisa Limit</span><span class="text-emerald-600 font-semibold">{{ formatRp(Math.max(0, (cr.customer.credit_limit || 0) - cr.total_outstanding)) }}</span></div>
                            <div class="flex justify-between items-center">
                                <span>Utilisasi</span>
                                <span
                                    class="px-2 py-0.5 rounded-full font-semibold"
                                    :class="cr.credit_utilization >= 90 ? 'bg-rose-100 text-rose-700' : cr.credit_utilization >= 70 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'"
                                >
                                    {{ cr.credit_utilization }}%
                                </span>
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <div class="text-xs font-bold text-gray-500 uppercase mb-2">Aging Breakdown</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <template v-for="(data, bucket) in cr.aging" :key="bucket">
                                    <div v-if="data.count > 0" class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700">
                                        <div class="text-[11px] text-gray-500">{{ bucket }}</div>
                                        <div class="font-bold text-sm mt-0.5">{{ formatRp(data.total_amount) }}</div>
                                        <div class="text-[11px] text-gray-500">{{ data.count }} piutang</div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div v-if="cr.piutang_list && cr.piutang_list.length > 0" class="overflow-x-auto pt-2 border-t border-gray-200 dark:border-gray-800">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase">
                                <tr>
                                    <th class="px-3 py-2 text-left">No. Invoice</th>
                                    <th class="px-3 py-2 text-left">Tgl Transaksi</th>
                                    <th class="px-3 py-2 text-left">Jatuh Tempo</th>
                                    <th class="px-3 py-2 text-left">Status</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                    <th class="px-3 py-2 text-right">Terbayar</th>
                                    <th class="px-3 py-2 text-right">Sisa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="p in cr.piutang_list" :key="p.id">
                                    <td class="px-3 py-2 font-semibold text-[#435ebe]">{{ p.invoice_number }}</td>
                                    <td class="px-3 py-2">{{ formatDate(p.transaction_date) }}</td>
                                    <td class="px-3 py-2">{{ formatDate(p.due_date) }}</td>
                                    <td class="px-3 py-2 capitalize">{{ p.status }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(p.total_amount) }}</td>
                                    <td class="px-3 py-2 text-right">{{ formatRp(p.paid_amount) }}</td>
                                    <td class="px-3 py-2 text-right font-bold">{{ formatRp(p.remaining_amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
