<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    filters: Object,
    balances: Object,
    summary: Object,
    transactions: Array,
});

const posType = ref(props.filters.pos_type || '');
const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);

const posOptions = [
    { value: '', label: 'Semua Pos' },
    { value: 'operasional', label: 'Operasional' },
    { value: 'restok', label: 'Restok' },
    { value: 'laba', label: 'Laba' },
];

const applyFilter = () => {
    router.get(
        route('reports.cashflow'),
        { pos_type: posType.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Laporan Cashflow" />
    <AuthenticatedLayout title="Laporan Cashflow">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Cashflow</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Riwayat transaksi dan saldo untuk setiap pos keuangan</p>
                </div>
                <Link :href="route('reports.index')" class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>

            <!-- Current Balances -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 shrink-0">
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">POS Operasional</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(balances.operasional) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">Untuk gaji mekanik &amp; operasional</div>
                </div>
                <div class="bg-sky-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">POS Restok</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(balances.restok) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">Untuk pembelian stok barang</div>
                </div>
                <div class="bg-emerald-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">POS Laba &amp; Cadangan</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(balances.laba) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">Keuntungan &amp; dana cadangan</div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-44">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Pos Keuangan</label>
                        <SelectInput v-model="posType" :options="posOptions" />
                    </div>
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                </div>
            </div>

            <!-- Summary by Pos -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 shrink-0">
                <div v-for="(data, key) in summary" :key="key" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm text-xs space-y-1.5">
                    <div class="font-bold text-sm capitalize text-gray-900 dark:text-white">{{ key }}</div>
                    <div class="flex justify-between"><span>Masuk (Credit)</span><span class="text-emerald-600 font-semibold">+{{ formatRp(data.credit) }}</span></div>
                    <div class="flex justify-between"><span>Keluar (Debit)</span><span class="text-rose-600 font-semibold">-{{ formatRp(data.debit) }}</span></div>
                    <div class="flex justify-between pt-1.5 border-t border-gray-200 dark:border-gray-800 font-bold">
                        <span>Net</span>
                        <span :class="data.net >= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ formatRp(data.net) }}</span>
                    </div>
                </div>
            </div>

            <!-- Transaction History (Table-only scroll) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 font-bold text-sm shrink-0">
                    Riwayat Transaksi ({{ transactions.length }})
                </div>
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Pos</th>
                                <th class="px-4 py-3 text-left">Tipe</th>
                                <th class="px-4 py-3 text-right">Jumlah</th>
                                <th class="px-4 py-3 text-right">Saldo Setelah</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-left">User</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 whitespace-nowrap text-xs text-gray-500">{{ formatDateTime(tx.created_at) }}</td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize"
                                        :class="{
                                            'bg-indigo-100 text-[#435ebe]': tx.pos_type === 'operasional',
                                            'bg-sky-100 text-sky-700': tx.pos_type === 'restok',
                                            'bg-emerald-100 text-emerald-700': tx.pos_type === 'laba',
                                        }"
                                    >
                                        {{ tx.pos_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                        :class="tx.transaction_type === 'credit' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                    >
                                        {{ tx.transaction_type === 'credit' ? 'Masuk' : 'Keluar' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold" :class="tx.transaction_type === 'credit' ? 'text-emerald-600' : 'text-rose-600'">
                                    {{ tx.transaction_type === 'credit' ? '+' : '-' }}{{ formatRp(tx.amount) }}
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(tx.balance_after) }}</td>
                                <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ tx.description || '-' }}</td>
                                <td class="px-4 py-2.5 text-gray-500">{{ tx.user_name || '-' }}</td>
                            </tr>
                            <tr v-if="!transactions || transactions.length === 0">
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">Tidak ada transaksi cashflow pada periode ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
