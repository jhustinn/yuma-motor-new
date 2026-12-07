<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    categories: Array,
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const stockCsvCategory = ref('');
const trxFrom = ref('');
const trxTo = ref('');
const soFrom = ref('');
const soTo = ref('');
const stockJsonCategory = ref('');
const budgetMonth = ref('');
const budgetYear = ref('');

const showImportItems = ref(false);
const showImportServices = ref(false);
const itemsForm = useForm({ file: null });
const servicesForm = useForm({ file: null });

const monthOptions = [
    { value: '', label: 'Semua' },
    ...['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
        .map((m, idx) => ({ value: idx + 1, label: m })),
];

const curYear = new Date().getFullYear();
const yearOptions = [
    { value: '', label: 'Semua' },
    ...[curYear - 2, curYear - 1, curYear, curYear + 1].map((y) => ({ value: y, label: String(y) })),
];

const submitImportItems = () => {
    itemsForm.post(route('export.import-items'), {
        onSuccess: () => {
            showImportItems.value = false;
            itemsForm.reset();
        },
    });
};

const submitImportServices = () => {
    servicesForm.post(route('export.import-services'), {
        onSuccess: () => {
            showImportServices.value = false;
            servicesForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Export/Import Data" />
    <AuthenticatedLayout title="Export/Import Data">
        <div class="space-y-6">
            <!-- Section 1: Export/Import CSV -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-[#435ebe] text-white font-semibold text-sm">
                    Export / Import CSV
                </div>
                <div class="p-5 space-y-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Export dan import data dalam format CSV untuk kemudahan pengelolaan data.</p>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Data Barang -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div>
                                <h4 class="font-semibold text-sm">Data Barang</h4>
                                <p class="text-xs text-gray-500">Export/Import produk</p>
                            </div>
                            <div class="space-y-2">
                                <a :href="route('export.items-csv')" class="block w-full text-center py-2 rounded-lg border border-[#435ebe] text-[#435ebe] hover:bg-[#435ebe]/5 text-xs font-medium">
                                    Export CSV
                                </a>
                                <a :href="route('export.items-template')" class="block w-full text-center py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-medium">
                                    Template CSV
                                </a>
                                <button v-if="isAdmin" type="button" @click="showImportItems = true" class="w-full py-2 rounded-lg border border-emerald-600 text-emerald-600 hover:bg-emerald-50 text-xs font-medium">
                                    Import CSV
                                </button>
                            </div>
                        </div>

                        <!-- Data Jasa -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div>
                                <h4 class="font-semibold text-sm">Data Jasa</h4>
                                <p class="text-xs text-gray-500">Export/Import layanan</p>
                            </div>
                            <div class="space-y-2">
                                <a :href="route('export.services-csv')" class="block w-full text-center py-2 rounded-lg border border-emerald-600 text-emerald-600 hover:bg-emerald-50 text-xs font-medium">
                                    Export CSV
                                </a>
                                <a :href="route('export.services-template')" class="block w-full text-center py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-medium">
                                    Template CSV
                                </a>
                                <button v-if="isAdmin" type="button" @click="showImportServices = true" class="w-full py-2 rounded-lg border border-emerald-600 text-emerald-600 hover:bg-emerald-50 text-xs font-medium">
                                    Import CSV
                                </button>
                            </div>
                        </div>

                        <!-- Laporan Stok -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div>
                                <h4 class="font-semibold text-sm">Laporan Stok</h4>
                                <p class="text-xs text-gray-500">Export laporan stok</p>
                            </div>
                            <SelectInput
                                v-model="stockCsvCategory"
                                size="sm"
                                :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                            />
                            <a
                                :href="route('export.stock-csv', stockCsvCategory ? { category_id: stockCsvCategory } : {})"
                                class="block w-full text-center py-2 rounded-lg border border-amber-500 text-amber-600 hover:bg-amber-50 text-xs font-medium"
                            >
                                Export CSV
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Export Data JSON -->
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">
                    Export Data JSON
                </div>
                <div class="p-5 space-y-5">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Export data ke format JSON untuk backup atau transfer data.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Transaksi JSON -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div class="text-center">
                                <h5 class="font-semibold text-sm">Transaksi</h5>
                                <p class="text-xs text-gray-500">Export data transaksi penjualan</p>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <input v-model="trxFrom" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                                <input v-model="trxTo" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                            </div>
                            <a
                                :href="route('export.transactions-json', { date_from: trxFrom || undefined, date_to: trxTo || undefined })"
                                class="block w-full text-center py-2 rounded-lg bg-[#435ebe] text-white text-xs font-medium"
                            >
                                Export JSON
                            </a>
                        </div>

                        <!-- Service Order JSON -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div class="text-center">
                                <h5 class="font-semibold text-sm">Service Order</h5>
                                <p class="text-xs text-gray-500">Export data service order</p>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <input v-model="soFrom" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                                <input v-model="soTo" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                            </div>
                            <a
                                :href="route('export.service-orders-json', { date_from: soFrom || undefined, date_to: soTo || undefined })"
                                class="block w-full text-center py-2 rounded-lg bg-emerald-600 text-white text-xs font-medium"
                            >
                                Export JSON
                            </a>
                        </div>

                        <!-- Stok Barang JSON -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div class="text-center">
                                <h5 class="font-semibold text-sm">Stok Barang</h5>
                                <p class="text-xs text-gray-500">Export data stok dan pergerakan</p>
                            </div>
                            <SelectInput
                                v-model="stockJsonCategory"
                                size="sm"
                                :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map((c) => ({ value: c.id, label: c.name }))]"
                            />
                            <a
                                :href="route('export.stock-json', stockJsonCategory ? { category_id: stockJsonCategory } : {})"
                                class="block w-full text-center py-2 rounded-lg bg-amber-500 text-white text-xs font-medium"
                            >
                                Export JSON
                            </a>
                        </div>

                        <!-- Budget JSON -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                            <div class="text-center">
                                <h5 class="font-semibold text-sm">Budget</h5>
                                <p class="text-xs text-gray-500">Export data budget dan pengeluaran</p>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <SelectInput v-model="budgetMonth" size="xs" :options="monthOptions" />
                                <SelectInput v-model="budgetYear" size="xs" :options="yearOptions" />
                            </div>
                            <a
                                :href="route('export.budget-json', { month: budgetMonth || undefined, year: budgetYear || undefined })"
                                class="block w-full text-center py-2 rounded-lg bg-sky-600 text-white text-xs font-medium"
                            >
                                Export JSON
                            </a>
                        </div>
                    </div>

                    <!-- Admin Only Full Backup -->
                    <div v-if="isAdmin" class="pt-4 border-t border-gray-200 dark:border-gray-800">
                        <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h5 class="font-semibold text-sm text-rose-600">Full Backup (Admin Only)</h5>
                                <p class="text-xs text-gray-500">Export semua data sistem ke file JSON untuk backup lengkap.</p>
                            </div>
                            <a :href="route('export.full-backup')" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                                Export Full Backup
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Import Items CSV -->
        <div v-if="showImportItems" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-base font-bold mb-3">Import Data Barang (CSV)</h3>
                <form @submit.prevent="submitImportItems" class="space-y-4">
                    <input type="file" accept=".csv,.txt" required @change="itemsForm.file = $event.target.files[0]" class="w-full text-xs" />
                    <div class="flex justify-end gap-2">
                        <button type="button" class="px-4 py-2 rounded-lg border text-xs" @click="showImportItems = false">Batal</button>
                        <button type="submit" :disabled="itemsForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white text-xs font-medium">Upload &amp; Import</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Import Services CSV -->
        <div v-if="showImportServices" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-base font-bold mb-3">Import Data Jasa (CSV)</h3>
                <form @submit.prevent="submitImportServices" class="space-y-4">
                    <input type="file" accept=".csv,.txt" required @change="servicesForm.file = $event.target.files[0]" class="w-full text-xs" />
                    <div class="flex justify-end gap-2">
                        <button type="button" class="px-4 py-2 rounded-lg border text-xs" @click="showImportServices = false">Batal</button>
                        <button type="submit" :disabled="servicesForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white text-xs font-medium">Upload &amp; Import</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
