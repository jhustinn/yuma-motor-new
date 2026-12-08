<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    alerts: Array,
    summary: Object,
});

const levelFilter = ref('');
const searchQuery = ref('');
const selectedIds = ref([]);

const filteredAlerts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.alerts || []).filter((item) => {
        if (levelFilter.value && item.alert_level !== levelFilter.value) return false;
        if (q && !item.name.toLowerCase().includes(q) && !item.code.toLowerCase().includes(q) && !(item.supplier_name || '').toLowerCase().includes(q)) {
            return false;
        }
        return true;
    });
});

const allSelected = computed({
    get: () => filteredAlerts.value.length > 0 && filteredAlerts.value.every((a) => selectedIds.value.includes(a.id)),
    set: (checked) => {
        selectedIds.value = checked ? filteredAlerts.value.map((a) => a.id) : [];
    },
});

const createPoFromSelected = () => {
    if (!selectedIds.value.length) return;
    router.post(route('purchase-orders.create-from-alerts'), {
        item_ids: selectedIds.value,
    });
};

const levelBadge = (level) => ({
    critical: { label: 'KRITIS (HABIS)', cls: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' },
    urgent: { label: 'URGENT', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' },
    warning: { label: 'PERINGATAN', cls: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300' },
}[level] || { label: level, cls: 'bg-gray-100 text-gray-700' });

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Reorder Alerts" />
    <AuthenticatedLayout title="Reorder Alerts — Barang Perlu Restock">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Summary Cards -->
            <div class="shrink-0 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                    <div class="text-xs text-gray-500">Total Perlu Order</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ summary?.total || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-rose-200 dark:border-rose-900/50 p-4 shadow-sm">
                    <div class="text-xs text-rose-600 dark:text-rose-400 font-medium">Kritis (Stok 0)</div>
                    <div class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">{{ summary?.critical || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-amber-200 dark:border-amber-900/50 p-4 shadow-sm">
                    <div class="text-xs text-amber-600 dark:text-amber-400 font-medium">Urgent (&le; 50% Min)</div>
                    <div class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ summary?.urgent || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-yellow-200 dark:border-yellow-900/50 p-4 shadow-sm">
                    <div class="text-xs text-yellow-700 dark:text-yellow-400 font-medium">Peringatan</div>
                    <div class="text-2xl font-bold text-yellow-700 dark:text-yellow-400 mt-1">{{ summary?.warning || 0 }}</div>
                </div>
            </div>

            <!-- Action & Filter Bar -->
            <div class="shrink-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari kode / nama / supplier..."
                        class="w-56 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs py-1.5"
                    />
                    <div class="w-44">
                        <SelectInput
                            v-model="levelFilter"
                            size="sm"
                            :options="[
                                { value: '', label: 'Semua Level' },
                                { value: 'critical', label: 'Kritis (Stok 0)' },
                                { value: 'urgent', label: 'Urgent' },
                                { value: 'warning', label: 'Peringatan' },
                            ]"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('purchase-orders.index')"
                        class="px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium text-gray-700 dark:text-gray-200"
                    >
                        ← Daftar PO
                    </Link>
                    <button
                        type="button"
                        :disabled="!selectedIds.length"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] disabled:opacity-40 text-white text-xs font-semibold shadow-sm"
                        @click="createPoFromSelected"
                    >
                        + Buat PO dari Terpilih ({{ selectedIds.length }})
                    </button>
                </div>
            </div>

            <!-- Table Only Scroll -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300 shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-center w-10">
                                <input v-model="allSelected" type="checkbox" class="rounded border-gray-300 text-[#435ebe] focus:ring-[#435ebe]" />
                            </th>
                            <th class="px-4 py-3 text-left">Level</th>
                            <th class="px-4 py-3 text-left">Barang / SKU</th>
                            <th class="px-4 py-3 text-center">Stok</th>
                            <th class="px-4 py-3 text-center">Reorder Point</th>
                            <th class="px-4 py-3 text-center">Kurang</th>
                            <th class="px-4 py-3 text-center">Saran Order</th>
                            <th class="px-4 py-3 text-left">Supplier &amp; Lead Time</th>
                            <th class="px-4 py-3 text-right">Harga Beli</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                        <tr v-if="!filteredAlerts.length">
                            <td colspan="9" class="px-4 py-10 text-center text-gray-500">Semua stok barang aman di atas batas minimum.</td>
                        </tr>
                        <tr
                            v-for="item in filteredAlerts"
                            :key="item.id"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40"
                            :class="item.alert_level === 'critical' ? 'bg-rose-50/40 dark:bg-rose-950/10' : ''"
                        >
                            <td class="px-4 py-3 text-center">
                                <input
                                    v-model="selectedIds"
                                    :value="item.id"
                                    type="checkbox"
                                    class="rounded border-gray-300 text-[#435ebe] focus:ring-[#435ebe]"
                                />
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="levelBadge(item.alert_level).cls">
                                    {{ levelBadge(item.alert_level).label }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-sm text-gray-900 dark:text-gray-100">{{ item.name }}</div>
                                <div class="text-gray-500 font-mono">{{ item.code }} • {{ item.category_name }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-rose-600 dark:text-rose-400">
                                {{ item.current_stock }} {{ item.unit }}
                            </td>
                            <td class="px-4 py-3 text-center">{{ item.reorder_point }} {{ item.unit }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-amber-600">-{{ item.shortage_qty }} {{ item.unit }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-[#435ebe] dark:bg-indigo-900/40 dark:text-indigo-300 font-bold">
                                    {{ item.reorder_quantity }} {{ item.unit }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ item.supplier_name }}</div>
                                <div v-if="item.lead_time_days > 0" class="text-gray-400">{{ item.lead_time_days }} hari kirim</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ formatRp(item.purchase_price) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
