<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    trialBalance: Array,
    trialBalanceTotals: Object,
    incomeStatement: Object,
    balanceSheet: Object,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const activeTab = ref('income'); // 'income' | 'balance' | 'trial'

const applyFilter = () => {
    router.get(route('accounting.reports'), { date_from: dateFrom.value, date_to: dateTo.value }, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const isBalanceSheetBalanced = computed(
    () => Math.abs(Number(props.balanceSheet.total_assets || 0) - Number(props.balanceSheet.total_liabilities_and_equity || 0)) < 1
);
</script>

<template>
    <Head title="Laporan Akuntansi (Laba Rugi & Neraca)" />
    <AuthenticatedLayout title="Laporan Akuntansi">
        <div class="h-full overflow-y-auto pr-1 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Akuntansi</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Laba Rugi, Neraca (Balance Sheet), dan Neraca Saldo berbasis Jurnal Umum</p>
                </div>
            </div>

            <!-- Filter & Tabs -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Periode</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Tampilkan
                    </button>
                </div>

                <div class="flex gap-1.5 bg-gray-100 dark:bg-gray-800 p-1 rounded-lg text-xs font-semibold">
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-md transition-colors"
                        :class="activeTab === 'income' ? 'bg-[#435ebe] text-white' : 'text-gray-600 dark:text-gray-300'"
                        @click="activeTab = 'income'"
                    >
                        Laba Rugi
                    </button>
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-md transition-colors"
                        :class="activeTab === 'balance' ? 'bg-[#435ebe] text-white' : 'text-gray-600 dark:text-gray-300'"
                        @click="activeTab = 'balance'"
                    >
                        Neraca
                    </button>
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-md transition-colors"
                        :class="activeTab === 'trial' ? 'bg-[#435ebe] text-white' : 'text-gray-600 dark:text-gray-300'"
                        @click="activeTab = 'trial'"
                    >
                        Neraca Saldo
                    </button>
                </div>
            </div>

            <!-- 1. LABA RUGI -->
            <div v-if="activeTab === 'income'" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                    <h3 class="font-bold text-base">Laporan Laba Rugi</h3>
                    <span class="text-xs text-gray-500">{{ formatDate(filters.date_from) }} s/d {{ formatDate(filters.date_to) }}</span>
                </div>
                <div class="p-5 space-y-5 text-sm">
                    <div>
                        <h4 class="font-bold text-xs uppercase text-gray-500 mb-2">Pendapatan</h4>
                        <div class="space-y-1.5">
                            <div v-for="r in incomeStatement.revenues" :key="r.code" class="flex justify-between">
                                <span><span class="font-mono text-xs text-gray-400 mr-2">{{ r.code }}</span>{{ r.name }}</span>
                                <span class="font-medium">{{ formatRp(r.amount) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800 font-bold">
                                <span>Total Pendapatan</span>
                                <span class="text-[#435ebe]">{{ formatRp(incomeStatement.total_revenue) }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="font-bold text-xs uppercase text-gray-500 mb-2">Harga Pokok Penjualan (HPP)</h4>
                        <div class="space-y-1.5">
                            <div v-for="c in incomeStatement.cogs" :key="c.code" class="flex justify-between">
                                <span><span class="font-mono text-xs text-gray-400 mr-2">{{ c.code }}</span>{{ c.name }}</span>
                                <span class="font-medium text-rose-600">({{ formatRp(c.amount) }})</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800 font-bold">
                                <span>Laba Kotor (Gross Profit)</span>
                                <span class="text-emerald-600">{{ formatRp(incomeStatement.gross_profit) }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="font-bold text-xs uppercase text-gray-500 mb-2">Beban Operasional</h4>
                        <div class="space-y-1.5">
                            <div v-for="e in incomeStatement.expenses" :key="e.code" class="flex justify-between">
                                <span><span class="font-mono text-xs text-gray-400 mr-2">{{ e.code }}</span>{{ e.name }}</span>
                                <span class="font-medium text-rose-600">{{ formatRp(e.amount) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800 font-bold">
                                <span>Total Beban</span>
                                <span class="text-rose-600">({{ formatRp(incomeStatement.total_expenses) }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-[#0f172a] text-white flex justify-between items-center">
                        <span class="font-bold text-base">LABA BERSIH PERIODE</span>
                        <span class="text-xl font-bold" :class="incomeStatement.net_profit >= 0 ? 'text-emerald-400' : 'text-rose-400'">
                            {{ formatRp(incomeStatement.net_profit) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- 2. NERACA (BALANCE SHEET) -->
            <div v-else-if="activeTab === 'balance'" class="space-y-4">
                <div class="flex items-center justify-between bg-white dark:bg-gray-900 px-5 py-3 rounded-xl border border-gray-200 dark:border-gray-800 text-xs">
                    <span>Posisi Keuangan per <strong>{{ formatDate(filters.date_to) }}</strong></span>
                    <span class="px-2.5 py-0.5 rounded-full font-bold" :class="isBalanceSheetBalanced ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'">
                        {{ isBalanceSheetBalanced ? 'NERACA SEIMBANG' : 'TIDAK SEIMBANG' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-3 text-sm">
                        <h4 class="font-bold text-base border-b border-gray-200 dark:border-gray-800 pb-2">ASET</h4>
                        <div v-for="a in balanceSheet.assets" :key="a.code" class="flex justify-between">
                            <span><span class="font-mono text-xs text-gray-400 mr-2">{{ a.code }}</span>{{ a.name }}</span>
                            <span class="font-medium">{{ formatRp(a.amount) }}</span>
                        </div>
                        <div class="flex justify-between pt-3 border-t border-gray-200 dark:border-gray-800 font-bold text-base">
                            <span>TOTAL ASET</span>
                            <span class="text-[#435ebe]">{{ formatRp(balanceSheet.total_assets) }}</span>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-4 text-sm">
                        <div class="space-y-2">
                            <h4 class="font-bold text-base border-b border-gray-200 dark:border-gray-800 pb-2">KEWAJIBAN</h4>
                            <div v-for="l in balanceSheet.liabilities" :key="l.code" class="flex justify-between">
                                <span><span class="font-mono text-xs text-gray-400 mr-2">{{ l.code }}</span>{{ l.name }}</span>
                                <span class="font-medium">{{ formatRp(l.amount) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-gray-100 dark:border-gray-800 font-semibold">
                                <span>Total Kewajiban</span>
                                <span>{{ formatRp(balanceSheet.total_liabilities) }}</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <h4 class="font-bold text-base border-b border-gray-200 dark:border-gray-800 pb-2">MODAL</h4>
                            <div v-for="e in balanceSheet.equities" :key="e.code" class="flex justify-between">
                                <span><span class="font-mono text-xs text-gray-400 mr-2">{{ e.code }}</span>{{ e.name }}</span>
                                <span class="font-medium">{{ formatRp(e.amount) }}</span>
                            </div>
                            <div class="flex justify-between text-emerald-600">
                                <span>Laba Periode Berjalan</span>
                                <span class="font-medium">{{ formatRp(balanceSheet.current_earnings) }}</span>
                            </div>
                            <div class="flex justify-between pt-3 border-t border-gray-200 dark:border-gray-800 font-bold text-base">
                                <span>TOTAL KEWAJIBAN &amp; MODAL</span>
                                <span class="text-emerald-600">{{ formatRp(balanceSheet.total_liabilities_and_equity) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. NERACA SALDO (TRIAL BALANCE) -->
            <div v-else class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                    <h3 class="font-bold text-base">Neraca Saldo (Trial Balance)</h3>
                    <span class="text-xs text-gray-500">s/d {{ formatDate(filters.date_to) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Kode</th>
                                <th class="px-4 py-3 text-left">Nama Akun</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Kredit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="row in trialBalance" :key="row.id">
                                <td class="px-4 py-2.5 font-mono text-xs text-[#435ebe]">{{ row.code }}</td>
                                <td class="px-4 py-2.5 font-medium">{{ row.name }}</td>
                                <td class="px-4 py-2.5 text-right">{{ row.debit > 0 ? formatRp(row.debit) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right">{{ row.credit > 0 ? formatRp(row.credit) : '-' }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                            <tr>
                                <td colspan="2" class="px-4 py-3">TOTAL</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(trialBalanceTotals.debit) }}</td>
                                <td class="px-4 py-3 text-right">{{ formatRp(trialBalanceTotals.credit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
