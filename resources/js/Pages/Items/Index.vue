<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import DataTable from '@/Components/DataTable.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    items: Object,
    categories: Array,
    brands: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');
const movement = ref(props.filters.movement || '');
const sortBy = ref(props.filters.sort_by || 'name');
const sortDir = ref(props.filters.sort_dir || 'asc');
const perPage = ref(Number(props.filters.per_page || 25));
const tableLoading = ref(false);

// Quick Add Inline Mode (100% identik CI3)
const quickAddMode = ref(false);
const quickRows = ref([]);
const savingAll = ref(false);
let rowSeq = 0;

// HPP Breakdown popover
const activePopoverId = ref(null);

// Delete Confirmation Modal
const deleteTarget = ref(null);

const tableColumns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama Barang', sortable: true },
    { key: 'category', label: 'Kategori', sortable: true },
    { key: 'hpp', label: 'HPP', align: 'right', sortable: true },
    { key: 'harga_ecer', label: 'Harga Ecer', align: 'right', sortable: true },
    { key: 'margin_ecer', label: 'Margin Ecer', align: 'right', sortable: true },
    { key: 'harga_bengkel', label: 'Harga Bengkel', align: 'right', sortable: true },
    { key: 'margin_bengkel', label: 'Margin Bengkel', align: 'right', sortable: true },
    { key: 'stock', label: 'Stok', align: 'center', sortable: true },
    { key: 'movement', label: 'Pergerakan', align: 'center', sortable: true },
    { key: 'actions', label: 'Aksi', align: 'center', sortable: false },
];

const categoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori' },
    ...(props.categories || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const rowCategoryOptions = computed(() => [
    { value: '', label: 'Pilih Kategori' },
    ...(props.categories || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const movementOptions = [
    { value: '', label: 'Semua' },
    { value: 'fast', label: 'Fast Moving' },
    { value: 'medium', label: 'Medium Moving' },
    { value: 'slow', label: 'Slow Moving' },
];

const applyFilters = () => {
    router.get(
        route('items.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            movement: movement.value || undefined,
            sort_by: sortBy.value !== 'name' || sortDir.value !== 'asc' ? sortBy.value : undefined,
            sort_dir: sortBy.value !== 'name' || sortDir.value !== 'asc' ? sortDir.value : undefined,
            per_page: perPage.value !== 25 ? perPage.value : undefined,
        },
        {
            only: ['items', 'filters'],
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
    categoryId.value = '';
    movement.value = '';
    sortBy.value = 'name';
    sortDir.value = 'asc';
    perPage.value = 25;
    router.get(
        route('items.index'),
        {},
        {
            only: ['items', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

watch(
    () => props.filters,
    (f) => {
        if (!f) return;
        sortBy.value = f.sort_by || 'name';
        sortDir.value = f.sort_dir || 'asc';
        perPage.value = Number(f.per_page || 25);
    },
    { deep: true }
);

let searchTimer = null;
watch(search, (val, oldVal) => {
    if (val === oldVal) return;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
});

watch([categoryId, movement], ([c, m], [oldC, oldM]) => {
    if (c === oldC && m === oldM) return;
    applyFilters();
});

const handleSort = ({ key, dir }) => {
    sortBy.value = key;
    sortDir.value = dir;
    applyFilters();
};

const handlePerPageChange = (num) => {
    perPage.value = num;
    applyFilters();
};

const toggleQuickAdd = () => {
    quickAddMode.value = !quickAddMode.value;
    if (quickAddMode.value && quickRows.value.length === 0) {
        addQuickRow();
    } else if (!quickAddMode.value) {
        quickRows.value = [];
    }
};

const addQuickRow = (copyFrom = null) => {
    rowSeq++;
    const row = {
        uid: rowSeq,
        code: '',
        name: copyFrom ? copyFrom.name : '',
        category_id: copyFrom ? String(copyFrom.category_id) : '',
        hpp: copyFrom ? Number(copyFrom.hpp || 0) : 0,
        harga_ecer: copyFrom ? Number(copyFrom.harga_ecer || 0) : 0,
        harga_bengkel: copyFrom ? Number(copyFrom.harga_bengkel || 0) : 0,
        ecerTouched: Boolean(copyFrom && Number(copyFrom.harga_ecer || 0) > 0),
        bengkelTouched: Boolean(copyFrom && Number(copyFrom.harga_bengkel || 0) > 0),
        stock: copyFrom ? Number(copyFrom.stock || 0) : 0,
        saving: false,
        saved: false,
        error: '',
    };
    quickRows.value.unshift(row);
    if (row.category_id) {
        generateCodeForRow(row);
    }
};

const onQuickHppChange = (row) => {
    const hpp = Number(row.hpp || 0);
    if (!row.ecerTouched) {
        row.harga_ecer = hpp > 0 ? Math.round(hpp * 1.2) : 0;
    }
    if (!row.bengkelTouched) {
        row.harga_bengkel = hpp > 0 ? Math.round(hpp * 1.15) : 0;
    }
};

const generateCodeForRow = async (row) => {
    if (!row.category_id) return;
    const cat = (props.categories || []).find((c) => String(c.id) === String(row.category_id));
    if (!cat) return;
    const prefix = cat.name.substring(0, 3).toUpperCase();
    try {
        const res = await axios.get(route('items.next-code'), { params: { prefix } });
        if (res.data?.success && res.data.code) {
            row.code = res.data.code;
        }
    } catch {
        row.code = `${prefix}-${String(row.uid).padStart(4, '0')}`;
    }
};

const rowMarginPct = (price, hpp) => {
    const h = Number(hpp || 0);
    const p = Number(price || 0);
    if (h <= 0 || p <= 0) return 0;
    return ((p - h) / h) * 100;
};

const saveQuickRow = async (row) => {
    row.error = '';
    if (!row.code || !row.name || !row.category_id) {
        row.error = 'Kode, Nama, dan Kategori wajib diisi!';
        return false;
    }
    row.saving = true;
    try {
        const res = await axios.post(route('items.quick-add'), {
            code: row.code,
            name: row.name,
            category_id: row.category_id,
            hpp: row.hpp,
            harga_beli: row.hpp,
            harga_ecer: row.harga_ecer,
            harga_bengkel: row.harga_bengkel,
            stock: row.stock,
            unit: 'pcs',
        });
        if (res.data?.success) {
            row.saved = true;
            return true;
        }
        row.error = res.data?.message || 'Gagal menyimpan barang';
        return false;
    } catch (e) {
        row.error = e.response?.data?.message || 'Gagal menyimpan barang';
        return false;
    } finally {
        row.saving = false;
    }
};

const saveSingleQuickRow = async (row) => {
    const ok = await saveQuickRow(row);
    if (ok) {
        setTimeout(() => {
            quickRows.value = quickRows.value.filter((r) => r.uid !== row.uid);
            router.reload({ only: ['items'] });
        }, 700);
    }
};

const saveAllQuickRows = async () => {
    const pending = quickRows.value.filter((r) => !r.saved);
    if (pending.length === 0) return;
    if (!confirm(`Simpan ${pending.length} barang sekaligus?`)) return;

    savingAll.value = true;
    let savedAny = false;
    for (const row of pending) {
        const ok = await saveQuickRow(row);
        if (ok) savedAny = true;
    }
    savingAll.value = false;

    if (savedAny) {
        quickRows.value = quickRows.value.filter((r) => !r.saved);
        if (quickRows.value.length === 0) quickAddMode.value = false;
        router.reload({ only: ['items'] });
    }
};

const removeQuickRow = (uid) => {
    quickRows.value = quickRows.value.filter((r) => r.uid !== uid);
};

const duplicateItem = (item) => {
    if (confirm(`Duplikasi barang "${item.name}"?`)) {
        router.get(route('items.create'), { duplicate: item.id });
    }
};

const confirmDelete = (item) => {
    deleteTarget.value = item;
};

const executeDelete = () => {
    if (!deleteTarget.value) return;
    const id = deleteTarget.value.id;
    deleteTarget.value = null;
    router.delete(route('items.destroy', id), { preserveScroll: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const marginColor = (pct) => {
    const n = Number(pct || 0);
    if (n < 0) return 'text-rose-600 dark:text-rose-400 font-semibold';
    if (n < 10) return 'text-amber-500 dark:text-amber-400 font-semibold';
    return 'text-emerald-600 dark:text-emerald-400 font-semibold';
};
</script>

<template>
    <Head title="Manajemen Barang" />
    <AuthenticatedLayout title="Manajemen Barang">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <!-- Header (identik CI3) -->
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Manajemen Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Kelola barang dan HPP</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="px-3.5 py-2 rounded-lg font-semibold text-sm text-white transition-colors"
                        :class="quickAddMode ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                        @click="toggleQuickAdd"
                    >
                        {{ quickAddMode ? '✕ Batal Quick Add' : '+ Quick Add' }}
                    </button>
                    <Link
                        :href="route('items.create')"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm transition-colors"
                    >
                        + Tambah Barang
                    </Link>
                </div>
            </div>

            <!-- Filters Card (identik CI3) -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Kategori</label>
                        <SelectInput v-model="categoryId" :options="categoryOptions" />
                    </div>
                    <div class="lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Pergerakan Stok</label>
                        <SelectInput v-model="movement" :options="movementOptions" />
                    </div>
                    <div class="lg:col-span-4">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cari Kode / Nama Barang</label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Ketik kode atau nama barang..."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                        />
                    </div>
                    <div class="lg:col-span-2 flex gap-2">
                        <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium">
                            Filter
                        </button>
                        <button type="button" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-sm" @click="resetFilters">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Reusable Lightweight DataTable + Pagination -->
            <DataTable
                title="Daftar Barang"
                :badge="`${items.total} item`"
                :columns="tableColumns"
                :pagination="items"
                :only="['items', 'filters']"
                :sort-by="sortBy"
                :sort-dir="sortDir"
                :per-page="perPage"
                :show-per-page="true"
                :loading="tableLoading"
                :has-prepended-rows="quickRows.length > 0"
                empty-text="Belum ada data barang"
                @sort="handleSort"
                @per-page-change="handlePerPageChange"
            >
                <template #header-right>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                        @click="() => { quickAddMode = true; addQuickRow(); }"
                    >
                        + Tambah Baris
                    </button>
                    <button
                        v-if="quickRows.length > 0"
                        type="button"
                        :disabled="savingAll"
                        class="px-3 py-1.5 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-xs font-semibold disabled:opacity-50"
                        @click="saveAllQuickRows"
                    >
                        {{ savingAll ? 'Menyimpan...' : `Simpan Semua (${quickRows.length})` }}
                    </button>
                </template>

                <!-- Inline Quick Add Rows -->
                <template #prepend-rows>
                    <tr
                        v-for="row in quickRows"
                        :key="'qa-' + row.uid"
                        :class="row.saved ? 'bg-emerald-50 dark:bg-emerald-950/30' : row.error ? 'bg-rose-50 dark:bg-rose-950/30' : 'bg-amber-50/90 dark:bg-amber-950/20'"
                    >
                        <td class="px-2 py-2 min-w-[130px]">
                            <div class="flex gap-1">
                                <input v-model="row.code" type="text" placeholder="Auto" class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-2 py-1" />
                                <button type="button" class="px-2 py-1 rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-100" title="Generate Kode" @click="generateCodeForRow(row)">
                                    ⚡
                                </button>
                            </div>
                            <div v-if="row.error" class="text-[10px] text-rose-600 mt-0.5">{{ row.error }}</div>
                        </td>
                        <td class="px-2 py-2 min-w-[150px]">
                            <input v-model="row.name" type="text" placeholder="Nama Barang" class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-2 py-1" />
                        </td>
                        <td class="px-2 py-2 min-w-[140px]">
                            <SelectInput v-model="row.category_id" :options="rowCategoryOptions" size="xs" @change="generateCodeForRow(row)" />
                        </td>
                        <td class="px-2 py-2 min-w-[115px]">
                            <CurrencyInput v-model="row.hpp" size="xs" @update:modelValue="onQuickHppChange(row)" />
                        </td>
                        <td class="px-2 py-2 min-w-[115px]">
                            <CurrencyInput v-model="row.harga_ecer" size="xs" @update:modelValue="row.ecerTouched = Number(row.harga_ecer || 0) > 0" />
                        </td>
                        <td class="px-2 py-2 text-right whitespace-nowrap" :class="marginColor(rowMarginPct(row.harga_ecer, row.hpp))">
                            {{ rowMarginPct(row.harga_ecer, row.hpp).toFixed(1) }}%
                        </td>
                        <td class="px-2 py-2 min-w-[115px]">
                            <CurrencyInput v-model="row.harga_bengkel" size="xs" @update:modelValue="row.bengkelTouched = Number(row.harga_bengkel || 0) > 0" />
                        </td>
                        <td class="px-2 py-2 text-right whitespace-nowrap" :class="marginColor(rowMarginPct(row.harga_bengkel, row.hpp))">
                            {{ rowMarginPct(row.harga_bengkel, row.hpp).toFixed(1) }}%
                        </td>
                        <td class="px-2 py-2 w-20">
                            <input v-model.number="row.stock" type="number" min="0" class="w-full rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs px-2 py-1 text-center" />
                        </td>
                        <td class="px-2 py-2 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-200 text-gray-700">New</span>
                        </td>
                        <td class="px-2 py-2 text-center whitespace-nowrap space-x-1">
                            <button type="button" class="px-2 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white" title="Copy Baris" @click="addQuickRow(row)">⧉</button>
                            <button type="button" :disabled="row.saving || row.saved" class="px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white disabled:opacity-50" title="Simpan Baris" @click="saveSingleQuickRow(row)">
                                {{ row.saving ? '...' : '✓' }}
                            </button>
                            <button type="button" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white" title="Hapus Baris" @click="removeQuickRow(row.uid)">✕</button>
                        </td>
                    </tr>
                </template>

                <!-- Cell Slots -->
                <template #cell-code="{ row }">
                    <span class="font-mono text-rose-600 dark:text-rose-400 font-semibold">{{ row.code }}</span>
                </template>

                <template #cell-name="{ row }">
                    <span class="font-semibold text-gray-900 dark:text-white">{{ row.name }}</span>
                    <span v-if="row.is_low_stock" class="ml-1.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold" title="Stok rendah">!</span>
                </template>

                <template #cell-category="{ row }">
                    <span class="text-gray-600 dark:text-gray-300">{{ row.category?.name || '-' }}</span>
                </template>

                <template #cell-hpp="{ row }">
                    <div class="relative inline-block">
                        <span>{{ formatRp(row.hpp) }}</span>
                        <button
                            type="button"
                            class="ml-1 text-[#435ebe] dark:text-indigo-400 hover:underline font-bold"
                            title="Breakdown HPP"
                            @click.stop="activePopoverId = activePopoverId === row.id ? null : row.id"
                        >
                            ⓘ
                        </button>
                        <div
                            v-if="activePopoverId === row.id"
                            class="absolute right-0 top-6 z-30 w-52 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg p-2.5 text-left text-[11px] space-y-1"
                        >
                            <div class="font-bold border-b border-gray-200 dark:border-gray-800 pb-1">Breakdown HPP</div>
                            <div class="flex justify-between"><span>Harga Beli:</span><span>{{ formatRp(row.harga_beli) }}</span></div>
                            <div class="flex justify-between"><span>Ongkir:</span><span>{{ formatRp(row.ongkir) }}</span></div>
                            <div class="flex justify-between"><span>Risiko ({{ row.risiko }}%):</span><span>{{ formatRp(row.risiko_amount) }}</span></div>
                        </div>
                    </div>
                </template>

                <template #cell-harga_ecer="{ row }">
                    <span class="whitespace-nowrap">
                        {{ formatRp(row.harga_ecer) }}
                        <span v-if="row.harga_ecer < row.hpp" class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]" title="Harga di bawah HPP">!</span>
                    </span>
                </template>

                <template #cell-margin_ecer="{ row }">
                    <span :class="marginColor(row.margin_ecer_pct)">
                        {{ Number(row.margin_ecer_pct || 0).toFixed(2) }}%
                    </span>
                </template>

                <template #cell-harga_bengkel="{ row }">
                    <span class="whitespace-nowrap">
                        {{ formatRp(row.harga_bengkel) }}
                        <span v-if="row.harga_bengkel < row.hpp" class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]" title="Harga di bawah HPP">!</span>
                    </span>
                </template>

                <template #cell-margin_bengkel="{ row }">
                    <span :class="marginColor(row.margin_bengkel_pct)">
                        {{ Number(row.margin_bengkel_pct || 0).toFixed(2) }}%
                    </span>
                </template>

                <template #cell-stock="{ row }">
                    <span class="whitespace-nowrap" :class="row.is_low_stock ? 'text-rose-600 font-bold' : ''">
                        {{ row.stock }} {{ row.unit }}
                    </span>
                </template>

                <template #cell-movement="{ row }">
                    <span
                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase"
                        :class="{
                            'bg-emerald-100 text-emerald-700': row.movement_status === 'fast',
                            'bg-amber-100 text-amber-800': row.movement_status === 'medium',
                            'bg-rose-100 text-rose-700': row.movement_status === 'slow',
                        }"
                    >
                        {{ row.movement_status }}
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="whitespace-nowrap space-x-1">
                        <button
                            type="button"
                            class="px-2 py-1 rounded border border-sky-400 text-sky-600 dark:text-sky-400 hover:bg-sky-600 hover:text-white transition-colors"
                            title="Duplikasi"
                            @click="duplicateItem(row)"
                        >
                            Duplikasi
                        </button>
                        <Link
                            :href="route('items.edit', row.id)"
                            class="inline-block px-2 py-1 rounded border border-[#435ebe] text-[#435ebe] dark:text-indigo-400 hover:bg-[#435ebe] hover:text-white transition-colors"
                            title="Edit"
                        >
                            Edit
                        </Link>
                        <button
                            type="button"
                            class="px-2 py-1 rounded border border-rose-500 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white transition-colors"
                            title="Hapus"
                            @click="confirmDelete(row)"
                        >
                            Hapus
                        </button>
                    </div>
                </template>
            </DataTable>
        </div>

        <!-- Delete Confirmation Modal (identik CI3 #deleteModal) -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6 space-y-4">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Konfirmasi Hapus</h3>
                <div class="space-y-1 text-sm text-gray-700 dark:text-gray-300">
                    <p>Apakah Anda yakin ingin menghapus barang <strong>{{ deleteTarget.name }}</strong>?</p>
                    <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                    <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="deleteTarget = null">
                        Batal
                    </button>
                    <button type="button" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm" @click="executeDelete">
                        Hapus
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
