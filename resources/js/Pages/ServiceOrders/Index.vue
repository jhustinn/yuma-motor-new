<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    orders: Object,
    filters: Object,
});

const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const customerName = ref(props.filters.customer_name || '');
const vehiclePlate = ref(props.filters.vehicle_plate || '');
const status = ref(props.filters.status || '');

const applyFilters = () => {
    router.get(
        route('service-orders.index'),
        {
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            customer_name: customerName.value || undefined,
            vehicle_plate: vehiclePlate.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    dateFrom.value = '';
    dateTo.value = '';
    customerName.value = '';
    vehiclePlate.value = '';
    status.value = '';
    router.get(route('service-orders.index'));
};

const updateStatus = (order, newStatus) => {
    router.patch(route('service-orders.update-status', order.id), { status: newStatus });
};

const statusBadge = (s) => ({
    pending: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    in_progress: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
    completed: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    cancelled: 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
}[s] || 'bg-gray-100 text-gray-700');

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
    <Head title="Service Orders" />
    <AuthenticatedLayout title="Service Orders">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Filters (identik CI3) -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        Total: <span class="font-semibold text-gray-900 dark:text-white">{{ orders.total }}</span> service order
                    </div>
                    <Link :href="route('service-orders.create')" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm">
                        + Buat Service Order
                    </Link>
                </div>

                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Dari Tanggal</label>
                        <input v-model="dateFrom" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Sampai Tanggal</label>
                        <input v-model="dateTo" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nama Pelanggan</label>
                        <input v-model="customerName" type="text" placeholder="Cari nama..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Plat Nomor</label>
                        <input v-model="vehiclePlate" type="text" placeholder="Cari plat..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                        <SelectInput
                            v-model="status"
                            :options="[
                                { value: '', label: 'Semua Status' },
                                { value: 'pending', label: 'Pending' },
                                { value: 'in_progress', label: 'Dalam Proses' },
                                { value: 'completed', label: 'Selesai' },
                                { value: 'cancelled', label: 'Dibatalkan' },
                            ]"
                        />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">Filter</button>
                        <button type="button" @click="resetFilters" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm">Reset</button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">No. WO</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Pelanggan</th>
                            <th class="px-4 py-3 text-left">Kendaraan</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="o in orders.data" :key="o.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white whitespace-nowrap">{{ o.wo_number }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ formatDateTime(o.order_date) }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ o.customer_name }}</div>
                                <div class="text-xs text-gray-400">{{ o.customer_phone || '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ o.vehicle_plate }}</div>
                                <div class="text-xs text-gray-400">{{ o.vehicle_type || '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ formatRp(o.total) }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <div class="w-36 mx-auto">
                                    <SelectInput
                                        :model-value="o.status"
                                        size="xs"
                                        :options="[
                                            { value: 'pending', label: 'Pending' },
                                            { value: 'in_progress', label: 'Dalam Proses' },
                                            { value: 'completed', label: 'Selesai' },
                                            { value: 'cancelled', label: 'Dibatalkan' },
                                        ]"
                                        @change="(val) => updateStatus(o, val)"
                                    />
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <Link :href="route('service-orders.show', o.id)" class="text-[#435ebe] dark:text-blue-400 hover:underline font-medium text-xs">
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="orders.data.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada service order.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="orders.links?.length > 3" class="shrink-0 flex justify-end gap-1 pt-1">
                <Link
                    v-for="(link, idx) in orders.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs border border-gray-200 dark:border-gray-700"
                    :class="[link.active ? 'bg-[#435ebe] border-[#435ebe] text-white font-semibold' : 'bg-white dark:bg-gray-900', !link.url && 'opacity-40 pointer-events-none']"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
