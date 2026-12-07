<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ transaction: Object });

const printInvoice = () => window.print();
const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head :title="`Invoice ${transaction.invoice_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('transactions.index')" class="text-sm text-slate-500 hover:text-slate-800">← Kembali</Link>
                <h2 class="text-lg font-semibold text-slate-800">Invoice {{ transaction.invoice_number }}</h2>
            </div>
        </template>

        <div class="max-w-3xl mx-auto bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-6">
            <div class="flex justify-between items-start border-b pb-4">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Yuma Motor</h3>
                    <p class="text-xs text-slate-500">Invoice: {{ transaction.invoice_number }}</p>
                    <p class="text-xs text-slate-500">Tanggal: {{ transaction.transaction_date }}</p>
                </div>
                <div class="text-right text-sm">
                    <div class="font-semibold">{{ transaction.customer_name || 'Umum' }}</div>
                    <div class="text-xs text-slate-500">{{ transaction.vehicle_info || '-' }}</div>
                    <div class="text-xs uppercase mt-1">{{ transaction.payment_status }} ({{ transaction.payment_method }})</div>
                </div>
            </div>

            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Item / Jasa</th>
                        <th class="px-3 py-2 text-center">Qty</th>
                        <th class="px-3 py-2 text-right">Harga</th>
                        <th class="px-3 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in transaction.items" :key="item.id">
                        <td class="px-3 py-2">
                            <div class="font-medium">{{ item.item_name }}</div>
                            <div class="text-xs text-slate-400">{{ item.item_code }}</div>
                        </td>
                        <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                        <td class="px-3 py-2 text-right">{{ formatRp(item.price) }}</td>
                        <td class="px-3 py-2 text-right font-semibold">{{ formatRp(item.subtotal) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="border-t pt-4 space-y-1 text-sm max-w-xs ml-auto">
                <div class="flex justify-between">
                    <span class="text-slate-600">Subtotal</span>
                    <span>{{ formatRp(transaction.subtotal || transaction.total) }}</span>
                </div>
                <div v-if="transaction.discount_amount > 0" class="flex justify-between text-rose-600">
                    <span>Diskon</span>
                    <span>-{{ formatRp(transaction.discount_amount) }}</span>
                </div>
                <div class="flex justify-between font-bold text-base pt-2 border-t">
                    <span>Total</span>
                    <span>{{ formatRp(transaction.total) }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Dibayar</span>
                    <span>{{ formatRp(transaction.payment_amount) }}</span>
                </div>
                <div v-if="transaction.payment_change > 0" class="flex justify-between text-emerald-700">
                    <span>Kembalian</span>
                    <span>{{ formatRp(transaction.payment_change) }}</span>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t print:hidden">
                <button type="button" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold" @click="printInvoice">
                    Cetak Invoice
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
