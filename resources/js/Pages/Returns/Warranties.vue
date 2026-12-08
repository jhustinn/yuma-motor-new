<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateRange } from '@/utils/dateFormat';
import { Head } from '@inertiajs/vue3';

defineProps({ warranties: Object });
</script>

<template>
    <Head title="Garansi Aktif" />
    <AuthenticatedLayout title="Garansi Aktif">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">No. Garansi / WO</th>
                        <th class="px-4 py-3 text-left">Pelanggan / Plat</th>
                        <th class="px-4 py-3 text-left">Periode</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr v-for="w in warranties.data" :key="w.id">
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ w.warranty_number }}</div>
                            <div class="text-xs text-gray-500">{{ w.wo_number }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ w.customer_name }}</div>
                            <div class="text-xs text-gray-500">{{ w.vehicle_plate }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ formatDateRange(w.start_date, w.end_date) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase bg-emerald-100 text-emerald-700">{{ w.status }}</span>
                        </td>
                    </tr>
                    <tr v-if="!warranties.data?.length">
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada data garansi.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
