<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    items: Object,
    categories: Array,
    brands: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');
const brandId = ref(props.filters.brand_id || '');
const movement = ref(props.filters.movement || '');
const lowStock = ref(Boolean(props.filters.low_stock));

const applyFilters = () => {
    router.get(
        route('items.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            brand_id: brandId.value || undefined,
            movement: movement.value || undefined,
            low_stock: lowStock.value ? 1 : undefined,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    search.value = '';
    categoryId.value = '';
    brandId.value = '';
    movement.value = '';
    lowStock.value = false;
    router.get(route('items.index'));
};

const showModal = ref(false);
const editingItem = ref(null);

const form = useForm({
    code: '',
    name: '',
    category_id: '',
    brand_id: '',
    unit: 'pcs',
    harga_beli: 0,
    ongkir: 0,
    risiko: 0,
    harga_ecer: 0,
    harga_bengkel: 0,
    stock: 0,
    min_stock: 5,
    warranty_months: 0,
});

const computedHpp = computed(() => {
    const beli = Number(form.harga_beli || 0);
    const ongkir = Number(form.ongkir || 0);
    const risiko = Number(form.risiko || 0);
    return beli + ongkir + (beli * risiko) / 100;
});

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (item) => {
    editingItem.value = item;
    form.code = item.code;
    form.name = item.name;
    form.category_id = item.category_id || '';
    form.brand_id = item.brand_id || '';
    form.unit = item.unit;
    form.harga_beli = item.harga_beli;
    form.ongkir = item.ongkir;
    form.risiko = item.risiko;
    form.harga_ecer = item.harga_ecer;
    form.harga_bengkel = item.harga_bengkel;
    form.stock = item.stock;
    form.min_stock = item.min_stock;
    form.warranty_months = item.warranty_months || 0;
    form.clearErrors();
    showModal.value = true;
};

const submit = () => {
    if (editingItem.value) {
        form.put(route('items.update', editingItem.value.id), {
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post(route('items.store'), {
            onSuccess: () => (showModal.value = false),
        });
    }
};

const deleteItem = (item) => {
    if (confirm(`Hapus barang "${item.name}"?`)) {
        router.delete(route('items.destroy', item.id));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const movementBadge = (m) => ({
    fast: { label: 'Fast', cls: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' },
    medium: { label: 'Medium', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' },
    slow: { label: 'Slow', cls: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' },
}[m] || { label: '-', cls: 'bg-gray-100 text-gray-600' });
</script>

<template>
    <Head title="Barang / Sparepart" />

    <AuthenticatedLayout title="Barang / Sparepart">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Header & Filters (identik CI3 + theme spotv3) -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Daftar Barang</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Kelola barang, HPP, dan dual pricing (Ecer &amp; Bengkel)</p>
                    </div>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm"
                        @click="openCreate"
                    >
                        + Tambah Barang
                    </button>
                </div>

                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Kategori</label>
                        <SelectInput
                            v-model="categoryId"
                            :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Brand / Merk</label>
                        <SelectInput
                            v-model="brandId"
                            :options="[{ value: '', label: 'Semua Brand' }, ...brands.map((b) => ({ value: b.id, label: b.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Pergerakan Stok</label>
                        <SelectInput
                            v-model="movement"
                            :options="[
                                { value: '', label: 'Semua' },
                                { value: 'fast', label: 'Fast Moving' },
                                { value: 'medium', label: 'Medium Moving' },
                                { value: 'slow', label: 'Slow Moving' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Cari</label>
                        <input v-model="search" type="text" placeholder="Kode / nama..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 pb-2 cursor-pointer">
                        <input v-model="lowStock" type="checkbox" class="rounded border-gray-300 text-[#435ebe] focus:ring-[#435ebe]" />
                        Stok Menipis
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">Filter</button>
                        <button type="button" @click="resetFilters" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm">Reset</button>
                    </div>
                </form>
            </div>

            <!-- Table (scrollable body only) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode</th>
                            <th class="px-4 py-3 text-left">Nama Barang</th>
                            <th class="px-4 py-3 text-left">Kategori</th>
                            <th class="px-4 py-3 text-right">HPP</th>
                            <th class="px-4 py-3 text-right">Harga Ecer</th>
                            <th class="px-4 py-3 text-right">Margin Ecer</th>
                            <th class="px-4 py-3 text-right">Harga Bengkel</th>
                            <th class="px-4 py-3 text-right">Margin Bengkel</th>
                            <th class="px-4 py-3 text-center">Stok</th>
                            <th class="px-4 py-3 text-center">Pergerakan</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="item in items.data" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ item.code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <span>{{ item.name }}</span>
                                    <span v-if="item.is_low_stock" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700" title="Stok rendah">!</span>
                                </div>
                                <div class="text-xs text-gray-400">{{ item.brand?.name || '-' }} • {{ item.unit }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ item.category?.name || '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ formatRp(item.hpp) }}</td>
                            <td class="px-4 py-3 text-right font-medium whitespace-nowrap">{{ formatRp(item.harga_ecer) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-emerald-600 font-semibold whitespace-nowrap">{{ item.margin_ecer_pct }}%</td>
                            <td class="px-4 py-3 text-right font-medium whitespace-nowrap">{{ formatRp(item.harga_bengkel) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-sky-600 font-semibold whitespace-nowrap">{{ item.margin_bengkel_pct }}%</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="item.is_low_stock ? 'bg-rose-100 text-rose-700' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                                >
                                    {{ item.stock }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="movementBadge(item.movement_status).cls">
                                    {{ movementBadge(item.movement_status).label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2 whitespace-nowrap">
                                <button type="button" class="text-[#435ebe] dark:text-blue-400 hover:underline font-medium text-xs" @click="openEdit(item)">Edit</button>
                                <button type="button" class="text-rose-600 hover:underline font-medium text-xs" @click="deleteItem(item)">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="items.data.length === 0">
                            <td colspan="11" class="px-4 py-10 text-center text-gray-500">Belum ada data barang.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="items.links?.length > 3" class="shrink-0 flex justify-end gap-1 pt-1">
                <Link
                    v-for="(link, idx) in items.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs border border-gray-200 dark:border-gray-700"
                    :class="[link.active ? 'bg-[#435ebe] border-[#435ebe] text-white font-semibold' : 'bg-white dark:bg-gray-900', !link.url && 'opacity-40 pointer-events-none']"
                />
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">{{ editingItem ? 'Edit Barang' : 'Tambah Barang' }}</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-700" @click="showModal = false">✕</button>
                </div>

                <form @submit.prevent="submit" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kode Barang</label>
                        <input v-model="form.code" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        <div v-if="form.errors.code" class="text-xs text-rose-600 mt-1">{{ form.errors.code }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Satuan</label>
                        <input v-model="form.unit" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nama Barang</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kategori</label>
                        <SelectInput
                            v-model="form.category_id"
                            :options="[{ value: '', label: '-- Pilih Kategori --' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Brand / Merk</label>
                        <SelectInput
                            v-model="form.brand_id"
                            :options="[{ value: '', label: '-- Pilih Brand --' }, ...brands.map((b) => ({ value: b.id, label: b.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Harga Beli</label>
                        <input v-model="form.harga_beli" type="number" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Ongkir</label>
                        <input v-model="form.ongkir" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Risiko (%)</label>
                        <input v-model="form.risiko" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Estimasi HPP Otomatis</label>
                        <div class="px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-sm font-bold">{{ formatRp(computedHpp) }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Harga Jual Ecer</label>
                        <input v-model="form.harga_ecer" type="number" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Harga Jual Bengkel</label>
                        <input v-model="form.harga_bengkel" type="number" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Stok</label>
                        <input v-model="form.stock" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Stok Minimum</label>
                        <input v-model="form.min_stock" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
