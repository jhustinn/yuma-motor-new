<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    mechanics: Array,
    summary: Object,
    filters: Object,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const showModal = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    phone: '',
    specialty: '',
    commission_rate: 10,
    base_salary: 0,
    is_active: true,
    notes: '',
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.commission_rate = 10;
    form.base_salary = 0;
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (m) => {
    editing.value = m;
    form.name = m.name;
    form.phone = m.phone || '';
    form.specialty = m.specialty || '';
    form.commission_rate = Number(m.commission_rate || 0);
    form.base_salary = Number(m.base_salary || 0);
    form.is_active = Boolean(m.is_active);
    form.notes = m.notes || '';
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('mechanics.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('mechanics.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (m) => {
    if (confirm(`Hapus data mekanik "${m.name}"?`)) {
        router.delete(route('mechanics.destroy', m.id));
    }
};

const applyFilter = () => {
    router.get(
        route('mechanics.index'),
        { date_from: dateFrom.value, date_to: dateTo.value },
        { only: ['mechanics', 'summary', 'filters'], preserveState: true, preserveScroll: true, replace: true, showProgress: false }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Mekanik & Komisi" />
    <AuthenticatedLayout title="Mekanik & Komisi">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Master Mekanik &amp; Laporan Komisi</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Kelola data mekanik, produktivitas WO, dan perhitungan komisi jasa otomatis</p>
                </div>
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm" @click="openCreate">
                    + Tambah Mekanik
                </button>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 shrink-0">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Mekanik Aktif</div>
                    <div class="text-xl font-bold text-[#435ebe] mt-1">{{ summary.active_mechanics }} orang</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">WO Selesai (Periode)</div>
                    <div class="text-xl font-bold text-emerald-600 mt-1">{{ summary.total_completed_wo }} unit</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500">Total Omzet Jasa</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.total_service_revenue) }}</div>
                </div>
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-xs opacity-90">Estimasi Total Komisi</div>
                    <div class="text-xl font-bold mt-1">{{ formatRp(summary.total_commission) }}</div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Periode Produktivitas &amp; Komisi</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Tampilkan
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">Mekanik</th>
                                <th class="px-4 py-3 text-center">WO Selesai / Aktif</th>
                                <th class="px-4 py-3 text-right">Omzet Jasa</th>
                                <th class="px-4 py-3 text-center">Komisi %</th>
                                <th class="px-4 py-3 text-right">Estimasi Komisi</th>
                                <th class="px-4 py-3 text-right">Gaji Pokok</th>
                                <th class="px-4 py-3 text-right">Total Terima</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="m in mechanics" :key="m.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ m.name }}</div>
                                    <div class="text-xs text-gray-500">{{ m.specialty || 'Umum' }} • {{ m.phone || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="font-bold text-emerald-600">{{ m.completed_count }}</span>
                                    <span class="text-gray-400"> / </span>
                                    <span class="text-amber-600">{{ m.active_count }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(m.service_revenue) }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold">{{ m.commission_rate }}%</td>
                                <td class="px-4 py-2.5 text-right font-bold text-[#435ebe] dark:text-indigo-400">{{ formatRp(m.estimated_commission) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(m.base_salary) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-emerald-600">{{ formatRp(m.estimated_total_pay) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium" :class="m.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'">
                                        {{ m.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                                    <button type="button" class="text-[#435ebe] dark:text-indigo-400 hover:underline text-xs font-medium" @click="openEdit(m)">Edit</button>
                                    <button type="button" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-medium" @click="remove(m)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!mechanics || mechanics.length === 0">
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">Belum ada data mekanik. Klik <strong>+ Tambah Mekanik</strong> untuk memulai.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-4">{{ editing ? 'Edit Mekanik' : 'Tambah Mekanik' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Nama Mekanik</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">No. HP</label>
                            <input v-model="form.phone" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Spesialisasi</label>
                            <input v-model="form.specialty" type="text" placeholder="Matic / Injeksi / Mesin" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Komisi Jasa (%)</label>
                            <input v-model.number="form.commission_rate" type="number" step="0.5" min="0" max="100" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Gaji Pokok (Rp)</label>
                            <input v-model.number="form.base_salary" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-[#435ebe]" />
                        Mekanik Aktif
                    </label>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
