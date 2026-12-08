<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    accounts: Array,
    budgetCategories: Array,
    expenseAccounts: Array,
    openingAccounts: Array,
    suggestedBalances: Object,
    hasOpeningBalance: Boolean,
    filters: Object,
});

const type = ref(props.filters.type || '');
const search = ref(props.filters.search || '');
const showModal = ref(false);
const showOpeningModal = ref(false);
const showMappingModal = ref(false);
const editing = ref(null);

const openingForm = useForm({
    entry_date: new Date().toISOString().slice(0, 10),
    entries: (props.openingAccounts || []).map((a) => ({
        account_id: a.id,
        code: a.code,
        name: a.name,
        normal_balance: a.normal_balance,
        amount: 0,
    })),
});

const fillSuggestedOpening = () => {
    openingForm.entries.forEach((e) => {
        e.amount = Number(props.suggestedBalances?.[e.code] || 0);
    });
};

const openingEquityBalance = computed(() => {
    let debit = 0;
    let credit = 0;
    for (const e of openingForm.entries) {
        const amt = Number(e.amount || 0);
        if (e.normal_balance === 'debit') debit += amt;
        else credit += amt;
    }
    return debit - credit;
});

const submitOpening = () => {
    openingForm.post(route('accounting.opening-balance.store'), {
        onSuccess: () => (showOpeningModal.value = false),
    });
};

const mappingForm = useForm({
    mappings: (props.budgetCategories || []).map((c) => ({
        id: c.id,
        name: c.name,
        coa_account_id: c.coa_account_id ? String(c.coa_account_id) : '',
    })),
});

const expenseAccountOptions = computed(() => [
    { value: '', label: 'Default (6-1001 Beban Operasional)' },
    ...(props.expenseAccounts || []).map((a) => ({ value: String(a.id), label: `${a.code} - ${a.name}` })),
]);

const submitMapping = () => {
    mappingForm.post(route('accounting.budget-mapping.update'), {
        onSuccess: () => (showMappingModal.value = false),
    });
};

const typeOptions = [
    { value: '', label: 'Semua Tipe' },
    { value: 'asset', label: 'Aset (1xxx)' },
    { value: 'liability', label: 'Kewajiban (2xxx)' },
    { value: 'equity', label: 'Modal (3xxx)' },
    { value: 'revenue', label: 'Pendapatan (4xxx)' },
    { value: 'cogs', label: 'HPP (5xxx)' },
    { value: 'expense', label: 'Beban (6xxx)' },
];

const formTypeOptions = typeOptions.filter((o) => o.value !== '');

const form = useForm({
    code: '',
    name: '',
    type: 'expense',
    normal_balance: 'debit',
    is_active: true,
    description: '',
});

watch(
    () => form.type,
    (val) => {
        if (!editing.value) {
            form.normal_balance = ['liability', 'equity', 'revenue'].includes(val) ? 'credit' : 'debit';
        }
    }
);

