<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    transactions: Object,
    filters: Object,
});

const type = ref(props.filters.type || 'all');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const search = ref(props.filters.search || '');
const paymentStatus = ref(props.filters.payment_status || '');

const applyFilters = () => {
    router.get(
        route('transactions.index'),
        {
            type: type.value !== 'all' ? type.value : undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            search: search.value || undefined,
            payment_status: paymentStatus.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    type.value = 'all';
    dateFrom.value = '';
    dateTo.value = '';
    search.value = '';
    paymentStatus.value = '';
    router.get(route('transactions.index'));
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const formatDateTime = (val) => {
    if (!val) return '-';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return val;
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(d);
};
</script>

<template>
    <Head title="Riwayat Transaksi" />
    <AuthenticatedLayout title="Riwayat Transaksi">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Header & Filters (identik CI3 + theme spotv3) -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Riwayat Transaksi</h2>
                    <Link
                        :href="route('pos')"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm transition-colors"
                    >
                        + Transaksi Baru
                    </Link>
                </div>

                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Tipe</label>
                        <SelectInput
                            v-model="type"
                            :options="[
                                { value: 'all', label: 'Semua' },
                                { value: 'pos', label: 'POS' },
                                { value: 'service_order', label: 'Service Order' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Dari Tanggal</label>
                        <input v-model="dateFrom" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Sampai Tanggal</label>
                        <input v-model="dateTo" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Status Bayar</label>
                        <SelectInput
                            v-model="paymentStatus"
                            :options="[
                                { value: '', label: 'Semua' },
                                { value: 'lunas', label: 'Lunas' },
                                { value: 'kredit', label: 'Kredit' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Cari</label>
                        <input v-model="search" type="text" placeholder="Invoice / pelanggan..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                            Filter
                        </button>
                        <button type="button" @click="resetFilters" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Sumber</th>
                            <th class="px-4 py-3 text-left">Invoice / WO</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Pelanggan</th>
                            <th class="px-4 py-3 text-center">Tipe</th>
                            <th class="px-4 py-3 text-right">Barang / Parts</th>
                            <th class="px-4 py-3 text-right">Jasa</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-center">Metode</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="trx in transactions.data" :key="`${trx.source}-${trx.id}`" class="hover:bg-gray-50 dark:hover:bg-gray-800/40 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="trx.source === 'pos' ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'"
                                >
                                    {{ trx.source === 'pos' ? 'POS' : 'Service' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                                {{ trx.invoice_number }}
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ formatDateTime(trx.transaction_date) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ trx.customer_name || 'Umum' }}</div>
                                <div v-if="trx.vehicle_info" class="text-xs text-gray-500 dark:text-gray-400">{{ trx.vehicle_info }}</div>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-medium capitalize"
                                    :class="trx.customer_type === 'bengkel' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300'"
                                >
                                    {{ trx.customer_type || 'biasa' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-gray-700 dark:text-gray-300">
                                {{ formatRp(trx.parts_total) }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-gray-700 dark:text-gray-300">
                                {{ formatRp(trx.subtotal_services) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                {{ formatRp(trx.total) }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    v-if="trx.payment_status === 'kredit'"
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                                >
                                    Kredit
                                </span>
                                <span
                                    v-else-if="trx.payment_method === 'cash'"
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                                >
                                    Tunai
                                </span>
                                <span
                                    v-else
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300"
                                >
                                    Transfer
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <Link
                                    :href="trx.source === 'pos' ? route('transactions.show', trx.id) : route('service-orders.show', trx.id)"
                                    class="text-[#435ebe] dark:text-blue-400 hover:underline font-medium text-xs"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="transactions.data.length === 0">
                            <td colspan="10" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                Belum ada transaksi
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="transactions.links?.length > 3" class="shrink-0 flex justify-end gap-1 pt-1">
                <Link
                    v-for="(link, idx) in transactions.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs border border-gray-200 dark:border-gray-700"
                    :class="[
                        link.active ? 'bg-[#435ebe] border-[#435ebe] text-white font-semibold' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300',
                        !link.url && 'opacity-40 pointer-events-none',
                    ]"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
