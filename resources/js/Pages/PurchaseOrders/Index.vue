<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    orders: Object,
    filters: Object,
});

const statusFilter = ref(props.filters?.status || '');
const searchQuery = ref(props.filters?.search || '');
const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');
const tableLoading = ref(false);

let searchTimer = null;

const applyFilters = () => {
    router.get(
        route('purchase-orders.index'),
        {
            status: statusFilter.value || undefined,
            search: searchQuery.value.trim() || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        {
            only: ['orders', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

watch([statusFilter, dateFrom, dateTo], () => {
    applyFilters();
});

watch(searchQuery, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});

const resetFilters = () => {
    statusFilter.value = '';
    searchQuery.value = '';
    dateFrom.value = '';
    dateTo.value = '';
};

const statusBadge = (status) => ({
    draft: { label: 'DRAFT', cls: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' },
    pending: { label: 'PENDING', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' },
    approved: { label: 'DISETUJUI', cls: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300' },
    partial: { label: 'SEBAGIAN', cls: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300' },
    received: { label: 'DITERIMA', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' },
    cancelled: { label: 'DIBATALKAN', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' },
}[status] || { label: String(status || '').toUpperCase(), cls: 'bg-gray-100 text-gray-700' });

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Purchase Orders" />
    <AuthenticatedLayout title="Purchase Orders">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Header Filter & Action Bar -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[260px]">
                    <div class="relative w-full sm:w-56">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari No. PO / Supplier..."
                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 focus:border-[#435ebe] focus:ring-[#435ebe]"
                        />
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>

                    <div class="w-44">
                        <SelectInput
                            v-model="statusFilter"
                            size="sm"
                            :options="[
                                { value: '', label: 'Semua Status' },
                                { value: 'draft', label: 'Draft' },
                                { value: 'pending', label: 'Pending' },
                                { value: 'approved', label: 'Disetujui' },
                                { value: 'partial', label: 'Sebagian' },
                                { value: 'received', label: 'Diterima' },
                                { value: 'cancelled', label: 'Dibatalkan' },
                            ]"
                        />
                    </div>

                    <div class="w-64">
                        <DatePicker
                            range
                            v-model:from="dateFrom"
                            v-model:to="dateTo"
                            placeholder="Filter Tanggal PO..."
                        />
                    </div>

                    <button
                        v-if="statusFilter || searchQuery || dateFrom || dateTo"
                        type="button"
                        class="px-2.5 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('purchase-orders.suppliers')"
                        class="px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 font-medium text-xs"
                    >
                        Daftar Supplier
                    </Link>
                    <Link
                        :href="route('purchase-orders.reorder-alerts')"
                        class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold text-xs inline-flex items-center gap-1.5"
                    >
                        <span>⚠ Reorder Alerts</span>
                    </Link>
                    <Link
                        :href="route('purchase-orders.create')"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-xs inline-flex items-center gap-1.5 shadow-sm"
                    >
                        <span>+ Buat PO Baru</span>
                    </Link>
                </div>
            </div>

            <!-- Scrollable Table Container -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">No. PO</th>
                                <th class="px-4 py-3 text-left">Supplier</th>
                                <th class="px-4 py-3 text-left">Tanggal PO</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-left w-44">Progress</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-if="!orders.data?.length">
                                <td colspan="7" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada data Purchase Order.
                                </td>
                            </tr>
                            <tr
                                v-for="po in orders.data"
                                :key="po.id"
                                class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition-colors"
                            >
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <Link
                                        :href="route('purchase-orders.show', po.id)"
                                        class="font-semibold text-[#435ebe] dark:text-indigo-400 hover:underline font-mono"
                                    >
                                        {{ po.po_number }}
                                    </Link>
                                    <div class="text-[11px] text-gray-400">{{ po.total_items || po.items?.length || 0 }} jenis barang</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-gray-100">{{ po.supplier?.name || '-' }}</div>
                                    <div v-if="po.supplier?.phone" class="text-xs text-gray-500">{{ po.supplier.phone }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    <div class="text-gray-900 dark:text-gray-100 font-medium">{{ formatDate(po.po_date) }}</div>
                                    <div v-if="po.expected_delivery_date" class="text-gray-400">
                                        Est. tiba: {{ formatDate(po.expected_delivery_date) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatRp(po.total_amount) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold tracking-wide"
                                        :class="statusBadge(po.status).cls"
                                    >
                                        {{ statusBadge(po.status).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-gray-200 dark:bg-gray-700 rounded-full h-2 overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all"
                                                :class="po.completion_percentage >= 100 ? 'bg-emerald-500' : 'bg-[#435ebe]'"
                                                :style="{ width: `${po.completion_percentage || 0}%` }"
                                            />
                                        </div>
                                        <span class="text-xs font-semibold w-9 text-right text-gray-600 dark:text-gray-300">
                                            {{ po.completion_percentage || 0 }}%
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">
                                        {{ po.total_qty_received || 0 }} / {{ po.total_qty_ordered || 0 }} item
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Link
                                            :href="route('purchase-orders.show', po.id)"
                                            class="px-2.5 py-1 rounded-md bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-medium"
                                            title="Lihat Detail"
                                        >
                                            Lihat
                                        </Link>
                                        <Link
                                            v-if="['draft', 'pending'].includes(po.status)"
                                            :href="route('purchase-orders.edit', po.id)"
                                            class="px-2.5 py-1 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 text-xs font-medium"
                                            title="Edit PO"
                                        >
                                            Edit
                                        </Link>
                                        <Link
                                            v-if="['approved', 'partial'].includes(po.status)"
                                            :href="route('purchase-orders.receive-form', po.id)"
                                            class="px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium"
                                            title="Terima Barang"
                                        >
                                            Terima
                                        </Link>
                                        <a
                                            :href="route('purchase-orders.print', po.id)"
                                            target="_blank"
                                            class="px-2.5 py-1 rounded-md border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs"
                                            title="Print PO"
                                        >
                                            Print
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Reusable Partial Pagination -->
                <Pagination
                    :pagination="orders"
                    :only="['orders', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
