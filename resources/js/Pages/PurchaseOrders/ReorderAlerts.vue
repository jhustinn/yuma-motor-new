<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ lowStockItems: Array });
</script>

<template>
    <Head title="Reorder Alerts" />
    <AuthenticatedLayout title="Reorder Alerts">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                <h3 class="font-semibold text-sm">Barang di Bawah Minimum Stok ({{ lowStockItems.length }})</h3>
                <Link :href="route('purchase-orders.create')" class="px-3 py-1.5 rounded-lg bg-[#435ebe] text-white text-xs font-medium">
                    + Buat PO
                </Link>
            </div>
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode / Nama</th>
                        <th class="px-4 py-3 text-left">Kategori</th>
                        <th class="px-4 py-3 text-center">Stok Saat Ini</th>
                        <th class="px-4 py-3 text-center">Min. Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr v-for="i in lowStockItems" :key="i.id">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ i.name }}</div>
                            <div class="text-xs text-gray-500">{{ i.code }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ i.category?.name || '-' }}</td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">{{ i.stock }} {{ i.unit }}</span></td>
                        <td class="px-4 py-3 text-center">{{ i.min_stock }} {{ i.unit }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
