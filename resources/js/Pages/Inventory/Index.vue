<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    items: Array,
    movements: Array,
    stockSummary: Object,
    suppliers: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
let timer = null;
watch(search, (val) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('inventory.index'),
            { search: val || undefined },
            { only: ['items', 'filters'], preserveState: true, preserveScroll: true, replace: true, showProgress: false }
        );
    }, 250);
});

const showModal = ref(false);
const form = useForm({
    item_id: '',
    movement_type: 'in',
    quantity: 1,
    supplier_id: '',
    cost: '',
    notes: '',
});

const openAdjust = (item, type) => {
    form.item_id = item.id;
    form.movement_type = type;
    form.quantity = type === 'adjustment' ? item.stock : 1;
    form.supplier_id = '';
    form.cost = '';
    form.notes = '';
    showModal.value = true;
};

const submit = () => {
    form.post(route('inventory.adjust'), {
        onSuccess: () => (showModal.value = false),
    });
};
</script>

<template>
    <Head title="Dashboard Stok" />
    <AuthenticatedLayout title="Dashboard Stok">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- 4 Summary Cards (identik CI3) -->
            <div class="shrink-0 grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Total Item</div>
                    <div class="mt-1 text-2xl font-bold text-[#435ebe] dark:text-blue-400">{{ stockSummary?.total_items || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Ada Stok</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-600">{{ stockSummary?.items_in_stock || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Stok Menipis</div>
                    <div class="mt-1 text-2xl font-bold text-amber-600">{{ stockSummary?.items_low_stock || 0 }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Stok Habis</div>
                    <div class="mt-1 text-2xl font-bold text-rose-600">{{ stockSummary?.items_out_of_stock || 0 }}</div>
                </div>
            </div>

            <!-- Quick Actions (identik CI3) -->
            <div class="shrink-0 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <Link :href="route('inventory.movements')" class="px-4 py-2.5 rounded-xl bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold text-center">
                    Laporan Pergerakan Stok
                </Link>
                <Link :href="route('inventory.adjustment')" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold text-center">
                    Penyesuaian Stok
                </Link>
                <Link :href="route('inventory.opname')" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold text-center">
                    Stock Opname
                </Link>
                <Link :href="route('items.index')" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold text-center">
                    Kelola Barang
                </Link>
            </div>

            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-7 flex flex-col min-h-0 space-y-3">
                    <div class="shrink-0 bg-white dark:bg-gray-900 p-3 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                        <input v-model="search" type="text" placeholder="Cari barang..." class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm w-full sm:w-72" />
                    </div>

                    <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                            <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                                <tr>
                                    <th class="px-4 py-3 text-left">Barang</th>
                                    <th class="px-4 py-3 text-center">Stok</th>
                                    <th class="px-4 py-3 text-right">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ item.name }}</div>
                                        <div class="text-xs text-gray-500">{{ item.code }} • Min: {{ item.min_stock }} {{ item.unit }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                            :class="item.stock <= item.min_stock ? 'bg-rose-100 text-rose-700' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                                        >
                                            {{ item.stock }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap text-xs">
                                        <button type="button" class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-semibold" @click="openAdjust(item, 'in')">+ Masuk</button>
                                        <button type="button" class="px-2.5 py-1 rounded bg-rose-100 text-rose-800 font-semibold" @click="openAdjust(item, 'out')">- Keluar</button>
                                        <button type="button" class="px-2.5 py-1 rounded bg-gray-100 text-gray-800 font-semibold" @click="openAdjust(item, 'adjustment')">Opname</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="lg:col-span-5 flex flex-col min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="shrink-0 px-4 py-3 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">30 Mutasi Terakhir</div>
                    <div class="flex-1 min-h-0 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                        <div v-for="m in movements" :key="m.id" class="px-4 py-3 text-xs flex justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ m.item?.name }}</div>
                                <div class="text-gray-500">{{ m.notes || m.reference_type || '-' }}</div>
                                <div class="text-gray-400">{{ formatDateTime(m.created_at) }}</div>
                            </div>
                            <div class="text-right whitespace-nowrap">
                                <span
                                    class="px-2 py-0.5 rounded-full font-semibold uppercase"
                                    :class="m.movement_type === 'in' ? 'bg-emerald-100 text-emerald-700' : m.movement_type === 'out' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'"
                                >
                                    {{ m.movement_type }} ({{ m.quantity }})
                                </span>
                                <div class="text-gray-500 mt-1">{{ m.quantity_before }} → {{ m.quantity_after }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">
                    {{ form.movement_type === 'in' ? 'Stok Masuk' : form.movement_type === 'out' ? 'Stok Keluar' : 'Stock Opname' }}
                </h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">
                            {{ form.movement_type === 'adjustment' ? 'Stok Fisik Aktual' : 'Jumlah' }}
                        </label>
                        <input v-model.number="form.quantity" type="number" :min="form.movement_type === 'adjustment' ? 0 : 1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div v-if="form.movement_type === 'in'">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Supplier (Opsional)</label>
                        <SelectInput
                            v-model="form.supplier_id"
                            :options="[{ value: '', label: '-- Pilih Supplier --' }, ...suppliers.map((s) => ({ value: s.id, label: s.name }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
