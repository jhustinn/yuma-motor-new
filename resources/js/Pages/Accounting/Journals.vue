<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    journals: Object,
    accounts: Array,
    filters: Object,
});

const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const referenceType = ref(props.filters.reference_type || '');
const search = ref(props.filters.search || '');
const showModal = ref(false);
const tableLoading = ref(false);

const refOptions = [
    { value: '', label: 'Semua Sumber' },
    { value: 'transaction', label: 'Penjualan POS' },
    { value: 'service_order', label: 'Service Order' },
    { value: 'piutang_payment', label: 'Pelunasan Piutang' },
    { value: 'expense', label: 'Pengeluaran' },
    { value: 'purchase_order', label: 'Purchase Order' },
    { value: 'manual', label: 'Jurnal Manual' },
];

const accountOptions = computed(() => [
    { value: '', label: '-- Pilih Akun --' },
    ...(props.accounts || []).map((a) => ({ value: a.id, label: `${a.code} - ${a.name}` })),
]);

const form = useForm({
    entry_date: new Date().toISOString().slice(0, 10),
    description: '',
    lines: [
        { account_id: '', debit: 0, credit: 0, memo: '' },
        { account_id: '', debit: 0, credit: 0, memo: '' },
    ],
});

const totalDebit = computed(() => form.lines.reduce((s, l) => s + Number(l.debit || 0), 0));
const totalCredit = computed(() => form.lines.reduce((s, l) => s + Number(l.credit || 0), 0));
const isBalanced = computed(() => totalDebit.value > 0 && Math.abs(totalDebit.value - totalCredit.value) < 0.01);

