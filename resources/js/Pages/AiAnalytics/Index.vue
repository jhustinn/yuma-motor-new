<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    insights: Array,
    topItems: Array,
});

const formatRp = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="AI Business Insights" />
    <AuthenticatedLayout title="Business Insights">
        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div
                    v-for="(ins, idx) in insights"
                    :key="idx"
                    class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm"
                >
                    <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ ins.title }}</div>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ ins.message }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Top 5 Produk Berdasarkan Omzet</div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <div v-for="item in topItems" :key="item.item_name" class="px-5 py-3 flex justify-between text-sm">
                        <span>{{ item.item_name }} ({{ item.qty_sold }} pcs)</span>
                        <span class="font-semibold">{{ formatRp(item.revenue) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
