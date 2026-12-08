<script setup>
import { formatDate } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    po: Object,
});

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const printNow = () => window.print();
</script>

<template>
    <Head :title="`Print PO ${po.po_number}`" />
    <div class="min-h-screen bg-gray-100 py-6 px-4 print:bg-white print:p-0 text-gray-900">
        <!-- Print Toolbar -->
        <div class="max-w-4xl mx-auto mb-4 flex justify-between items-center print:hidden">
            <Link
                :href="route('purchase-orders.show', po.id)"
                class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-xs font-medium text-gray-700 hover:bg-gray-50"
            >
                ← Kembali ke Detail PO
            </Link>
            <button
                type="button"
                class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold shadow"
                @click="printNow"
            >
                🖨 Cetak Purchase Order
            </button>
        </div>

        <!-- Printable A4 Sheet -->
        <div class="max-w-4xl mx-auto bg-white shadow-sm rounded-xl border border-gray-200 p-8 print:shadow-none print:border-0 print:p-4 space-y-6">
            <!-- Header -->
            <div class="flex justify-between items-start border-b-2 border-gray-800 pb-4">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-gray-900">YUMAMOTOR</h1>
                    <p class="text-xs text-gray-600 mt-0.5">Bengkel &amp; Toko Sparepart Motor</p>
                </div>
                <div class="text-right">
                    <h2 class="text-xl font-bold uppercase tracking-wider text-[#435ebe]">PURCHASE ORDER</h2>
                    <div class="font-mono font-bold text-sm mt-1">{{ po.po_number }}</div>
                    <div class="text-xs text-gray-500 uppercase mt-0.5">Status: {{ po.status }}</div>
                </div>
            </div>

            <!-- Supplier & PO Info -->
            <div class="grid grid-cols-2 gap-6 text-xs">
                <div class="border border-gray-200 rounded-lg p-3.5 space-y-1">
                    <div class="font-bold uppercase text-gray-500 text-[10px] tracking-wider">Kepada Supplier</div>
                    <div class="font-bold text-sm text-gray-900">{{ po.supplier?.name || '-' }}</div>
                    <div v-if="po.supplier?.contact">Kontak: {{ po.supplier.contact }}</div>
                    <div v-if="po.supplier?.phone">Telp: {{ po.supplier.phone }}</div>
                    <div v-if="po.supplier?.address">{{ po.supplier.address }}</div>
                </div>
                <div class="border border-gray-200 rounded-lg p-3.5 space-y-1">
                    <div class="font-bold uppercase text-gray-500 text-[10px] tracking-wider">Detail Dokumen</div>
                    <div class="flex justify-between"><span class="text-gray-500">Nomor PO:</span><span class="font-mono font-semibold">{{ po.po_number }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Tanggal PO:</span><span>{{ formatDate(po.po_date) }}</span></div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Estimasi Kirim:</span>
                        <span>{{ po.expected_delivery_date ? formatDate(po.expected_delivery_date) : '-' }}</span>
                    </div>
                    <div class="flex justify-between"><span class="text-gray-500">Termin Bayar:</span><span>{{ po.supplier?.payment_terms || '30 hari' }}</span></div>
                </div>
            </div>

            <!-- Items Table -->
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-100 border-y border-gray-300 text-gray-700 uppercase text-[11px]">
                        <th class="py-2.5 px-3 text-left w-10">No</th>
                        <th class="py-2.5 px-3 text-left">SKU / Kode</th>
                        <th class="py-2.5 px-3 text-left">Deskripsi Barang</th>
                        <th class="py-2.5 px-3 text-center">Qty</th>
                        <th class="py-2.5 px-3 text-center">Satuan</th>
                        <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr v-for="(row, idx) in po.items" :key="row.id">
                        <td class="py-2 px-3">{{ idx + 1 }}</td>
                        <td class="py-2 px-3 font-mono">{{ row.item?.code }}</td>
                        <td class="py-2 px-3 font-medium">{{ row.item?.name }}</td>
                        <td class="py-2 px-3 text-center font-semibold">{{ row.quantity_ordered }}</td>
                        <td class="py-2 px-3 text-center">{{ row.item?.unit }}</td>
                        <td class="py-2 px-3 text-right">{{ formatRp(row.unit_price) }}</td>
                        <td class="py-2 px-3 text-right font-semibold">{{ formatRp(row.subtotal) }}</td>
                    </tr>
                </tbody>
                <tfoot class="border-t-2 border-gray-300">
                    <tr>
                        <td colspan="6" class="py-1.5 px-3 text-right text-gray-600">Subtotal</td>
                        <td class="py-1.5 px-3 text-right font-semibold">{{ formatRp(po.subtotal) }}</td>
                    </tr>
                    <tr v-if="Number(po.tax_amount) > 0">
                        <td colspan="6" class="py-1.5 px-3 text-right text-gray-600">Pajak / PPN</td>
                        <td class="py-1.5 px-3 text-right">{{ formatRp(po.tax_amount) }}</td>
                    </tr>
                    <tr v-if="Number(po.discount_amount) > 0">
                        <td colspan="6" class="py-1.5 px-3 text-right text-gray-600">Diskon</td>
                        <td class="py-1.5 px-3 text-right">- {{ formatRp(po.discount_amount) }}</td>
                    </tr>
                    <tr class="bg-gray-50 font-bold text-sm">
                        <td colspan="6" class="py-2.5 px-3 text-right">TOTAL KESELURUHAN</td>
                        <td class="py-2.5 px-3 text-right">{{ formatRp(po.total_amount) }}</td>
                    </tr>
                </tfoot>
            </table>

            <!-- Notes & Terms -->
            <div class="grid grid-cols-1 gap-3 text-xs">
                <div v-if="po.notes" class="border border-gray-200 rounded p-3 bg-gray-50">
                    <span class="font-bold">Catatan:</span> {{ po.notes }}
                </div>
                <div class="text-[11px] text-gray-600 space-y-0.5">
                    <div class="font-bold text-gray-700">Syarat &amp; Ketentuan:</div>
                    <p>1. Harap cantumkan Nomor PO ({{ po.po_number }}) pada setiap surat jalan dan faktur tagihan.</p>
                    <p>2. Barang yang dikirim harus sesuai spesifikasi, jumlah, dan kondisi baik.</p>
                    <p>3. Termin pembayaran: {{ po.supplier?.payment_terms || '30 hari setelah barang diterima lengkap' }}.</p>
                </div>
            </div>

            <!-- Signatures -->
            <div class="grid grid-cols-3 gap-6 pt-6 text-center text-xs">
                <div>
                    <div class="text-gray-600 mb-14">Dibuat Oleh,</div>
                    <div class="border-t border-gray-400 pt-1 font-semibold">{{ po.created_by?.name || 'Admin' }}</div>
                </div>
                <div>
                    <div class="text-gray-600 mb-14">Disetujui Oleh,</div>
                    <div class="border-t border-gray-400 pt-1 font-semibold">{{ po.approved_by?.name || '( ........................ )' }}</div>
                </div>
                <div>
                    <div class="text-gray-600 mb-14">Diterima Supplier,</div>
                    <div class="border-t border-gray-400 pt-1 font-semibold">{{ po.supplier?.name || '( ........................ )' }}</div>
                </div>
            </div>
        </div>
    </div>
</template>