const applyFilter = () => {
    router.get(route('accounting.coa'), { type: type.value, search: search.value }, { preserveState: true, replace: true });
};

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.type = 'expense';
    form.normal_balance = 'debit';
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (acc) => {
    editing.value = acc;
    form.code = acc.code;
    form.name = acc.name;
    form.type = acc.type;
    form.normal_balance = acc.normal_balance;
    form.is_active = Boolean(acc.is_active);
    form.description = acc.description || '';
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('accounting.coa.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('accounting.coa.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (acc) => {
    if (confirm(`Hapus akun "${acc.code} - ${acc.name}"?`)) {
        router.delete(route('accounting.coa.destroy', acc.id));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const typeBadge = (t) =>
    ({
        asset: 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
        liability: 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        equity: 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300',
        revenue: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
        cogs: 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300',
        expense: 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
    }[t] || 'bg-gray-100 text-gray-700');

const typeLabel = (t) =>
    ({
        asset: 'Aset',
        liability: 'Kewajiban',
        equity: 'Modal',
        revenue: 'Pendapatan',
        cogs: 'HPP',
        expense: 'Beban',
    }[t] || t);
</script>

<template>
    <Head title="Chart of Accounts (COA)" />
    <AuthenticatedLayout title="Chart of Accounts (COA)">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Chart of Accounts (COA)</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Daftar akun akuntansi &amp; saldo berjalan</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="px-3.5 py-2 rounded-lg border border-emerald-500 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white text-sm font-medium transition-colors"
                        @click="showOpeningModal = true"
                    >
                        {{ hasOpeningBalance ? 'Ubah Saldo Awal' : 'Setup Saldo Awal' }}
                    </button>
                    <button
                        type="button"
                        class="px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-sm font-medium"
                        @click="showMappingModal = true"
                    >
                        Mapping Akun Biaya
                    </button>
                    <Link :href="route('accounting.journals')" class="px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-sm font-medium">
                        Jurnal Umum
                    </Link>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm" @click="openCreate">
                        + Tambah Akun
                    </button>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <form @submit.prevent="applyFilter" class="flex flex-wrap items-end gap-3">
                    <div class="w-48">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tipe Akun</label>
                        <SelectInput v-model="type" :options="typeOptions" />
                    </div>
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cari Kode / Nama Akun</label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="1-1101 / Kas..."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm"
                        />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium">
                        Filter
                    </button>
                </form>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Kode</th>
                                <th class="px-4 py-3 text-left">Nama Akun</th>
                                <th class="px-4 py-3 text-center">Tipe</th>
                                <th class="px-4 py-3 text-center">Normal</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Kredit</th>
                                <th class="px-4 py-3 text-right">Saldo</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="acc in accounts" :key="acc.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 font-mono font-semibold text-[#435ebe] dark:text-indigo-400">{{ acc.code }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                        <span>{{ acc.name }}</span>
                                        <span v-if="acc.is_system" class="px-1.5 py-0.5 rounded text-[10px] bg-gray-100 dark:bg-gray-800 text-gray-500">Sistem</span>
                                    </div>
                                    <div v-if="acc.description" class="text-xs text-gray-500 dark:text-gray-400">{{ acc.description }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="typeBadge(acc.type)">
                                        {{ typeLabel(acc.type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs uppercase text-gray-500">{{ acc.normal_balance }}</td>
                                <td class="px-4 py-2.5 text-right text-gray-600 dark:text-gray-300">{{ formatRp(acc.total_debit) }}</td>
                                <td class="px-4 py-2.5 text-right text-gray-600 dark:text-gray-300">{{ formatRp(acc.total_credit) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold" :class="acc.balance < 0 ? 'text-rose-600' : 'text-gray-900 dark:text-white'">
                                    {{ formatRp(acc.balance) }}
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-2.5">
                                    <Link :href="route('accounting.ledger', { account_id: acc.id })" class="text-sky-600 dark:text-sky-400 hover:underline text-xs font-medium">
                                        Buku Besar
                                    </Link>
                                    <button type="button" class="text-[#435ebe] dark:text-indigo-400 hover:underline text-xs font-medium" @click="openEdit(acc)">Edit</button>
                                    <button v-if="!acc.is_system" type="button" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-medium" @click="remove(acc)">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">{{ editing ? 'Edit Akun COA' : 'Tambah Akun COA' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Kode Akun</label>
                            <input v-model="form.code" type="text" required placeholder="6-1004" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Tipe</label>
                            <SelectInput v-model="form.type" :options="formTypeOptions" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Akun</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Saldo Normal</label>
                        <SelectInput
                            v-model="form.normal_balance"
                            :options="[
                                { value: 'debit', label: 'Debit' },
                                { value: 'credit', label: 'Kredit' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Modal Setup Saldo Awal -->
        <div v-if="showOpeningModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-xl w-full p-6">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Setup Saldo Awal Neraca</h3>
                        <p class="text-xs text-gray-500">Selisih otomatis diseimbangkan ke akun 3-1001 Modal Pemilik.</p>
                    </div>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white text-xs font-semibold transition-colors"
                        @click="fillSuggestedOpening"
                    >
                        Isi Otomatis dari Data Sistem
                    </button>
                </div>
                <form @submit.prevent="submitOpening" class="space-y-4">
                    <div class="w-56">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tanggal Saldo Awal</label>
                        <DatePicker v-model="openingForm.entry_date" :clearable="false" />
                    </div>
                    <div class="max-h-64 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg">
                        <div v-for="item in openingForm.entries" :key="item.account_id" class="px-3 py-2 flex items-center justify-between gap-3 text-sm">
                            <div>
                                <span class="font-mono text-xs text-[#435ebe] mr-2">{{ item.code }}</span>
                                <span class="font-medium">{{ item.name }}</span>
                            </div>
                            <input v-model.number="item.amount" type="number" min="0" class="w-40 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                        </div>
                    </div>
                    <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-xs flex justify-between items-center">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">Otomatis ke 3-1001 Modal Pemilik:</span>
                        <span class="font-bold text-[#435ebe] dark:text-indigo-300">{{ formatRp(openingEquityBalance) }}</span>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showOpeningModal = false">Batal</button>
                        <button type="submit" :disabled="openingForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Simpan Saldo Awal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Mapping Kategori Biaya -->
        <div v-if="showMappingModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-xl w-full p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">Mapping Kategori Pengeluaran ke COA</h3>
                <p class="text-xs text-gray-500 mb-4">Pengeluaran baru pada kategori berikut otomatis masuk ke akun Beban COA yang dipilih.</p>
                <form @submit.prevent="submitMapping" class="space-y-4">
                    <div class="max-h-72 overflow-y-auto space-y-2.5 pr-1">
                        <div v-for="m in mappingForm.mappings" :key="m.id" class="grid grid-cols-1 sm:grid-cols-2 gap-2 items-center">
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ m.name }}</span>
                            <SelectInput v-model="m.coa_account_id" :options="expenseAccountOptions" size="xs" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showMappingModal = false">Batal</button>
                        <button type="submit" :disabled="mappingForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Simpan Mapping
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
