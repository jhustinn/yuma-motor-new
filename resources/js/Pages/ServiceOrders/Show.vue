<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate, formatDateTime } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    order: Object,
    vehicleHistory: Array,
});

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const printThermal = (widthMm = 58) => {
    const o = props.order;
    const rows = (o.items || [])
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
<html><head><meta charset="utf-8" /><title>Struk ${o.wo_number}</title>
<style>
@page { size: ${widthMm}mm auto; margin: 2mm; }
body { font-family: 'Courier New', monospace; font-size: 11px; width: ${widthMm - 4}mm; margin: 0 auto; color: #000; }
.center { text-align: center; } .line { border-top: 1px dashed #000; margin: 6px 0; }
.row { display: flex; justify-content: space-between; margin: 2px 0; }
</style></head>
<body onload="window.print();setTimeout(()=>window.close(),300)">
<div class="center"><div style="font-size:14px;font-weight:bold;">YUMA MOTOR</div><div>Struk Service Order</div></div>
<div class="line"></div>
<div>WO: ${o.wo_number}</div>
<div>Tgl: ${formatDateTime(o.order_date)}</div>
<div>Cust: ${o.customer_name}</div>
<div>Plat: ${o.vehicle_plate} ${o.vehicle_type || ''}</div>
${o.odometer_km ? `<div>KM: ${Number(o.odometer_km).toLocaleString('id-ID')} km</div>` : ''}
${o.mechanic?.name ? `<div>Mekanik: ${o.mechanic.name}</div>` : ''}
<div class="line"></div>
${rows}
<div class="line"></div>
<div class="row" style="font-weight:bold;font-size:12px;"><span>TOTAL</span><span>${formatRp(o.total)}</span></div>
${o.next_service_date ? `<div class="line"></div><div class="center">Servis berikutnya: ${formatDate(o.next_service_date)}</div>` : ''}
<div class="line"></div>
<div class="center">Terima kasih!</div>
</body></html>`;

    const win = window.open('', '_blank', 'width=360,height=600');
    if (win) {
        win.document.open();
        win.document.write(html);
        win.document.close();
    }
};

const printSpk = () => {
    const o = props.order;
    const rows = (o.items || [])
        .map(
            (i, idx) => `
            <tr>
                <td style="border:1px solid #333;padding:6px;text-align:center;">${idx + 1}</td>
                <td style="border:1px solid #333;padding:6px;text-transform:uppercase;">${i.item_type}</td>
                <td style="border:1px solid #333;padding:6px;">${i.item_name}</td>
                <td style="border:1px solid #333;padding:6px;text-align:center;">${i.quantity}</td>
                <td style="border:1px solid #333;padding:6px;text-align:center;">[ &nbsp; ]</td>
            </tr>`
        )
        .join('');

    const html = `<!doctype html>
<html><head><meta charset="utf-8" /><title>SPK ${o.wo_number}</title>
<style>body { font-family: Arial, sans-serif; font-size: 12px; color: #111; padding: 16px; } table { width: 100%; border-collapse: collapse; margin-top: 12px; }</style>
</head><body onload="window.print();setTimeout(()=>window.close(),300)">
<div style="display:flex;justify-content:space-between;border-bottom:2px solid #111;padding-bottom:8px;">
    <div><h2 style="margin:0;">SURAT PERINTAH KERJA (SPK)</h2><div>YUMA MOTOR</div></div>
    <div style="text-align:right;"><strong>${o.wo_number}</strong><div>${formatDateTime(o.order_date)}</div></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px;">
    <div><strong>Pelanggan:</strong> ${o.customer_name} (${o.customer_phone || '-'})</div>
    <div><strong>Mekanik:</strong> ${o.mechanic?.name || 'Belum ditentukan'}</div>
    <div><strong>Kendaraan:</strong> ${o.vehicle_plate} / ${o.vehicle_type || '-'}</div>
    <div><strong>Odometer:</strong> ${o.odometer_km ? Number(o.odometer_km).toLocaleString('id-ID') + ' km' : '-'}</div>
</div>
<div style="margin-top:10px;padding:8px;border:1px solid #ccc;background:#f8f8f8;"><strong>Keluhan:</strong> ${o.keluhan || '-'}</div>
<table>
    <thead><tr style="background:#eee;">
        <th style="border:1px solid #333;padding:6px;width:36px;">No</th>
        <th style="border:1px solid #333;padding:6px;width:80px;">Tipe</th>
        <th style="border:1px solid #333;padding:6px;text-align:left;">Pekerjaan / Sparepart</th>
        <th style="border:1px solid #333;padding:6px;width:50px;">Qty</th>
        <th style="border:1px solid #333;padding:6px;width:60px;">Cek</th>
    </tr></thead>
    <tbody>${rows}</tbody>
</table>
<div style="display:flex;justify-content:space-between;margin-top:40px;text-align:center;">
    <div style="width:180px;">Frontdesk / Kasir<br><br><br>(____________________)</div>
    <div style="width:180px;">Mekanik (${o.mechanic?.name || '.........'})<br><br><br>(____________________)</div>
    <div style="width:180px;">Pelanggan<br><br><br>(____________________)</div>
</div>
</body></html>`;

    const win = window.open('', '_blank', 'width=800,height=650');
    if (win) {
        win.document.open();
        win.document.write(html);
        win.document.close();
    }
};

const sendWhatsApp = (mode = 'receipt') => {
    const o = props.order;
    const rawPhone = (o.customer_phone || o.customer?.phone || '').replace(/[^0-9]/g, '');
    const phone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;
    const msg =
        mode === 'reminder'
            ? `Halo ${o.customer_name},\nPengingat servis berkala dari *Yuma Motor* untuk kendaraan *${o.vehicle_plate}* (${o.vehicle_type || 'Motor'}).\nServis terakhir: ${formatDate(o.order_date)}${o.odometer_km ? ` (${Number(o.odometer_km).toLocaleString('id-ID')} km)` : ''}.\nJadwal servis berikutnya: *${formatDate(o.next_service_date)}*.\n\nYuk jadwalkan servis agar motor tetap prima!`
            : `Halo ${o.customer_name},\nBerikut detail Service Order *Yuma Motor*:\nNo WO: ${o.wo_number}\nUnit: ${o.vehicle_plate} (${o.vehicle_type || '-'})\nMekanik: ${o.mechanic?.name || '-'}\nTotal: *${formatRp(o.total)}*\nStatus: ${String(o.status || '').toUpperCase()}\n\nTerima kasih!`;
    window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
};
</script>

<template>
    <Head :title="`WO ${order.wo_number}`" />
    <AuthenticatedLayout :title="`Work Order ${order.wo_number}`">
        <div class="h-full overflow-y-auto pr-1">
            <div class="max-w-4xl mx-auto space-y-5 pb-4">
                <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
                    <Link :href="route('service-orders.index')" class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white">← Kembali</Link>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold" @click="printSpk">
                            Cetak SPK Mekanik
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-xs font-semibold" @click="printThermal(58)">
                            Struk Thermal 58mm
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold" @click="printThermal(80)">
                            Struk 80mm
                        </button>
                        <button type="button" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold" @click="sendWhatsApp('receipt')">
                            WA Struk
                        </button>
                        <button v-if="order.next_service_date" type="button" class="px-3.5 py-2 rounded-lg border border-emerald-600 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600 hover:text-white text-xs font-semibold" @click="sendWhatsApp('reminder')">
                            WA Pengingat Servis
                        </button>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 p-6 space-y-5">
                    <div class="flex flex-wrap justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4 text-sm">
                        <div>
                            <div class="text-xl font-bold text-gray-900 dark:text-white">{{ order.wo_number }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">Tanggal: {{ formatDateTime(order.order_date) }}</div>
                            <div class="text-xs text-gray-500">Mekanik: <strong class="text-gray-800 dark:text-gray-200">{{ order.mechanic?.name || '-' }}</strong></div>
                            <div class="text-xs text-gray-500">Status: <span class="font-semibold uppercase text-[#435ebe]">{{ order.status }}</span></div>
                        </div>
                        <div class="text-right">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ order.customer_name }}</div>
                            <div class="text-xs text-gray-500">{{ order.vehicle_plate }} {{ order.vehicle_type ? `• ${order.vehicle_type}` : '' }}</div>
                            <div v-if="order.odometer_km" class="text-xs text-gray-500">Odometer: <strong>{{ Number(order.odometer_km).toLocaleString('id-ID') }} km</strong></div>
                            <div v-if="order.next_service_date" class="text-xs text-emerald-600 font-medium">Servis Berikutnya: {{ formatDate(order.next_service_date) }}</div>
                            <div class="text-xs uppercase mt-1">{{ order.payment_status }} ({{ order.payment_method }})</div>
                        </div>
                    </div>

                    <div v-if="order.keluhan" class="bg-gray-50 dark:bg-gray-800 p-3 rounded-lg text-sm">
                        <span class="font-semibold">Keluhan:</span> {{ order.keluhan }}
                    </div>

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2 text-left">Tipe</th>
                                <th class="px-3 py-2 text-left">Item / Jasa</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="item in order.items" :key="item.id">
                                <td class="px-3 py-2 uppercase text-xs text-gray-500">{{ item.item_type }}</td>
                                <td class="px-3 py-2 font-medium">{{ item.item_name }}</td>
                                <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                                <td class="px-3 py-2 text-right">{{ formatRp(item.price) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ formatRp(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="flex justify-end items-center pt-4 border-t border-gray-200 dark:border-gray-800">
                        <div class="text-lg font-bold">Total: {{ formatRp(order.total) }}</div>
                    </div>
                </div>

                <!-- Riwayat Servis Kendaraan per Plat -->
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden print:hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">
                        Riwayat Servis Kendaraan ({{ order.vehicle_plate }})
                    </div>
                    <div v-if="!vehicleHistory || vehicleHistory.length === 0" class="p-5 text-sm text-gray-500">
                        Ini adalah catatan servis pertama untuk kendaraan {{ order.vehicle_plate }}.
                    </div>
                    <div v-else class="divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-for="h in vehicleHistory" :key="h.id" class="p-4 flex flex-wrap justify-between gap-2 text-sm">
                            <div>
                                <Link :href="route('service-orders.show', h.id)" class="font-bold text-[#435ebe] hover:underline">{{ h.wo_number }}</Link>
                                <span class="text-xs text-gray-500 ml-2">{{ formatDate(h.order_date) }}</span>
                                <span v-if="h.odometer_km" class="text-xs text-gray-500 ml-2">• {{ Number(h.odometer_km).toLocaleString('id-ID') }} km</span>
                                <div class="text-xs text-gray-600 dark:text-gray-300 mt-1">
                                    Mekanik: {{ h.mechanic?.name || '-' }} • {{ (h.items || []).map((x) => x.item_name).join(', ') }}
                                </div>
                            </div>
                            <div class="text-right font-semibold">{{ formatRp(h.total) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
