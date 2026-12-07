<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    movements: Object,
    items: Array,
    filters: Object,
});

const movementType = ref(props.filters.movement_type || '');
const itemId = ref(props.filters.item_id || '');

watch([movementType, itemId], () => {
    router.get(
        route('inventory.movements'),
        { movement_type: movementType.value || undefined, item_id: itemId.value || undefined },
        { preserveState: true, replace: true }
    );
});
</script>

<template>
    <Head title="Laporan Pergerakan Stok" />
    <AuthenticatedLayout title="Laporan Pergerakan Stok">
        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 flex flex-wrap gap-3">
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

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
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
                            <td class="px-4 py-3 text-xs text-gray-500">{{ m.created_at }}</td>
                            <td class="px-4 py-3 font-medium">{{ m.item?.name }}</td>
                            <td class="px-4 py-3 text-center uppercase text-xs font-semibold">{{ m.movement_type }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ m.quantity }}</td>
                            <td class="px-4 py-3 text-center text-xs">{{ m.quantity_before }} → {{ m.quantity_after }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ m.notes || m.reference_type || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="movements.links?.length > 3" class="flex justify-end gap-1">
                <Link
                    v-for="(link, idx) in movements.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs border border-gray-200 dark:border-gray-700"
                    :class="[link.active ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'bg-white dark:bg-gray-900', !link.url && 'opacity-40 pointer-events-none']"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
