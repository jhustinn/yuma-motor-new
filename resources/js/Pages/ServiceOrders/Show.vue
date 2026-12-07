<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ order: Object });

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head :title="`WO ${order.wo_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('service-orders.index')" class="text-sm text-slate-500 hover:text-slate-800">← Kembali</Link>
                <h2 class="text-lg font-semibold text-slate-800">Work Order {{ order.wo_number }}</h2>
            </div>
        </template>

        <div class="max-w-3xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
            <div class="flex justify-between border-b pb-4 text-sm">
                <div>
                    <div class="text-xl font-bold text-slate-900">{{ order.wo_number }}</div>
                    <div class="text-slate-500">Tanggal: {{ order.order_date }}</div>
                    <div class="text-slate-500">Status: <span class="font-semibold uppercase">{{ order.status }}</span></div>
                </div>
                <div class="text-right">
                    <div class="font-semibold text-slate-900">{{ order.customer_name }}</div>
                    <div class="text-slate-500">{{ order.vehicle_plate }} {{ order.vehicle_type ? `• ${order.vehicle_type}` : '' }}</div>
                    <div class="text-xs uppercase mt-1">{{ order.payment_status }} ({{ order.payment_method }})</div>
                </div>
            </div>

            <div v-if="order.keluhan" class="bg-slate-50 p-3 rounded-lg text-sm">
                <span class="font-semibold">Keluhan:</span> {{ order.keluhan }}
            </div>

            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Tipe</th>
                        <th class="px-3 py-2 text-left">Item / Jasa</th>
                        <th class="px-3 py-2 text-center">Qty</th>
                        <th class="px-3 py-2 text-right">Harga</th>
                        <th class="px-3 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in order.items" :key="item.id">
                        <td class="px-3 py-2 uppercase text-xs text-slate-500">{{ item.item_type }}</td>
                        <td class="px-3 py-2 font-medium">{{ item.item_name }}</td>
                        <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                        <td class="px-3 py-2 text-right">{{ formatRp(item.price) }}</td>
                        <td class="px-3 py-2 text-right font-semibold">{{ formatRp(item.subtotal) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="flex justify-between items-center pt-4 border-t">
                <button type="button" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold print:hidden" onclick="window.print()">
                    Cetak Work Order
                </button>
                <div class="text-lg font-bold">Total: {{ formatRp(order.total) }}</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
