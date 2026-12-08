<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    customers: Object,
    countByType: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const customerType = ref(props.filters.customer_type || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const tableLoading = ref(false);

const applyFilters = () => {
    router.get(
        route('customers.index'),
        {
            search: search.value || undefined,
            customer_type: customerType.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        {
            only: ['customers', 'countByType', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

const resetFilters = () => {
    search.value = '';
    customerType.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    router.get(
        route('customers.index'),
        {},
        {
            only: ['customers', 'countByType', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    name: '',
    phone: '',
    customer_type: 'biasa',
    address: '',
    vehicle_info: '',
    credit_limit: 0,
    notes: '',
    is_active: true,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (customer) => {
    editing.value = customer;
    form.name = customer.name;
    form.phone = customer.phone || '';
    form.customer_type = customer.customer_type;
    form.address = customer.address || '';
    form.vehicle_info = customer.vehicle_info || '';
    form.credit_limit = customer.credit_limit || 0;
    form.notes = customer.notes || '';
    form.is_active = Boolean(customer.is_active);
    form.clearErrors();
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('customers.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('customers.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (customer) => {
    if (confirm(`Hapus pelanggan "${customer.name}"?`)) {
        router.delete(route('customers.destroy', customer.id));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Customer" />
    <AuthenticatedLayout title="Customer">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Summary Cards (identik CI3) -->
            <div class="shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Total Customer</div>
                    <div class="mt-1 text-2xl font-bold text-[#435ebe] dark:text-blue-400">{{ countByType?.total || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Customer Biasa</div>
                    <div class="mt-1 text-2xl font-bold text-sky-600">{{ countByType?.biasa || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Customer Bengkel</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-600">{{ countByType?.bengkel || 0 }}</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-3">
                <div class="flex justify-between items-center">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Daftar Customer</h2>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm" @click="openCreate">
                        + Tambah Customer
                    </button>
                </div>
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tipe Customer</label>
                        <SelectInput
                            v-model="customerType"
                            :options="[
                                { value: '', label: 'Semua Tipe' },
                                { value: 'biasa', label: 'Biasa (Retail)' },
                                { value: 'bengkel', label: 'Bengkel (Wholesale)' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Cari Customer</label>
                        <input v-model="search" type="text" placeholder="Nama, telepon, kendaraan..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">Filter</button>
                        <button type="button" @click="resetFilters" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm">Reset</button>
                    </div>
                </form>
            </div>

            <!-- Table Card (Table-Only Scroll + Partial Pagination) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Nama / Telepon</th>
                            <th class="px-4 py-3 text-center">Tipe</th>
                            <th class="px-4 py-3 text-left">Kendaraan</th>
                            <th class="px-4 py-3 text-right">Limit Kredit</th>
                            <th class="px-4 py-3 text-right">Total Piutang</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="cust in customers.data" :key="cust.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ cust.name }}</div>
                                <div class="text-xs text-gray-500">{{ cust.phone || '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize"
                                    :class="cust.customer_type === 'bengkel' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700'"
                                >
                                    {{ cust.customer_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ cust.vehicle_info || '-' }}</td>
                            <td class="px-4 py-3 text-right">{{ formatRp(cust.credit_limit) }}</td>
                            <td class="px-4 py-3 text-right font-semibold" :class="cust.total_piutang > 0 ? 'text-rose-600' : 'text-gray-700 dark:text-gray-300'">
                                {{ formatRp(cust.total_piutang) }}
                            </td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <button type="button" class="text-[#435ebe] dark:text-blue-400 hover:underline font-medium text-xs" @click="openEdit(cust)">Edit</button>
                                <button type="button" class="text-rose-600 hover:underline font-medium text-xs" @click="remove(cust)">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="customers.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500">Tidak ada data customer.</td>
                        </tr>
                    </tbody>
                </table>
                </div>

                <Pagination
                    :pagination="customers"
                    :only="['customers', 'countByType', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-lg w-full p-6 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">{{ editing ? 'Edit Customer' : 'Tambah Customer' }}</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-700" @click="showModal = false">✕</button>
                </div>
                <form @submit.prevent="submit" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nama</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Telepon</label>
                        <input v-model="form.phone" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tipe Customer</label>
                        <SelectInput
                            v-model="form.customer_type"
                            :options="[
                                { value: 'biasa', label: 'Biasa (Retail)' },
                                { value: 'bengkel', label: 'Bengkel (Wholesale)' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kendaraan</label>
                        <input v-model="form.vehicle_info" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Limit Kredit</label>
                        <input v-model="form.credit_limit" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Alamat</label>
                        <textarea v-model="form.address" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
