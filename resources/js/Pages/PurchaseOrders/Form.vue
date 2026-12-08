<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Modal from '@/Components/Modal.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    po: { type: Object, default: null },
    suppliers: Array,
    items: Array,
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    prefill: { type: Object, default: null },
});

const isEdit = computed(() => Boolean(props.po?.id));
const localItems = ref([...(props.items || [])]);

const initialItems = () => {
    if (props.po?.items?.length) {
        return props.po.items.map((row) => ({
            item_id: row.item_id,
            quantity_ordered: Number(row.quantity_ordered || 1),
            unit_price: Number(row.unit_price || 0),
            notes: row.notes || '',
        }));
    }
    if (props.prefill?.items?.length) {
        return props.prefill.items.map((row) => ({
            item_id: row.item_id || '',
            quantity_ordered: Number(row.quantity_ordered || 1),
            unit_price: Number(row.unit_price || 0),
            notes: row.notes || '',
        }));
    }
    return [{ item_id: '', quantity_ordered: 1, unit_price: 0, notes: '' }];
};

const form = useForm({
    supplier_id: props.po?.supplier_id || props.prefill?.supplier_id || '',
    po_date: props.po?.po_date ? String(props.po.po_date).slice(0, 10) : new Date().toISOString().slice(0, 10),
    expected_delivery_date: props.po?.expected_delivery_date ? String(props.po.expected_delivery_date).slice(0, 10) : '',
    status: props.po?.status || 'pending',
    tax_amount: Number(props.po?.tax_amount || 0),
    discount_amount: Number(props.po?.discount_amount || 0),
    notes: props.po?.notes || props.prefill?.notes || '',
    items: initialItems(),
});

const selectedSupplier = computed(() =>
    (props.suppliers || []).find((s) => Number(s.id) === Number(form.supplier_id)) || null
);

const itemLabel = (i) => {
    const tags = [];
    if (i.is_low_stock) tags.push('STOK RENDAH');
    else if (i.is_medium_stock) tags.push('STOK SEDANG');
    if (i.movement_status === 'fast') tags.push('FAST MOVING');
    const prefix = tags.length ? `[${tags.join(' • ')}] ` : '';
    return `${prefix}${i.code} - ${i.name} (Stok: ${i.stock} ${i.unit})`;
};

const itemOptions = computed(() => [
    { value: '', label: '-- Pilih Barang --' },
    ...localItems.value.map((i) => ({
        value: i.id,
        label: itemLabel(i),
    })),
]);

const findItem = (itemId) => localItems.value.find((i) => Number(i.id) === Number(itemId)) || null;

const onSelectItem = (row) => {
    const found = findItem(row.item_id);
    if (found) {
        row.unit_price = Number(found.harga_beli || 0);
    }
};

const addRow = () => {
    form.items.push({ item_id: '', quantity_ordered: 1, unit_price: 0, notes: '' });
};

const removeRow = (idx) => {
    if (form.items.length > 1) {
        form.items.splice(idx, 1);
    }
};

const subtotal = computed(() =>
    form.items.reduce((sum, r) => sum + Number(r.quantity_ordered || 0) * Number(r.unit_price || 0), 0)
);

const totalQty = computed(() =>
    form.items.reduce((sum, r) => sum + Number(r.quantity_ordered || 0), 0)
);

const grandTotal = computed(() =>
    Math.max(0, subtotal.value + Number(form.tax_amount || 0) - Number(form.discount_amount || 0))
);

