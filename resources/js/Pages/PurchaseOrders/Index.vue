<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    orders: Object,
    suppliers: Array,
    items: Array,
    filters: Object,
});

const statusFilter = ref(props.filters.status || '');
watch(statusFilter, (val) => {
    router.get(route('purchase-orders.index'), { status: val || undefined }, { preserveState: true, replace: true });
});

const showModal = ref(false);
const form = useForm({
    supplier_id: '',
    po_date: new Date().toISOString().slice(0, 10),
    expected_delivery_date: '',
    discount_amount: 0,
    tax_amount: 0,
    notes: '',
    items: [{ item_id: '', quantity_ordered: 1, unit_price: 0 }],
});

const addRow = () => form.items.push({ item_id: '', quantity_ordered: 1, unit_price: 0 });
const removeRow = (idx) => form.items.length > 1 && form.items.splice(idx, 1);

const onSelectItem = (row) => {
    const found = props.items.find((i) => i.id === Number(row.item_id));
    if (found) row.unit_price = found.harga_beli;
};

const submit = () => {
    form.post(route('purchase-orders.store'), {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
            form.items = [{ item_id: '', quantity_ordered: 1, unit_price: 0 }];
        },
    });
};

const approvePo = (po) => router.post(route('purchase-orders.approve', po.id));
const receivePo = (po) => {
    if (confirm(`Terima seluruh barang untuk ${po.po_number} dan masukkan ke stok?`)) {
        router.post(route('purchase-orders.receive', po.id));
    }
};

const completionPct = (po) => {
    const items = po.items || [];
    const ordered = items.reduce((s, i) => s + Number(i.quantity_ordered || 0), 0);
    if (!ordered) return po.status === 'received' ? 100 : 0;
    const received = items.reduce((s, i) => s + Number(i.quantity_received || 0), 0);
    return Math.min(100, Math.round((received / ordered) * 100));
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Purchase Orders" />
    <AuthenticatedLayout title="Purchase Orders">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="w-48">
                    <SelectInput
                        v-model="statusFilter"
                        :options="[
                            { value: '', label: 'Semua Status' },
                            { value: 'pending', label: 'Pending' },
                            { value: 'approved', label: 'Disetujui' },
                            { value: 'partial', label: 'Sebagian' },
                            { value: 'received', label: 'Diterima' },
                            { value: 'cancelled', label: 'Dibatalkan' },
                        ]"
                    />
                </div>
                <div class="flex gap-2">
                    <Link :href="route('purchase-orders.reorder-alerts')" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold text-xs">
                        Reorder Alert
                    </Link>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-xs" @click="showModal = true">
                        + Buat PO
                    </button>
                </div>
            </div>

            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Nomor PO</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Supplier</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-left">Progress</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="po in orders.data" :key="po.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-semibold text-[#435ebe] dark:text-blue-400 whitespace-nowrap">{{ po.po_number }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ po.po_date }}</td>
                            <td class="px-4 py-3">{{ po.supplier?.name || '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ formatRp(po.total_amount) }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase"
                                    :class="po.status === 'received' ? 'bg-emerald-100 text-emerald-700' : po.status === 'approved' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-800'"
                                >
                                    {{ po.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 min-w-[140px]">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                        <div class="h-full rounded-full" :class="completionPct(po) === 100 ? 'bg-emerald-500' : 'bg-[#435ebe]'" :style="{ width: `${completionPct(po)}%` }" />
                                    </div>
                                    <span class="text-xs text-gray-500">{{ completionPct(po) }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2 text-xs whitespace-nowrap">
                                <button v-if="po.status === 'pending' || po.status === 'draft'" type="button" class="px-2.5 py-1 rounded bg-sky-100 text-sky-800 font-semibold" @click="approvePo(po)">
                                    Approve
                                </button>
                                <button v-if="po.status === 'approved' || po.status === 'pending' || po.status === 'partial'" type="button" class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-semibold" @click="receivePo(po)">
                                    Terima Barang
                                </button>
                            </td>
                        </tr>
                        <tr v-if="orders.data.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada Purchase Order.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">Buat Purchase Order Baru</h3>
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
                            <button type="button" class="text-xs text-[#435ebe] font-semibold" @click="addRow">+ Tambah Baris</button>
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
                            <input v-model.number="row.quantity_ordered" type="number" min="1" required placeholder="Qty" class="col-span-2 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                            <input v-model.number="row.unit_price" type="number" min="0" required placeholder="Harga" class="col-span-3 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                            <button type="button" class="col-span-1 text-rose-500 text-xs" @click="removeRow(idx)">✕</button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan PO</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
