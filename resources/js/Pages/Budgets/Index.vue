<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    categories: Array,
    budgets: Array,
    expenses: Array,
    filters: Object,
});

const month = ref(props.filters.month);
const year = ref(props.filters.year);

watch([month, year], () => {
    router.get(route('budgets.index'), { month: month.value, year: year.value }, { preserveState: true, replace: true });
});

const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const monthOptions = monthNames.map((name, idx) => ({ value: idx + 1, label: name }));
const curYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 5 }, (_, i) => ({ value: curYear - 2 + i, label: String(curYear - 2 + i) }));

const totals = computed(() => {
    const totalBudget = props.budgets.reduce((s, b) => s + Number(b.budget_amount || 0), 0);
    const totalSpent = props.budgets.reduce((s, b) => s + Number(b.spent_amount || 0), 0);
    return {
        budget: totalBudget,
        spent: totalSpent,
        remaining: totalBudget - totalSpent,
    };
});

const showBudgetModal = ref(false);
const showExpenseModal = ref(false);

const budgetForm = useForm({
    month: props.filters.month,
    year: props.filters.year,
    category_id: '',
    budget_amount: 0,
    notes: '',
});

const expenseForm = useForm({
    expense_date: new Date().toISOString().slice(0, 10),
    category_id: '',
    amount: 0,
    description: '',
});

const submitBudget = () => {
    budgetForm.month = month.value;
    budgetForm.year = year.value;
    budgetForm.post(route('budgets.store-budget'), {
        onSuccess: () => {
            showBudgetModal.value = false;
            budgetForm.reset('category_id', 'budget_amount', 'notes');
        },
    });
};

const submitExpense = () => {
    expenseForm.post(route('budgets.store-expense'), {
        onSuccess: () => {
            showExpenseModal.value = false;
            expenseForm.reset('category_id', 'amount', 'description');
        },
    });
};

const copyPrevious = () => {
    if (confirm('Salin budget dari bulan sebelumnya?')) {
        router.post(route('budgets.copy-previous'), {
            target_month: month.value,
            target_year: year.value,
        });
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Budget & Pengeluaran" />
    <AuthenticatedLayout title="Budget">
        <div class="space-y-5">
            <!-- Header & Actions (identik CI3 budgets/index.php) -->
            <div class="flex flex-wrap justify-between items-center gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Kelola Budget &amp; Pengeluaran</h2>
                    <p class="text-xs text-gray-500">Pantau anggaran bulanan dan realisasi pengeluaran</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="px-3.5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold" @click="showBudgetModal = true">
                        + Buat Budget
                    </button>
                    <button type="button" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold" @click="showExpenseModal = true">
                        + Catat Pengeluaran
                    </button>
                </div>
            </div>

            <!-- Filter + Copy Previous -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="flex flex-wrap gap-2 items-center">
                    <div class="w-40">
                        <SelectInput v-model="month" :options="monthOptions" />
                    </div>
                    <div class="w-28">
                        <SelectInput v-model="year" :options="yearOptions" />
                    </div>
                </div>
                <button type="button" class="px-3.5 py-2 rounded-lg border border-[#435ebe] text-[#435ebe] hover:bg-[#435ebe]/5 text-xs font-medium" @click="copyPrevious">
                    Salin dari Bulan Sebelumnya
                </button>
            </div>

            <!-- 3 Summary Cards (identik CI3) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-[#435ebe] text-white p-5 rounded-xl shadow-sm">
                    <div class="text-xs opacity-80 uppercase">Total Budget</div>
                    <div class="mt-1 text-2xl font-bold">{{ formatRp(totals.budget) }}</div>
                </div>
                <div class="bg-amber-500 text-slate-950 p-5 rounded-xl shadow-sm">
                    <div class="text-xs opacity-80 uppercase font-semibold">Total Terpakai</div>
                    <div class="mt-1 text-2xl font-bold">{{ formatRp(totals.spent) }}</div>
                </div>
                <div class="text-white p-5 rounded-xl shadow-sm" :class="totals.remaining >= 0 ? 'bg-emerald-600' : 'bg-rose-600'">
                    <div class="text-xs opacity-80 uppercase">Sisa Budget</div>
                    <div class="mt-1 text-2xl font-bold">{{ formatRp(totals.remaining) }}</div>
                </div>
            </div>

            <!-- Realisasi & Pengeluaran -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-4">
                    <h3 class="font-semibold text-sm">Realisasi Anggaran</h3>
                    <div v-if="budgets.length === 0" class="text-sm text-gray-500">Belum ada anggaran bulan ini.</div>
                    <div v-for="b in budgets" :key="b.id" class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="font-medium">{{ b.category_name }}</span>
                            <span class="text-gray-500 text-xs">{{ formatRp(b.spent_amount) }} / {{ formatRp(b.budget_amount) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div
                                class="h-full rounded-full"
                                :class="b.spent_amount > b.budget_amount ? 'bg-rose-500' : 'bg-[#435ebe]'"
                                :style="{ width: `${Math.min(100, b.budget_amount > 0 ? (b.spent_amount / b.budget_amount) * 100 : 0)}%` }"
                            />
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Daftar Pengeluaran</div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-96 overflow-y-auto">
                        <div v-if="expenses.length === 0" class="p-5 text-sm text-gray-500">Belum ada pengeluaran bulan ini.</div>
                        <div v-for="e in expenses" :key="e.id" class="px-5 py-3 flex justify-between text-sm">
                            <div>
                                <div class="font-medium">{{ e.description }}</div>
                                <div class="text-xs text-gray-500">{{ e.category_name }} • {{ formatDate(e.expense_date) }}</div>
                            </div>
                            <div class="font-semibold text-rose-600">{{ formatRp(e.amount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showBudgetModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">Set Anggaran Bulanan</h3>
                <form @submit.prevent="submitBudget" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kategori</label>
                        <SelectInput
                            v-model="budgetForm.category_id"
                            required
                            :options="[{ value: '', label: '-- Pilih Kategori --' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nominal Anggaran</label>
                        <input v-model.number="budgetForm.budget_amount" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showBudgetModal = false">Batal</button>
                        <button type="submit" :disabled="budgetForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div v-if="showExpenseModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">Catat Pengeluaran</h3>
                <form @submit.prevent="submitExpense" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal</label>
                        <DatePicker v-model="expenseForm.expense_date" :clearable="false" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kategori</label>
                        <SelectInput
                            v-model="expenseForm.category_id"
                            required
                            :options="[{ value: '', label: '-- Pilih Kategori --' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nominal</label>
                        <input v-model.number="expenseForm.amount" type="number" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Keterangan</label>
                        <input v-model="expenseForm.description" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showExpenseModal = false">Batal</button>
                        <button type="submit" :disabled="expenseForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
