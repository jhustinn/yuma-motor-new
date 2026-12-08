<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime as formatDate } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    filters: Object,
    items: Array,
    distribution: Object,
    valueByMovement: Object,
    totalStockValue: Number,
    lowStockItems: Array,
    categories: Array,
});

const categoryId = ref(props.filters.category_id || '');
const movement = ref(props.filters.movement || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const search = ref('');

const categoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori' },
    ...(props.categories || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const movementOptions = [
    { value: '', label: 'Semua' },
    { value: 'fast', label: 'Fast Moving' },
    { value: 'medium', label: 'Medium Moving' },
    { value: 'slow', label: 'Slow Moving' },
];

const applyFilter = () => {
    router.get(
        route('reports.stock'),
        { category_id: categoryId.value, movement: movement.value, date_from: dateFrom.value, date_to: dateTo.value },
        { preserveState: true }
    );
};

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.items || [];
    return (props.items || []).filter(
        (i) =>
            (i.code || '').toLowerCase().includes(q) ||
            (i.name || '').toLowerCase().includes(q) ||
            (i.category_name || '').toLowerCase().includes(q)
    );
});

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Laporan Stok" />
    <AuthenticatedLayout title="Laporan Stok">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan Stok</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Distribusi stok berdasarkan kategori pergerakan</p>
                </div>
                <Link :href="route('reports.index')" class="px-4 py-2 rounded-lg bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 shrink-0">
                <div class="bg-emerald-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Fast Moving</div>
                    <div class="text-2xl font-bold mt-1">{{ distribution.fast }} item</div>
                    <div class="text-xs opacity-80 mt-0.5">&lt; 30 hari</div>
                </div>
                <div class="bg-amber-400 text-gray-900 p-4 rounded-xl shadow-sm">
                    <div class="text-xs font-medium">Medium Moving</div>
                    <div class="text-2xl font-bold mt-1">{{ distribution.medium }} item</div>
                    <div class="text-xs opacity-80 mt-0.5">30-90 hari</div>
                </div>
                <div class="bg-rose-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Slow Moving</div>
                    <div class="text-2xl font-bold mt-1">{{ distribution.slow }} item</div>
                    <div class="text-xs opacity-80 mt-0.5">&gt; 90 hari</div>
                </div>
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Total Nilai Stok</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(totalStockValue) }}</div>
                    <div class="text-xs opacity-80 mt-0.5">Berdasarkan HPP</div>
                </div>
            </div>

            <!-- Value by Movement Category -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 shrink-0">
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Nilai Fast Moving</div>
                    <div class="text-lg font-bold text-emerald-600 mt-0.5">{{ formatRp(valueByMovement.fast) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Nilai Medium Moving</div>
                    <div class="text-lg font-bold text-amber-500 mt-0.5">{{ formatRp(valueByMovement.medium) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
                    <div class="text-xs text-gray-500">Nilai Slow Moving</div>
                    <div class="text-lg font-bold text-rose-600 mt-0.5">{{ formatRp(valueByMovement.slow) }}</div>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div v-if="lowStockItems && lowStockItems.length > 0" class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-900 dark:text-amber-200 rounded-xl p-3.5 text-xs shrink-0">
                <div class="font-bold">Peringatan Stok Rendah ({{ lowStockItems.length }} item di bawah minimum):</div>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                    <span v-for="item in lowStockItems.slice(0, 5)" :key="item.id">
                        • {{ item.name }} (Stok: {{ item.stock }}, Min: {{ item.min_stock }})
                    </span>
                    <span v-if="lowStockItems.length > 5">... dan {{ lowStockItems.length - 5 }} item lainnya</span>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-60">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <div class="w-48">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Kategori</label>
                        <SelectInput v-model="categoryId" :options="categoryOptions" />
                    </div>
                    <div class="w-40">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Pergerakan</label>
                        <SelectInput v-model="movement" :options="movementOptions" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                    <div class="ml-auto w-52">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cari Barang</label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Kode / nama barang..."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm"
                        />
                    </div>
                </div>
            </div>

            <!-- Stock Table (Table-only scroll) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 font-bold text-sm shrink-0">
                    Daftar Stok ({{ filteredRows.length }} item)
                </div>
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Kode</th>
                                <th class="px-4 py-3 text-left">Nama Barang</th>
                                <th class="px-4 py-3 text-left">Kategori</th>
                                <th class="px-4 py-3 text-center">Stok</th>
                                <th class="px-4 py-3 text-right">HPP</th>
                                <th class="px-4 py-3 text-right">Nilai</th>
                                <th class="px-4 py-3 text-center">Pergerakan</th>
                                <th class="px-4 py-3 text-left">Terakhir Terjual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="item in filteredRows" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5 font-mono text-xs text-rose-600 dark:text-rose-400">{{ item.code }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ item.name }}</td>
                                <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ item.category_name || '-' }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span v-if="item.stock <= item.min_stock" class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">{{ item.stock }}</span>
                                    <span v-else>{{ item.stock }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(item.hpp) }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ formatRp(item.stock * item.hpp) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': item.movement_category === 'fast',
                                            'bg-amber-100 text-amber-800': item.movement_category === 'medium',
                                            'bg-rose-100 text-rose-700': item.movement_category === 'slow',
                                        }"
                                    >
                                        {{ item.movement_category === 'fast' ? 'Fast' : item.movement_category === 'medium' ? 'Medium' : 'Slow' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500">{{ formatDate(item.last_sale_date) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
