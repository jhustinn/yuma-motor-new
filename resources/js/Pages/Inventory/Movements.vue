<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    movements: Object,
    items: Array,
    filters: Object,
});

const movementType = ref(props.filters.movement_type || '');
const itemId = ref(props.filters.item_id || '');
const tableLoading = ref(false);

watch([movementType, itemId], () => {
    router.get(
        route('inventory.movements'),
        { movement_type: movementType.value || undefined, item_id: itemId.value || undefined },
        {
            only: ['movements', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
});
</script>

<template>
    <Head title="Laporan Pergerakan Stok" />
    <AuthenticatedLayout title="Laporan Pergerakan Stok">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 flex flex-wrap gap-3">
                <div class="w-48">
                    <SelectInput
                        v-model="movementType"
                        :options="[
                            { value: '', label: 'Semua Tipe' },
                            { value: 'in', label: 'Masuk (In)' },
                            { value: 'out', label: 'Keluar (Out)' },
                            { value: 'adjustment', label: 'Opname (Adjustment)' },
                        ]"
                    />
                </div>
                <div class="w-64">
                    <SelectInput
                        v-model="itemId"
                        :searchable="true"
                        :options="[{ value: '', label: 'Semua Barang' }, ...items.map((i) => ({ value: i.id, label: `${i.code} - ${i.name}` }))]"
                    />
                </div>
            </div>

            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-500 dark:text-gray-300 shadow-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Barang</th>
                                <th class="px-4 py-3 text-center">Tipe</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-center">Stok Sebelum → Sesudah</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="m in movements.data" :key="m.id">
                                <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ formatDateTime(m.created_at) }}</td>
                                <td class="px-4 py-3 font-medium">{{ m.item?.name }}</td>
                                <td class="px-4 py-3 text-center uppercase text-xs font-semibold">{{ m.movement_type }}</td>
                                <td class="px-4 py-3 text-center font-semibold">{{ m.quantity }}</td>
                                <td class="px-4 py-3 text-center text-xs">{{ m.quantity_before }} → {{ m.quantity_after }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ m.notes || m.reference_type || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    :pagination="movements"
                    :only="['movements', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
