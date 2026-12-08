<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head } from '@inertiajs/vue3';

defineProps({ movements: Object });
</script>

<template>
    <Head title="Pergerakan Stok Retur" />
    <AuthenticatedLayout title="Pergerakan Stok Retur">
        <div class="flex flex-col flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
            <div class="flex-1 min-h-0 overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-500 dark:text-gray-300 shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Barang</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-left">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="m in movements.data" :key="m.id">
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ formatDateTime(m.created_at) }}</td>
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
            <Pagination :pagination="movements" :only="['movements']" />
        </div>
    </AuthenticatedLayout>
</template>
