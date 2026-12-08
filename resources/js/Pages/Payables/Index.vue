<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    payables: Object,
    summary: Object,
    suppliers: Array,
    filters: Object,
});

const status = ref(props.filters.status || '');
const supplierId = ref(props.filters.supplier_id || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const tableLoading = ref(false);

const showCreateModal = ref(false);
const showPayModal = ref(false);
const selectedPayable = ref(null);

const supplierOptions = computed(() => [
    { value: '', label: 'Semua Supplier' },
    ...(props.suppliers || []).map((s) => ({ value: String(s.id), label: s.name })),
]);

const createSupplierOptions = computed(() => [
    { value: '', label: '-- Pilih Supplier --' },
    ...(props.suppliers || []).map((s) => ({ value: String(s.id), label: s.name })),
]);

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'overdue', label: 'Jatuh Tempo (Overdue)' },
    { value: 'belum_lunas', label: 'Belum Lunas' },
    { value: 'lunas', label: 'Lunas' },
];

const createForm = useForm({
    supplier_id: '',
    invoice_number: '',
    payable_date: new Date().toISOString().slice(0, 10),
    due_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
    total_amount: 0,
    notes: '',
});

const payForm = useForm({
    payment_date: new Date().toISOString().slice(0, 10),
    payment_amount: 0,
    payment_method: 'transfer',
    notes: '',
});

const openPay = (p) => {
    selectedPayable.value = p;
    payForm.payment_date = new Date().toISOString().slice(0, 10);
    payForm.payment_amount = Number(p.remaining_amount || 0);
    payForm.payment_method = 'transfer';
    payForm.notes = '';
    showPayModal.value = true;
};

const submitCreate = () => {
    createForm.post(route('payables.store'), {
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const submitPay = () => {
    if (!selectedPayable.value) return;
    payForm.post(route('payables.payment', selectedPayable.value.id), {
        onSuccess: () => (showPayModal.value = false),
    });
};

const applyFilter = () => {
    router.get(
        route('payables.index'),
        { status: status.value, supplier_id: supplierId.value, date_from: dateFrom.value, date_to: dateTo.value },
        {
            only: ['payables', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Utang Supplier (AP)" />
    <AuthenticatedLayout title="Utang Supplier (AP)">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Utang Supplier (Accounts Payable)</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Kelola tagihan supplier dari Purchase Order &amp; pembayaran otomatis ke COA</p>
                </div>
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm" @click="showCreateModal = true">
                    + Catat Utang Supplier
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 shrink-0">
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Utang Aktif</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.total_outstanding) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Tagihan Belum Lunas</div>
                    <div class="text-xl font-bold mt-1">{{ summary.count_unpaid }} tagihan</div>
                </div>
                <div class="bg-rose-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Utang Jatuh Tempo</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.total_overdue) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Jumlah Overdue</div>
                    <div class="text-xl font-bold text-rose-600 mt-1">{{ summary.count_overdue }} tagihan</div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-60">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" />
                    </div>
                    <div class="w-48">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Supplier</label>
                        <SelectInput v-model="supplierId" :options="supplierOptions" />
                    </div>
                    <div class="w-44">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Status</label>
                        <SelectInput v-model="status" :options="statusOptions" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">No. Faktur / PO</th>
                                <th class="px-4 py-3 text-left">Supplier</th>
                                <th class="px-4 py-3 text-left">Tgl Tagihan</th>
                                <th class="px-4 py-3 text-left">Jatuh Tempo</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Terbayar</th>
                                <th class="px-4 py-3 text-right">Sisa Utang</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="p in payables.data" :key="p.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 font-semibold text-[#435ebe] dark:text-indigo-400">{{ p.invoice_number }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium">{{ p.supplier?.name || '-' }}</div>
                                    <div class="text-xs text-gray-400">{{ p.supplier?.phone || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ formatDate(p.payable_date) }}</td>
                                <td class="px-4 py-2.5 text-xs" :class="p.status === 'overdue' ? 'text-rose-600 font-bold' : 'text-gray-600 dark:text-gray-300'">
                                    {{ formatDate(p.due_date) }}
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(p.total_amount) }}</td>
                                <td class="px-4 py-2.5 text-right text-emerald-600">{{ formatRp(p.paid_amount) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-rose-600">{{ formatRp(p.remaining_amount) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': p.status === 'lunas',
                                            'bg-rose-100 text-rose-700': p.status === 'overdue',
                                            'bg-amber-100 text-amber-800': p.status === 'belum_lunas',
                                        }"
                                    >
                                        {{ p.status === 'lunas' ? 'Lunas' : p.status === 'overdue' ? 'Overdue' : 'Belum Lunas' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <button
                                        v-if="p.status !== 'lunas'"
                                        type="button"
                                        class="px-3 py-1 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-xs font-semibold"
                                        @click="openPay(p)"
                                    >
                                        Bayar
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!payables.data?.length">
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">Belum ada data utang supplier.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    :pagination="payables"
                    :only="['payables', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>

        <!-- Modal Tambah Utang -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-4">Catat Utang Supplier</h3>
                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Supplier</label>
                        <SelectInput v-model="createForm.supplier_id" :options="createSupplierOptions" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">No. Faktur Supplier</label>
                        <input v-model="createForm.invoice_number" type="text" required placeholder="INV-SUP-001" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tanggal Tagihan</label>
                            <DatePicker v-model="createForm.payable_date" :clearable="false" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Jatuh Tempo</label>
                            <DatePicker v-model="createForm.due_date" :clearable="false" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Total Tagihan (Rp)</label>
                        <input v-model.number="createForm.total_amount" type="number" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Catatan</label>
                        <textarea v-model="createForm.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showCreateModal = false">Batal</button>
                        <button type="submit" :disabled="createForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Bayar Utang -->
        <div v-if="showPayModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-1">Bayar Utang Supplier</h3>
                <p class="text-xs text-gray-500 mb-4">{{ selectedPayable?.invoice_number }} • Sisa: {{ formatRp(selectedPayable?.remaining_amount) }}</p>
                <form @submit.prevent="submitPay" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Tanggal Bayar</label>
                        <DatePicker v-model="payForm.payment_date" :clearable="false" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Jumlah Bayar (Rp)</label>
                        <input v-model.number="payForm.payment_amount" type="number" min="1" :max="selectedPayable?.remaining_amount" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Metode Pembayaran</label>
                        <SelectInput
                            v-model="payForm.payment_method"
                            :options="[
                                { value: 'transfer', label: 'Transfer Bank (1-1102)' },
                                { value: 'cash', label: 'Kas Tunai (1-1101)' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Catatan</label>
                        <textarea v-model="payForm.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showPayModal = false">Batal</button>
                        <button type="submit" :disabled="payForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Konfirmasi Bayar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