const applyFilter = () => {
    router.get(
        route('accounting.journals'),
        { date_from: dateFrom.value, date_to: dateTo.value, reference_type: referenceType.value, search: search.value },
        {
            only: ['journals', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

const syncHistorical = () => {
    router.post(route('accounting.journals.sync'));
};

const voidJournal = (j) => {
    if (confirm(`Void jurnal ${j.journal_number}?`)) {
        router.post(route('accounting.journals.void', j.id));
    }
};

const addLine = () => form.lines.push({ account_id: '', debit: 0, credit: 0, memo: '' });
const removeLine = (idx) => {
    if (form.lines.length > 2) form.lines.splice(idx, 1);
};

const submit = () => {
    form.post(route('accounting.journals.store'), {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
            form.entry_date = new Date().toISOString().slice(0, 10);
            form.lines = [
                { account_id: '', debit: 0, credit: 0, memo: '' },
                { account_id: '', debit: 0, credit: 0, memo: '' },
            ];
        },
    });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const refLabel = (t) =>
    ({
        transaction: 'POS',
        service_order: 'Service',
        piutang_payment: 'Piutang',
        expense: 'Beban',
        purchase_order: 'PO',
        manual: 'Manual',
    }[t] || t);
</script>

<template>
    <Head title="Jurnal Umum" />
    <AuthenticatedLayout title="Jurnal Umum">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Jurnal Umum</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Otomatis dari POS, Service Order, Piutang, Pengeluaran, &amp; Jurnal Manual</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="px-3.5 py-2 rounded-lg border border-[#435ebe] text-[#435ebe] dark:text-indigo-300 hover:bg-[#435ebe] hover:text-white text-sm font-medium transition-colors"
                        @click="syncHistorical"
                    >
                        Sinkronkan Auto-Jurnal
                    </button>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm" @click="showModal = true">
                        + Jurnal Manual
                    </button>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <form @submit.prevent="applyFilter" class="flex flex-wrap items-end gap-3">
                    <div class="w-60">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" />
                    </div>
                    <div class="w-44">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Sumber</label>
                        <SelectInput v-model="referenceType" :options="refOptions" />
                    </div>
                    <div class="w-56">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cari No. Jurnal / Ket.</label>
                        <input v-model="search" type="text" placeholder="JRN-... / invoice..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium">Filter</button>
                </form>
            </div>

            <!-- Journals List (Table-only scroll) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto divide-y divide-gray-200 dark:divide-gray-800" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <div v-for="j in journals.data" :key="j.id" class="p-4 space-y-2 hover:bg-gray-50/60 dark:hover:bg-gray-800/30">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="font-mono font-bold text-sm text-[#435ebe] dark:text-indigo-400">{{ j.journal_number }}</span>
                                <span class="text-xs text-gray-500">{{ formatDate(j.entry_date) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300">
                                    {{ refLabel(j.reference_type) }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase"
                                    :class="j.status === 'posted' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                >
                                    {{ j.status }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ j.description }}</span>
                                <button
                                    v-if="j.status === 'posted'"
                                    type="button"
                                    class="text-xs text-rose-600 hover:underline font-medium"
                                    @click="voidJournal(j)"
                                >
                                    Void
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs border border-gray-100 dark:border-gray-800 rounded-lg overflow-hidden">
                                <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-500">
                                    <tr>
                                        <th class="px-3 py-1.5 text-left">Akun</th>
                                        <th class="px-3 py-1.5 text-left">Memo</th>
                                        <th class="px-3 py-1.5 text-right w-36">Debit</th>
                                        <th class="px-3 py-1.5 text-right w-36">Kredit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="l in j.lines" :key="l.id">
                                        <td class="px-3 py-1.5" :class="Number(l.credit) > 0 ? 'pl-8 text-gray-600 dark:text-gray-300' : 'font-medium text-gray-900 dark:text-white'">
                                            {{ l.account?.code }} — {{ l.account?.name }}
                                        </td>
                                        <td class="px-3 py-1.5 text-gray-500">{{ l.memo || '-' }}</td>
                                        <td class="px-3 py-1.5 text-right font-medium">{{ Number(l.debit) > 0 ? formatRp(l.debit) : '-' }}</td>
                                        <td class="px-3 py-1.5 text-right font-medium">{{ Number(l.credit) > 0 ? formatRp(l.credit) : '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-if="!journals.data || journals.data.length === 0" class="p-10 text-center text-sm text-gray-500">
                        Belum ada jurnal. Klik <strong>Sinkronkan Auto-Jurnal</strong> untuk membuat jurnal otomatis dari transaksi yang sudah ada.
                    </div>
                </div>

                <!-- Reusable Partial Pagination -->
                <Pagination
                    :pagination="journals"
                    :only="['journals', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>

        <!-- Modal Manual Journal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-2xl w-full p-6">
                <h3 class="text-lg font-bold mb-4">Buat Jurnal Manual</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tanggal</label>
                            <DatePicker v-model="form.entry_date" :clearable="false" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Keterangan</label>
                            <input v-model="form.description" type="text" required placeholder="Setoran modal / pembelian alat..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                    </div>

                    <div class="space-y-2 border-t border-gray-200 dark:border-gray-800 pt-3 max-h-64 overflow-y-auto">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-semibold uppercase text-gray-500">Baris Jurnal (Debit = Kredit)</span>
                            <button type="button" class="text-xs text-[#435ebe] font-semibold" @click="addLine">+ Tambah Baris</button>
                        </div>
                        <div v-for="(line, idx) in form.lines" :key="idx" class="grid grid-cols-12 gap-2 items-center">
                            <div class="col-span-5">
                                <SelectInput v-model="line.account_id" :options="accountOptions" size="xs" />
                            </div>
                            <input v-model.number="line.debit" type="number" min="0" placeholder="Debit" class="col-span-3 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs text-right" />
                            <input v-model.number="line.credit" type="number" min="0" placeholder="Kredit" class="col-span-3 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs text-right" />
                            <button type="button" class="col-span-1 text-rose-600 text-sm font-bold" @click="removeLine(idx)">×</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                        <div>
                            Total Debit: <span class="font-bold">{{ formatRp(totalDebit) }}</span> •
                            Total Kredit: <span class="font-bold">{{ formatRp(totalCredit) }}</span>
                        </div>
                        <span class="font-bold" :class="isBalanced ? 'text-emerald-600' : 'text-rose-600'">
                            {{ isBalanced ? 'SEIMBANG' : 'BELUM SEIMBANG' }}
                        </span>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing || !isBalanced" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] disabled:opacity-50 text-white font-semibold text-sm">
                            Posting Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
