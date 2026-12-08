<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    accounts: Array,
    selectedAccount: Object,
    openingBalance: Number,
    closingBalance: Number,
    mutations: Array,
    filters: Object,
});

const accountId = ref(props.filters.account_id || '');
const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);

const accountOptions = computed(() =>
    (props.accounts || []).map((a) => ({ value: String(a.id), label: `${a.code} - ${a.name}` }))
);

const totalDebit = computed(() => (props.mutations || []).reduce((s, m) => s + Number(m.debit || 0), 0));
const totalCredit = computed(() => (props.mutations || []).reduce((s, m) => s + Number(m.credit || 0), 0));

const applyFilter = () => {
    router.get(
        route('accounting.ledger'),
        { account_id: accountId.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Buku Besar" />
    <AuthenticatedLayout title="Buku Besar">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="shrink-0">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Buku Besar (General Ledger)</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Mutasi debit/kredit &amp; saldo berjalan per akun COA</p>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-72">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Pilih Akun</label>
                        <SelectInput v-model="accountId" :options="accountOptions" />
                    </div>
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Tampilkan
                    </button>
                </div>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 shrink-0">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Saldo Awal</div>
                    <div class="text-lg font-bold mt-1">{{ formatRp(openingBalance) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Mutasi Periode (Debit / Kredit)</div>
                    <div class="text-sm font-bold mt-1.5">
                        <span class="text-emerald-600">+{{ formatRp(totalDebit) }}</span> /
                        <span class="text-rose-600">-{{ formatRp(totalCredit) }}</span>
                    </div>
                </div>
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Saldo Akhir ({{ selectedAccount?.code }})</div>
                    <div class="text-lg font-bold mt-1">{{ formatRp(closingBalance) }}</div>
                </div>
            </div>

            <!-- Ledger Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">No. Jurnal</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Kredit</th>
                                <th class="px-4 py-3 text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr class="bg-gray-50/70 dark:bg-gray-800/40 font-semibold">
                                <td colspan="5" class="px-4 py-2.5 text-gray-600 dark:text-gray-300">Saldo Awal Periode</td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(openingBalance) }}</td>
                            </tr>
                            <tr v-for="m in mutations" :key="m.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 whitespace-nowrap text-xs text-gray-500">{{ formatDate(m.entry_date) }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-[#435ebe] dark:text-indigo-400">{{ m.journal_number }}</td>
                                <td class="px-4 py-2.5">
                                    <div>{{ m.description }}</div>
                                    <div v-if="m.memo" class="text-xs text-gray-400">{{ m.memo }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ m.debit > 0 ? formatRp(m.debit) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right">{{ m.credit > 0 ? formatRp(m.credit) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-bold">{{ formatRp(m.balance) }}</td>
                            </tr>
                            <tr v-if="!mutations || mutations.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada mutasi pada periode ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
