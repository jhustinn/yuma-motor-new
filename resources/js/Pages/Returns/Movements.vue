<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ movements: Object });
</script>

<template>
    <Head title="Pergerakan Stok Retur" />
    <AuthenticatedLayout title="Pergerakan Stok Retur">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Barang</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr v-for="m in movements.data" :key="m.id">
                        <td class="px-4 py-3 text-xs text-gray-500">{{ m.created_at }}</td>
                        <td class="px-4 py-3 font-medium">{{ m.item_code }} - {{ m.item_name }}</td>
                        <td class="px-4 py-3 text-center font-semibold">+{{ m.quantity }} {{ m.unit }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ m.notes || '-' }}</td>
                    </tr>
                    <tr v-if="!movements.data?.length">
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada pergerakan stok retur.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
