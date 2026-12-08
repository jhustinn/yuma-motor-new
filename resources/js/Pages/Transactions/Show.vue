<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({ transaction: Object });

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const printInvoice = () => window.print();

const printThermal = (widthMm = 58) => {
    const t = props.transaction;
    const rows = (t.items || [])
        .map(
            (i) => `
            <div style="margin-bottom:4px;">
                <div style="font-weight:bold;">${i.item_name || '-'}</div>
                <div style="display:flex;justify-content:space-between;">
                    <span>${i.quantity} x ${formatRp(i.price)}</span>
                    <span>${formatRp(i.subtotal)}</span>
                </div>
            </div>`
        )
        .join('');

    const html = `<!doctype html>
<html>
<head>
<meta charset="utf-8" />
<title>Struk ${t.invoice_number}</title>
<style>
@page { size: ${widthMm}mm auto; margin: 2mm; }
body { font-family: 'Courier New', monospace; font-size: 11px; width: ${widthMm - 4}mm; margin: 0 auto; color: #000; }
.center { text-align: center; }
.line { border-top: 1px dashed #000; margin: 6px 0; }
.row { display: flex; justify-content: space-between; margin: 2px 0; }
</style>
</head>
<body onload="window.print();setTimeout(()=>window.close(),300)">
<div class="center">
    <div style="font-size:14px;font-weight:bold;">YUMA MOTOR</div>
    <div>Bengkel &amp; Sparepart Motor</div>
</div>
<div class="line"></div>
<div>No: ${t.invoice_number}</div>
<div>Tgl: ${formatDateTime(t.transaction_date)}</div>
<div>Cust: ${t.customer_name || 'Umum'}</div>
${t.vehicle_info ? `<div>Unit: ${t.vehicle_info}</div>` : ''}
<div class="line"></div>
${rows}
<div class="line"></div>
<div class="row"><span>Subtotal</span><span>${formatRp(t.subtotal || t.total)}</span></div>
${Number(t.discount_amount) > 0 ? `<div class="row"><span>Diskon</span><span>-${formatRp(t.discount_amount)}</span></div>` : ''}
<div class="row" style="font-weight:bold;font-size:12px;"><span>TOTAL</span><span>${formatRp(t.total)}</span></div>
<div class="row"><span>Bayar (${String(t.payment_method || 'cash').toUpperCase()})</span><span>${formatRp(t.payment_amount)}</span></div>
${Number(t.payment_change) > 0 ? `<div class="row"><span>Kembali</span><span>${formatRp(t.payment_change)}</span></div>` : ''}
<div class="line"></div>
<div class="center">Terima kasih atas kunjungan Anda!</div>
</body>
</html>`;

    const win = window.open('', '_blank', 'width=360,height=600');
    if (win) {
        win.document.open();
        win.document.write(html);
        win.document.close();
    }
};

const sendWhatsApp = () => {
    const t = props.transaction;
    const rawPhone = (t.customer?.phone || '').replace(/[^0-9]/g, '');
    const phone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;
    const itemsText = (t.items || []).map((i) => `- ${i.item_name} (${i.quantity}x) = ${formatRp(i.subtotal)}`).join('\n');
    const msg = `Halo ${t.customer_name || 'Pelanggan'},\nBerikut struk transaksi *Yuma Motor*:\nNo: ${t.invoice_number}\nTanggal: ${formatDateTime(t.transaction_date)}\n\n${itemsText}\n\n*Total: ${formatRp(t.total)}*\nStatus: ${String(t.payment_status || 'lunas').toUpperCase()}\n\nTerima kasih!`;
    window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
};
</script>

<template>
    <Head :title="`Invoice ${transaction.invoice_number}`" />
    <AuthenticatedLayout :title="`Invoice ${transaction.invoice_number}`">
        <div class="h-full overflow-y-auto pr-1">
            <div class="max-w-3xl mx-auto space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
                    <Link :href="route('transactions.index')" class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white">← Kembali ke Riwayat</Link>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-xs font-semibold" @click="printThermal(58)">
                            Cetak Thermal 58mm
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold" @click="printThermal(80)">
                            Cetak Thermal 80mm
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-semibold" @click="printInvoice">
                            Cetak A4
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold" @click="sendWhatsApp">
                            Kirim WA
                        </button>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 p-6 space-y-6">
                    <div class="flex justify-between items-start border-b border-gray-200 dark:border-gray-800 pb-4">
                        <div>
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Yuma Motor</h3>
                            <p class="text-xs text-gray-500">Invoice: {{ transaction.invoice_number }}</p>
                            <p class="text-xs text-gray-500">Tanggal: {{ formatDateTime(transaction.transaction_date) }}</p>
                        </div>
                        <div class="text-right text-sm">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ transaction.customer_name || 'Umum' }}</div>
                            <div class="text-xs text-gray-500">{{ transaction.vehicle_info || '-' }}</div>
                            <div class="text-xs uppercase mt-1 font-semibold text-[#435ebe]">{{ transaction.payment_status }} ({{ transaction.payment_method }})</div>
                        </div>
                    </div>

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2 text-left">Item / Jasa</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="item in transaction.items" :key="item.id">
                                <td class="px-3 py-2">
                                    <div class="font-medium">{{ item.item_name }}</div>
                                    <div class="text-xs text-gray-400">{{ item.item_code }}</div>
                                </td>
                                <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                                <td class="px-3 py-2 text-right">{{ formatRp(item.price) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ formatRp(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="border-t border-gray-200 dark:border-gray-800 pt-4 space-y-1 text-sm max-w-xs ml-auto">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Subtotal</span>
                            <span>{{ formatRp(transaction.subtotal || transaction.total) }}</span>
                        </div>
                        <div v-if="transaction.discount_amount > 0" class="flex justify-between text-rose-600">
                            <span>Diskon</span>
                            <span>-{{ formatRp(transaction.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-base pt-2 border-t border-gray-200 dark:border-gray-800">
                            <span>Total</span>
                            <span>{{ formatRp(transaction.total) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>Dibayar</span>
                            <span>{{ formatRp(transaction.payment_amount) }}</span>
                        </div>
                        <div v-if="transaction.payment_change > 0" class="flex justify-between text-emerald-600 font-semibold">
                            <span>Kembalian</span>
                            <span>{{ formatRp(transaction.payment_change) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
