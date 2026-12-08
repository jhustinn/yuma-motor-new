<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head } from '@inertiajs/vue3';

defineProps({
    dailyHistory: Array,
    avgDaily: Number,
    projectedNext30Days: Number,
});

const formatRp = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Prediksi Penjualan" />
    <AuthenticatedLayout title="Prediksi Penjualan">
        <div class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Rata-rata Penjualan Harian (30 Hari)</div>
                    <div class="mt-2 text-2xl font-bold">{{ formatRp(avgDaily) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Proyeksi 30 Hari Mendatang</div>
                    <div class="mt-2 text-2xl font-bold text-[#435ebe] dark:text-blue-400">{{ formatRp(projectedNext30Days) }}</div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Histori Penjualan Harian</div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-96 overflow-y-auto">
                    <div v-for="d in dailyHistory" :key="d.date" class="px-5 py-2.5 flex justify-between text-sm">
                        <span>{{ formatDate(d.date) }}</span>
                        <span class="font-semibold">{{ formatRp(d.total) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
