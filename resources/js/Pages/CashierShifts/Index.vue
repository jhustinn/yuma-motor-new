<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    activeShift: Object,
    liveSummary: Object,
    shifts: Object,
    filters: Object,
});

const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const showOpenModal = ref(false);
const showCloseModal = ref(false);

const openForm = useForm({
    opening_cash: 0,
    notes: '',
});

const closeForm = useForm({
    actual_cash: props.liveSummary?.expected_cash || 0,
    notes: '',
});

const openCloseModal = () => {
    closeForm.actual_cash = Number(props.liveSummary?.expected_cash || 0);
    closeForm.notes = '';
    showCloseModal.value = true;
};

const cashDifference = computed(() => Number(closeForm.actual_cash || 0) - Number(props.liveSummary?.expected_cash || 0));

const submitOpen = () => {
    openForm.post(route('cashier-shifts.open'), {
        onSuccess: () => {
            showOpenModal.value = false;
            openForm.reset();
        },
    });
};

const submitClose = () => {
    if (!props.activeShift) return;
    closeForm.post(route('cashier-shifts.close', props.activeShift.id), {
        onSuccess: () => (showCloseModal.value = false),
    });
};

const applyFilter = () => {
    router.get(
        route('cashier-shifts.index'),
        { date_from: dateFrom.value, date_to: dateTo.value },
        { only: ['shifts', 'filters'], preserveState: true, preserveScroll: true, replace: true, showProgress: false }
    );
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Shift Kasir & Tutup Kas" />
    <AuthenticatedLayout title="Shift Kasir & Tutup Kas">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Shift Kasir &amp; Rekonsiliasi Kas</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Buka shift, pantau kas laci berjalan, dan audit selisih tutup kasir</p>
                </div>
                <button
                    v-if="!activeShift"
                    type="button"
                    class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm"
                    @click="showOpenModal = true"
                >
                    + Buka Shift Kasir
                </button>
                <button
                    v-else
                    type="button"
                    class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm"
                    @click="openCloseModal"
                >
                    Tutup Shift ({{ activeShift.shift_number }})
                </button>
            </div>

            <!-- Active Shift Banner -->
            <div v-if="activeShift" class="bg-white dark:bg-gray-900 rounded-xl border-2 border-emerald-500/60 p-4 shadow-sm shrink-0 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse" />
                        <span class="font-bold text-sm text-gray-900 dark:text-white">Shift Aktif: {{ activeShift.shift_number }}</span>
                        <span class="text-xs text-gray-500">Kasir: {{ activeShift.user?.name }} • Dibuka: {{ formatDateTime(activeShift.opened_at) }}</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                        <div class="text-xs text-gray-500">Modal Awal Laci</div>
                        <div class="text-base font-bold mt-0.5">{{ formatRp(liveSummary?.opening_cash) }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                        <div class="text-xs text-gray-500">Penerimaan Tunai Shift</div>
                        <div class="text-base font-bold text-emerald-600 mt-0.5">+{{ formatRp(liveSummary?.cash_in) }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-indigo-50 dark:bg-indigo-950/60">
                        <div class="text-xs text-[#435ebe] dark:text-indigo-300 font-medium">Estimasi Tunai di Laci</div>
                        <div class="text-base font-bold text-[#435ebe] dark:text-indigo-200 mt-0.5">{{ formatRp(liveSummary?.expected_cash) }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-sky-50 dark:bg-sky-950/50">
                        <div class="text-xs text-sky-700 dark:text-sky-300 font-medium">Penerimaan Transfer / QRIS</div>
                        <div class="text-base font-bold text-sky-700 dark:text-sky-200 mt-0.5">{{ formatRp(liveSummary?.expected_transfer) }}</div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm shrink-0">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Rentang Tanggal</label>
                        <DatePicker range v-model:from="dateFrom" v-model:to="dateTo" @change="applyFilter" />
                    </div>
                    <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium" @click="applyFilter">
                        Filter
                    </button>
                </div>
            </div>

            <!-- Shifts Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left">No. Shift / Kasir</th>
                                <th class="px-4 py-3 text-left">Waktu Buka &amp; Tutup</th>
                                <th class="px-4 py-3 text-right">Modal Awal</th>
                                <th class="px-4 py-3 text-right">Ekspektasi Kas</th>
                                <th class="px-4 py-3 text-right">Kas Fisik</th>
                                <th class="px-4 py-3 text-right">Selisih</th>
                                <th class="px-4 py-3 text-right">Transfer/QRIS</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="s in shifts.data" :key="s.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-2.5">
                                    <div class="font-mono font-bold text-[#435ebe] dark:text-indigo-400">{{ s.shift_number }}</div>
                                    <div class="text-xs text-gray-500">{{ s.user?.name || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-600 dark:text-gray-300">
                                    <div>Buka: {{ formatDateTime(s.opened_at) }}</div>
                                    <div v-if="s.closed_at" class="text-gray-400">Tutup: {{ formatDateTime(s.closed_at) }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(s.opening_cash) }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ formatRp(s.expected_cash) }}</td>
                                <td class="px-4 py-2.5 text-right font-medium">{{ s.actual_cash !== null ? formatRp(s.actual_cash) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-bold">
                                    <span
                                        v-if="s.status === 'closed'"
                                        :class="Number(s.cash_difference) === 0 ? 'text-emerald-600' : Number(s.cash_difference) > 0 ? 'text-sky-600' : 'text-rose-600'"
                                    >
                                        {{ Number(s.cash_difference) > 0 ? '+' : '' }}{{ formatRp(s.cash_difference) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ formatRp(s.expected_transfer) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase"
                                        :class="s.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                                    >
                                        {{ s.status === 'open' ? 'Aktif' : 'Tutup' }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!shifts.data?.length">
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">Belum ada riwayat shift kasir.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Buka Shift -->
        <div v-if="showOpenModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-4">Buka Shift Kasir</h3>
                <form @submit.prevent="submitOpen" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Modal Awal Laci (Rp)</label>
                        <input v-model.number="openForm.opening_cash" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Catatan (Opsional)</label>
                        <textarea v-model="openForm.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showOpenModal = false">Batal</button>
                        <button type="submit" :disabled="openForm.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm">
                            Buka Shift
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tutup Shift -->
        <div v-if="showCloseModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold mb-1">Tutup Shift &amp; Hitung Kas</h3>
                <p class="text-xs text-gray-500 mb-4">{{ activeShift?.shift_number }}</p>
                <form @submit.prevent="submitClose" class="space-y-4">
                    <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 text-xs space-y-1">
                        <div class="flex justify-between"><span>Modal Awal:</span><span class="font-semibold">{{ formatRp(liveSummary?.opening_cash) }}</span></div>
                        <div class="flex justify-between"><span>Tunai Masuk:</span><span class="font-semibold text-emerald-600">+{{ formatRp(liveSummary?.cash_in) }}</span></div>
                        <div class="flex justify-between pt-1 border-t border-gray-200 dark:border-gray-700 font-bold text-sm">
                            <span>Ekspektasi Kas di Laci:</span>
                            <span class="text-[#435ebe]">{{ formatRp(liveSummary?.expected_cash) }}</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Uang Fisik Dihitung di Laci (Rp)</label>
                        <input v-model.number="closeForm.actual_cash" type="number" min="0" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right font-bold" />
                    </div>
                    <div
                        class="p-3 rounded-lg text-xs flex justify-between items-center font-bold"
                        :class="cashDifference === 0 ? 'bg-emerald-50 text-emerald-700' : cashDifference > 0 ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700'"
                    >
                        <span>Selisih Kas:</span>
                        <span>{{ cashDifference === 0 ? 'PAS (Rp 0)' : (cashDifference > 0 ? 'LEBIH +' : 'KURANG ') + formatRp(cashDifference) }}</span>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Catatan Tutup Shift</label>
                        <textarea v-model="closeForm.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm" @click="showCloseModal = false">Batal</button>
                        <button type="submit" :disabled="closeForm.processing" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-sm">
                            Konfirmasi Tutup Shift
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
