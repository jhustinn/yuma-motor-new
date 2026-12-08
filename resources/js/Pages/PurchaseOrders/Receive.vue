<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    po: Object,
});

const remainingFor = (row) => Math.max(0, Number(row.quantity_ordered || 0) - Number(row.quantity_received || 0));

const form = useForm({
    receipt_date: new Date().toISOString().slice(0, 10),
    notes: '',
    items: (props.po?.items || [])
        .filter((row) => remainingFor(row) > 0)
        .map((row) => ({
            po_item_id: row.id,
            item_code: row.item?.code || '',
            item_name: row.item?.name || '',
            unit: row.item?.unit || 'pcs',
            quantity_ordered: Number(row.quantity_ordered || 0),
            already_received: Number(row.quantity_received || 0),
            remaining: remainingFor(row),
            quantity_received: remainingFor(row),
            batch_number: '',
            expiry_date: '',
        })),
});

const totalReceivingNow = computed(() =>
    form.items.reduce((sum, r) => sum + Number(r.quantity_received || 0), 0)
);

const fillAllRemaining = () => {
    form.items.forEach((r) => {
        r.quantity_received = r.remaining;
    });
};

const clearAllQty = () => {
    form.items.forEach((r) => {
        r.quantity_received = 0;
    });
};

const submit = () => {
    form.post(route('purchase-orders.receive', props.po.id));
};
</script>

<template>
    <Head :title="`Terima Barang ${po.po_number}`" />
    <AuthenticatedLayout :title="`Penerimaan Barang — ${po.po_number}`">
        <form @submit.prevent="submit" class="space-y-5">
            <!-- Header -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-4 flex flex-wrap justify-between items-center gap-3">
                <div class="space-y-0.5 text-xs">
                    <div class="flex items-center gap-2.5">
                        <Link
                            :href="route('purchase-orders.show', po.id)"
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800"
                        >
                            ← Kembali
                        </Link>
                        <span class="font-mono text-sm font-bold text-[#435ebe] dark:text-indigo-400">{{ po.po_number }}</span>
                        <span class="text-gray-500">• Supplier: <strong class="text-gray-800 dark:text-gray-200">{{ po.supplier?.name }}</strong></span>
                    </div>
                    <div class="text-gray-500 pl-1">Tanggal PO: {{ formatDate(po.po_date) }}</div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium hover:bg-gray-50 dark:hover:bg-gray-800"
                        @click="clearAllQty"
                    >
                        Kosongkan Qty
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-[#435ebe] dark:text-indigo-300 text-xs font-semibold hover:bg-indigo-100"
                        @click="fillAllRemaining"
                    >
                        Terima Semua Sisa
                    </button>
                </div>
            </div>

            <!-- Metadata -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Tanggal Penerimaan <span class="text-rose-500">*</span></label>
                    <DatePicker v-model="form.receipt_date" :clearable="false" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Catatan Penerimaan / No. Surat Jalan</label>
                    <input
                        v-model="form.notes"
                        type="text"
                        placeholder="Contoh: No. Surat Jalan SJ-001 / Kondisi barang lengkap..."
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs py-2"
                    />
                </div>
            </div>

            <!-- Items Receipt Table -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex justify-between items-center">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Rincian Penerimaan Barang (Mendukung Terima Sebagian / Bertahap)</h3>
                    <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Total Diterima Sekarang: {{ totalReceivingNow }} unit</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 text-left">Barang</th>
                                <th class="px-4 py-3 text-center">Dipesan</th>
                                <th class="px-4 py-3 text-center">Sudah Terima</th>
                                <th class="px-4 py-3 text-center">Sisa</th>
                                <th class="px-4 py-3 text-center w-36">Qty Terima Kini</th>
                                <th class="px-4 py-3 text-left w-40">No. Batch (Opsional)</th>
                                <th class="px-4 py-3 text-left w-44">Kadaluarsa (Opsional)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                            <tr v-for="(row, idx) in form.items" :key="row.po_item_id">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-sm text-gray-900 dark:text-gray-100">{{ row.item_name }}</div>
                                    <div class="text-gray-500 font-mono">{{ row.item_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">{{ row.quantity_ordered }} {{ row.unit }}</td>
                                <td class="px-4 py-3 text-center text-gray-500">{{ row.already_received }} {{ row.unit }}</td>
                                <td class="px-4 py-3 text-center font-semibold text-amber-600 dark:text-amber-400">{{ row.remaining }} {{ row.unit }}</td>
                                <td class="px-4 py-3 text-center">
                                    <input
                                        v-model.number="row.quantity_received"
                                        type="number"
                                        min="0"
                                        :max="row.remaining"
                                        class="w-24 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs text-center font-semibold"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="row.batch_number"
                                        type="text"
                                        placeholder="No. Batch..."
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <DatePicker v-model="row.expiry_date" placeholder="Tgl Exp..." />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-3 bg-gray-50/50 dark:bg-gray-800/30">
                    <Link
                        :href="route('purchase-orders.show', po.id)"
                        class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium text-gray-700 dark:text-gray-200"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || totalReceivingNow <= 0"
                        class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm"
                    >
                        {{ form.processing ? 'Memproses...' : '✓ Simpan Penerimaan & Tambah Stok' }}
                    </button>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
