<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    po: Object,
    goodsReceipts: Array,
});

const statusBadge = (status) => ({
    draft: { label: 'DRAFT', cls: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' },
    pending: { label: 'PENDING', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' },
    approved: { label: 'DISETUJUI', cls: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300' },
    partial: { label: 'SEBAGIAN', cls: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300' },
    received: { label: 'DITERIMA', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' },
    cancelled: { label: 'DIBATALKAN', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' },
}[status] || { label: String(status || '').toUpperCase(), cls: 'bg-gray-100 text-gray-700' });

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const approvePo = () => {
    if (confirm(`Setujui Purchase Order ${props.po.po_number}?`)) {
        router.post(route('purchase-orders.approve', props.po.id));
    }
};

const cancelPo = () => {
    if (confirm(`Batalkan Purchase Order ${props.po.po_number}? Tindakan ini tidak dapat dikembalikan.`)) {
        router.post(route('purchase-orders.cancel', props.po.id));
    }
};
</script>

<template>
    <Head :title="`Detail PO ${po.po_number}`" />
    <AuthenticatedLayout :title="`Purchase Order ${po.po_number}`">
        <div class="space-y-5">
            <!-- Top Action Toolbar -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-4 flex flex-wrap justify-between items-center gap-3">
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('purchase-orders.index')"
                        class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800"
                    >
                        ← Kembali ke Daftar PO
                    </Link>
                    <span class="font-mono font-bold text-base text-gray-900 dark:text-gray-100">{{ po.po_number }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="statusBadge(po.status).cls">
                        {{ statusBadge(po.status).label }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="route('purchase-orders.print', po.id)"
                        target="_blank"
                        class="px-3.5 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 text-xs font-medium"
                    >
                        🖨 Print PO
                    </a>

                    <Link
                        v-if="['draft', 'pending'].includes(po.status)"
                        :href="route('purchase-orders.edit', po.id)"
                        class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-semibold"
                    >
                        ✎ Edit PO
                    </Link>

                    <button
                        v-if="['draft', 'pending'].includes(po.status)"
                        type="button"
                        class="px-3.5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold"
                        @click="approvePo"
                    >
                        ✓ Setujui PO
                    </button>

                    <Link
                        v-if="['approved', 'partial'].includes(po.status)"
                        :href="route('purchase-orders.receive-form', po.id)"
                        class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                    >
                        📦 Terima Barang
                    </Link>

                    <button
                        v-if="['draft', 'pending', 'approved'].includes(po.status)"
                        type="button"
                        class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold"
                        @click="cancelPo"
                    >
                        ✕ Batalkan PO
                    </button>
                </div>
            </div>

            <!-- 3 Summary Info Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-4 space-y-2 text-xs">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-2">Informasi Purchase Order</h4>
                    <div class="flex justify-between"><span class="text-gray-500">Nomor PO</span><span class="font-mono font-semibold">{{ po.po_number }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Tanggal PO</span><span class="font-medium">{{ formatDate(po.po_date) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Estimasi Tiba</span><span class="font-medium">{{ po.expected_delivery_date ? formatDate(po.expected_delivery_date) : '-' }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Dibuat Oleh</span><span>{{ po.created_by?.name || '-' }}</span></div>
                    <div v-if="po.approved_at" class="flex justify-between">
                        <span class="text-gray-500">Disetujui Oleh</span>
                        <span>{{ po.approved_by?.name || '-' }} ({{ formatDateTime(po.approved_at) }})</span>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-4 space-y-2 text-xs">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-2">Informasi Supplier</h4>
                    <div class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ po.supplier?.name || '-' }}</div>
                    <div class="text-gray-600 dark:text-gray-300">Kontak: {{ po.supplier?.contact || '-' }}</div>
                    <div class="text-gray-600 dark:text-gray-300">Telepon: {{ po.supplier?.phone || '-' }}</div>
                    <div class="text-gray-600 dark:text-gray-300">Alamat: {{ po.supplier?.address || '-' }}</div>
                    <div class="text-gray-600 dark:text-gray-300">Termin Pembayaran: {{ po.supplier?.payment_terms || '30 hari' }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm p-4 space-y-2.5 text-xs">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-2">Ringkasan & Progress</h4>
                    <div class="flex justify-between"><span class="text-gray-500">Total Jenis Barang</span><span class="font-semibold">{{ po.items?.length || 0 }} item</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Total Qty Diterima</span><span class="font-semibold">{{ po.total_qty_received || 0 }} / {{ po.total_qty_ordered || 0 }}</span></div>
                    <div class="space-y-1">
                        <div class="flex justify-between text-[11px]">
                            <span class="text-gray-500">Kelengkapan Penerimaan</span>
                            <span class="font-semibold">{{ po.completion_percentage || 0 }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 overflow-hidden">
                            <div
                                class="h-full rounded-full"
                                :class="po.completion_percentage >= 100 ? 'bg-emerald-500' : 'bg-[#435ebe]'"
                                :style="{ width: `${po.completion_percentage || 0}%` }"
                            />
                        </div>
                    </div>
                    <div v-if="po.notes" class="pt-1 text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/50 rounded p-2">
                        <span class="font-semibold">Catatan:</span> {{ po.notes }}
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Daftar Barang yang Dipesan</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 text-left w-10">No</th>
                                <th class="px-4 py-3 text-left">Barang</th>
                                <th class="px-4 py-3 text-center">Qty Dipesan</th>
                                <th class="px-4 py-3 text-center">Qty Diterima</th>
                                <th class="px-4 py-3 text-center">Sisa</th>
                                <th class="px-4 py-3 text-right">Harga Satuan</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(row, idx) in po.items" :key="row.id">
                                <td class="px-4 py-3 text-xs text-gray-500">{{ idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-gray-100">{{ row.item?.name || '-' }}</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ row.item?.code }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-medium">{{ row.quantity_ordered }} {{ row.item?.unit }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                        :class="
                                            row.quantity_received >= row.quantity_ordered
                                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                                : row.quantity_received > 0
                                                  ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300'
                                                  : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'
                                        "
                                    >
                                        {{ row.quantity_received }} {{ row.item?.unit }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-amber-600 dark:text-amber-400">
                                    {{ Math.max(0, row.quantity_ordered - row.quantity_received) }} {{ row.item?.unit }}
                                </td>
                                <td class="px-4 py-3 text-right">{{ formatRp(row.unit_price) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ formatRp(row.subtotal) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50/70 dark:bg-gray-800/40 text-xs">
                            <tr>
                                <td colspan="6" class="px-4 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Subtotal</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ formatRp(po.subtotal) }}</td>
                            </tr>
                            <tr v-if="Number(po.tax_amount) > 0">
                                <td colspan="6" class="px-4 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Pajak / PPN</td>
                                <td class="px-4 py-2 text-right">{{ formatRp(po.tax_amount) }}</td>
                            </tr>
                            <tr v-if="Number(po.discount_amount) > 0">
                                <td colspan="6" class="px-4 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Diskon</td>
                                <td class="px-4 py-2 text-right text-rose-600">- {{ formatRp(po.discount_amount) }}</td>
                            </tr>
                            <tr class="border-t border-gray-200 dark:border-gray-700 text-sm">
                                <td colspan="6" class="px-4 py-3 text-right font-bold text-gray-900 dark:text-gray-100">TOTAL AKHIR</td>
                                <td class="px-4 py-3 text-right font-bold text-[#435ebe] dark:text-indigo-400">{{ formatRp(po.total_amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Goods Receipts History -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Riwayat Penerimaan Barang (Goods Receipts)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3 text-left">No. GR</th>
                                <th class="px-4 py-3 text-left">Tanggal Terima</th>
                                <th class="px-4 py-3 text-left">Diterima Oleh</th>
                                <th class="px-4 py-3 text-left">Rincian Barang & Batch</th>
                                <th class="px-4 py-3 text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                            <tr v-if="!goodsReceipts?.length">
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada penerimaan barang untuk PO ini.</td>
                            </tr>
                            <tr v-for="gr in goodsReceipts" :key="gr.id">
                                <td class="px-4 py-3 font-mono font-semibold text-emerald-700 dark:text-emerald-400">{{ gr.gr_number }}</td>
                                <td class="px-4 py-3">{{ formatDate(gr.receipt_date) }}</td>
                                <td class="px-4 py-3">{{ gr.received_by_name || '-' }}</td>
                                <td class="px-4 py-3 space-y-1">
                                    <div v-for="gi in gr.items" :key="gi.id" class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium">{{ gi.item_name }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 font-semibold">
                                            +{{ gi.quantity_received }} {{ gi.unit }}
                                        </span>
                                        <span v-if="gi.batch_number" class="text-gray-500 font-mono">Batch: {{ gi.batch_number }}</span>
                                        <span v-if="gi.expiry_date" class="text-gray-500">Exp: {{ formatDate(gi.expiry_date) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ gr.notes || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