const submit = () => {
    if (isEdit.value) {
        form.put(route('purchase-orders.update', props.po.id));
    } else {
        form.post(route('purchase-orders.store'));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

// Quick Add Item Modal
const showQuickAdd = ref(false);
const quickSaving = ref(false);
const quickError = ref('');
const quickItem = ref({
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

const quickHpp = computed(() => {
    const beli = Number(quickItem.value.harga_beli || 0);
    const ongkir = Number(quickItem.value.ongkir || 0);
    const risiko = Number(quickItem.value.risiko || 0);
    return Math.round(beli + ongkir + (beli * risiko) / 100);
});

const syncQuickSuggestedPrices = () => {
    const hpp = quickHpp.value;
    if (hpp > 0) {
        quickItem.value.harga_ecer = Math.round(hpp * 1.2);
        quickItem.value.harga_bengkel = Math.round(hpp * 1.15);
    }
};

const generateQuickCode = async () => {
    const cat = (props.categories || []).find((c) => Number(c.id) === Number(quickItem.value.category_id));
    const prefix = cat ? cat.name.replace(/[^a-zA-Z0-9]/g, '').slice(0, 3).toUpperCase() || 'BRG' : 'BRG';
    try {
        const res = await window.axios.get(route('items.next-code', { prefix }));
        if (res.data?.success && res.data.code) {
            quickItem.value.code = res.data.code;
        }
    } catch {
        // ignore
    }
};

const submitQuickAdd = async () => {
    quickError.value = '';
    quickSaving.value = true;
    try {
        const res = await window.axios.post(route('items.quick-add'), quickItem.value);
        if (res.data?.success && res.data.item) {
            const created = res.data.item;
            localItems.value.unshift(created);
            const emptyRow = form.items.find((r) => !r.item_id);
            if (emptyRow) {
                emptyRow.item_id = created.id;
                emptyRow.unit_price = Number(created.harga_beli || 0);
            } else {
                form.items.push({
                    item_id: created.id,
                    quantity_ordered: 1,
                    unit_price: Number(created.harga_beli || 0),
                    notes: '',
                });
            }
            showQuickAdd.value = false;
            quickItem.value = {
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
            };
        }
    } catch (err) {
        quickError.value = err?.response?.data?.message || 'Gagal menambahkan barang baru.';
    } finally {
        quickSaving.value = false;
    }
};
</script>

<template>
    <Head :title="isEdit ? `Edit ${po.po_number}` : 'Buat Purchase Order'" />
    <AuthenticatedLayout :title="isEdit ? `Edit Purchase Order (${po.po_number})` : 'Buat Purchase Order Baru'">
        <form @submit.prevent="submit" class="space-y-5">
            <!-- Header Navigation -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <Link
                        :href="isEdit ? route('purchase-orders.show', po.id) : route('purchase-orders.index')"
                        class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800"
                    >
                        ← Kembali
                    </Link>
                    <span v-if="isEdit" class="font-mono text-sm font-semibold text-[#435ebe] dark:text-indigo-400">
                        {{ po.po_number }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Left Main Form -->
                <div class="lg:col-span-8 space-y-5">
                    <!-- PO Info Card -->
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-5 space-y-4">
                        <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Informasi Purchase Order</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                                    Supplier <span class="text-rose-500">*</span>
                                </label>
                                <SelectInput
                                    v-model="form.supplier_id"
                                    required
                                    :searchable="true"
                                    :options="[{ value: '', label: '-- Pilih Supplier --' }, ...suppliers.map((s) => ({ value: s.id, label: s.name }))]"
                                />
                                <p v-if="form.errors.supplier_id" class="text-xs text-rose-500 mt-1">{{ form.errors.supplier_id }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Status PO</label>
                                <SelectInput
                                    v-model="form.status"
                                    :disabled="isEdit && !['draft', 'pending'].includes(po.status)"
                                    :options="[
                                        { value: 'pending', label: 'Pending (Menunggu Persetujuan)' },
                                        { value: 'draft', label: 'Draft (Konsep)' },
                                    ]"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                                    Tanggal PO <span class="text-rose-500">*</span>
                                </label>
                                <DatePicker v-model="form.po_date" :clearable="false" />
                                <p v-if="form.errors.po_date" class="text-xs text-rose-500 mt-1">{{ form.errors.po_date }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Estimasi Tiba</label>
                                <DatePicker v-model="form.expected_delivery_date" placeholder="Pilih estimasi..." />
                            </div>
                        </div>

                        <div
                            v-if="selectedSupplier"
                            class="rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 px-3.5 py-2.5 text-xs flex flex-wrap gap-x-6 gap-y-1 text-gray-700 dark:text-gray-300"
                        >
                            <span><strong>Kontak:</strong> {{ selectedSupplier.contact || '-' }}</span>
                            <span><strong>Telepon:</strong> {{ selectedSupplier.phone || '-' }}</span>
                            <span><strong>Termin:</strong> {{ selectedSupplier.payment_terms || '30 hari' }}</span>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Catatan</label>
                            <textarea
                                v-model="form.notes"
                                rows="2"
                                placeholder="Catatan tambahan untuk supplier atau gudang..."
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs focus:border-[#435ebe] focus:ring-[#435ebe]"
                            />
                        </div>
                    </div>

                    <!-- Items Card -->
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex flex-wrap justify-between items-center gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Daftar Barang yang Dipesan</h3>
                                <p class="text-[11px] text-gray-500">Barang dengan stok rendah dan fast-moving ditampilkan di urutan paling atas.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium"
                                    @click="showQuickAdd = true"
                                >
                                    + Quick Add Item Baru
                                </button>
                                <button
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-medium"
                                    @click="addRow"
                                >
                                    + Tambah Baris
                                </button>
                            </div>
                        </div>

                        <div class="p-4 space-y-3">
                            <p v-if="form.errors.items" class="text-xs text-rose-500">{{ form.errors.items }}</p>

                            <div
                                v-for="(row, idx) in form.items"
                                :key="idx"
                                class="p-3 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-12 gap-2.5 items-end"
                            >
                                <div class="col-span-12 md:col-span-5">
                                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Barang</label>
                                    <SelectInput
                                        v-model="row.item_id"
                                        size="sm"
                                        required
                                        :searchable="true"
                                        :options="itemOptions"
                                        @change="onSelectItem(row)"
                                    />
                                </div>

                                <div class="col-span-4 md:col-span-2">
                                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Stok & Qty</label>
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            v-model.number="row.quantity_ordered"
                                            type="number"
                                            min="1"
                                            required
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs py-1.5 text-center"
                                        />
                                    </div>
                                    <div v-if="findItem(row.item_id)" class="mt-1">
                                        <span
                                            class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                            :class="
                                                findItem(row.item_id).is_low_stock
                                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                            "
                                        >
                                            Stok: {{ findItem(row.item_id).stock }} {{ findItem(row.item_id).unit }}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-span-5 md:col-span-2">
                                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Harga Beli</label>
                                    <CurrencyInput v-model="row.unit_price" prefix="Rp" size="sm" required />
                                </div>

                                <div class="col-span-3 md:col-span-2 text-right">
                                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Subtotal</label>
                                    <div class="text-xs font-semibold text-gray-900 dark:text-gray-100 py-1.5">
                                        {{ formatRp((row.quantity_ordered || 0) * (row.unit_price || 0)) }}
                                    </div>
                                </div>

                                <div class="col-span-12 md:col-span-1 flex justify-end md:justify-center pb-1">
                                    <button
                                        type="button"
                                        :disabled="form.items.length === 1"
                                        class="px-2 py-1 rounded text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/30 disabled:opacity-30 text-xs font-bold"
                                        title="Hapus baris"
                                        @click="removeRow(idx)"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sticky Summary Card -->
                <div class="lg:col-span-4 lg:sticky lg:top-4">
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-5 space-y-4">
                        <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Ringkasan Purchase Order</h3>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between text-gray-600 dark:text-gray-300">
                                <span>Jumlah Item / Total Qty</span>
                                <span class="font-medium">{{ form.items.length }} jenis ({{ totalQty }} unit)</span>
                            </div>

                            <div class="flex justify-between text-gray-600 dark:text-gray-300">
                                <span>Subtotal</span>
                                <span class="font-semibold text-gray-900 dark:text-gray-100">{{ formatRp(subtotal) }}</span>
                            </div>

                            <div>
                                <label class="block text-gray-600 dark:text-gray-300 mb-1">Pajak / PPN</label>
                                <CurrencyInput v-model="form.tax_amount" prefix="Rp" size="sm" />
                            </div>

                            <div>
                                <label class="block text-gray-600 dark:text-gray-300 mb-1">Diskon</label>
                                <CurrencyInput v-model="form.discount_amount" prefix="Rp" size="sm" />
                            </div>

                            <div class="border-t border-gray-200 dark:border-gray-700 pt-3 flex justify-between items-center">
                                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Total Akhir</span>
                                <span class="text-lg font-bold text-[#435ebe] dark:text-indigo-400">{{ formatRp(grandTotal) }}</span>
                            </div>
                        </div>

                        <div class="pt-2 space-y-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full py-2.5 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] disabled:opacity-50 text-white text-sm font-semibold shadow-sm"
                            >
                                {{ form.processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan PO' : 'Simpan Purchase Order' }}
                            </button>
                            <Link
                                :href="isEdit ? route('purchase-orders.show', po.id) : route('purchase-orders.index')"
                                class="block w-full text-center py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
                            >
                                Batal
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Quick Add Item Modal -->
        <Modal :show="showQuickAdd" max-width="2xl" @close="showQuickAdd = false">
            <div class="p-6 space-y-4">
                <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Quick Add Barang Baru</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-600 text-sm" @click="showQuickAdd = false">✕</button>
                </div>

                <div v-if="quickError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs">
                    {{ quickError }}
                </div>

                <form @submit.prevent="submitQuickAdd" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Kategori <span class="text-rose-500">*</span></label>
                            <SelectInput
                                v-model="quickItem.category_id"
                                required
                                :searchable="true"
                                :options="[{ value: '', label: '-- Pilih Kategori --' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                                @change="!quickItem.code && generateQuickCode()"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Merek (Opsional)</label>
                            <SelectInput
                                v-model="quickItem.brand_id"
                                :searchable="true"
                                :options="[{ value: '', label: '-- Tanpa Merek --' }, ...brands.map((b) => ({ value: b.id, label: b.name }))]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Kode Barang <span class="text-rose-500">*</span></label>
                            <div class="flex gap-1.5">
                                <input
                                    v-model="quickItem.code"
                                    type="text"
                                    required
                                    placeholder="BRG-0001"
                                    class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                                />
                                <button
                                    type="button"
                                    class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs font-medium"
                                    @click="generateQuickCode"
                                >
                                    Auto
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Nama Barang <span class="text-rose-500">*</span></label>
                            <input
                                v-model="quickItem.name"
                                type="text"
                                required
                                placeholder="Nama sparepart..."
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Satuan</label>
                            <input
                                v-model="quickItem.unit"
                                type="text"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Min. Stok</label>
                            <input
                                v-model.number="quickItem.min_stock"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Harga Beli</label>
                            <CurrencyInput v-model="quickItem.harga_beli" prefix="Rp" size="sm" @change="syncQuickSuggestedPrices" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Ongkir + Risiko (%)</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <CurrencyInput v-model="quickItem.ongkir" prefix="Rp" size="sm" @change="syncQuickSuggestedPrices" />
                                <input
                                    v-model.number="quickItem.risiko"
                                    type="number"
                                    step="0.5"
                                    min="0"
                                    max="100"
                                    placeholder="%"
                                    class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                                    @input="syncQuickSuggestedPrices"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Harga Ecer (HPP: {{ formatRp(quickHpp) }})</label>
                            <CurrencyInput v-model="quickItem.harga_ecer" prefix="Rp" size="sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Harga Bengkel</label>
                            <CurrencyInput v-model="quickItem.harga_bengkel" prefix="Rp" size="sm" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium"
                            @click="showQuickAdd = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="quickSaving"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold"
                        >
                            {{ quickSaving ? 'Menyimpan...' : 'Simpan & Pilih ke PO' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
