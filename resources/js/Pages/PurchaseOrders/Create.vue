<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    suppliers: Array,
    items: Array,
});

const form = useForm({
    supplier_id: '',
    po_date: new Date().toISOString().slice(0, 10),
    expected_delivery_date: '',
    discount_amount: 0,
    tax_amount: 0,
    notes: '',
    items: [{ item_id: '', quantity_ordered: 1, unit_price: 0 }],
});

const onSelectItem = (row) => {
    const found = props.items.find((i) => i.id === Number(row.item_id));
    if (found) row.unit_price = found.harga_beli;
};

const submit = () => form.post(route('purchase-orders.store'));
</script>

<template>
    <Head title="Buat Purchase Order" />
    <AuthenticatedLayout title="Buat Purchase Order">
        <div class="max-w-3xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-base font-semibold">Buat Purchase Order Baru</h2>
                <Link :href="route('purchase-orders.index')" class="text-xs text-[#435ebe] hover:underline">← Daftar PO</Link>
            </div>
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Supplier</label>
                        <SelectInput
                            v-model="form.supplier_id"
                            required
                            :options="[{ value: '', label: '-- Pilih Supplier --' }, ...suppliers.map((s) => ({ value: s.id, label: s.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal PO</label>
                        <input v-model="form.po_date" type="date" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Estimasi Tiba</label>
                        <input v-model="form.expected_delivery_date" type="date" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                </div>
                <div class="space-y-2 border-t border-gray-200 dark:border-gray-800 pt-3">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-semibold uppercase text-gray-500">Daftar Barang</span>
                        <button type="button" class="text-xs text-[#435ebe] font-semibold" @click="form.items.push({ item_id: '', quantity_ordered: 1, unit_price: 0 })">+ Tambah Baris</button>
                    </div>
                    <div v-for="(row, idx) in form.items" :key="idx" class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-6">
                            <SelectInput
                                v-model="row.item_id"
                                size="xs"
                                required
                                :searchable="true"
                                :options="[{ value: '', label: '-- Pilih Barang --' }, ...items.map((i) => ({ value: i.id, label: `${i.code} - ${i.name}` }))]"
                                @change="onSelectItem(row)"
                            />
                        </div>
                        <input v-model.number="row.quantity_ordered" type="number" min="1" required class="col-span-2 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                        <input v-model.number="row.unit_price" type="number" min="0" required class="col-span-3 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                        <button type="button" class="col-span-1 text-rose-500 text-xs" @click="form.items.length > 1 && form.items.splice(idx, 1)">✕</button>
                    </div>
                </div>
                <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                    Simpan Purchase Order
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
