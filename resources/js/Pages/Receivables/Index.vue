<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    receivables: Object,
    summary: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const tableLoading = ref(false);
let timer = null;
watch([search, status], () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('receivables.index'),
            { search: search.value || undefined, status: status.value || undefined },
            {
                only: ['receivables', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                showProgress: false,
                onStart: () => (tableLoading.value = true),
                onFinish: () => (tableLoading.value = false),
            }
        );
    }, 250);
});

const showModal = ref(false);
const selected = ref(null);
const form = useForm({
    payment_date: new Date().toISOString().slice(0, 10),
    payment_amount: 0,
    payment_method: 'cash',
    notes: '',
});

const openPayment = (piutang) => {
    selected.value = piutang;
    form.payment_date = new Date().toISOString().slice(0, 10);
    form.payment_amount = piutang.remaining_amount;
    form.payment_method = 'cash';
    form.notes = '';
    showModal.value = true;
};

const submit = () => {
    form.post(route('receivables.payment', selected.value.id), {
        onSuccess: () => (showModal.value = false),
    });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const sendWaReminder = (p) => {
    const rawPhone = (p.customer?.phone || '').replace(/[^0-9]/g, '');
    const phone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;
    const msg = `Halo ${p.customer?.name || 'Pelanggan'},\nPengingat tagihan piutang *Yuma Motor*:\nNo. Invoice: *${p.invoice_number}*\nJatuh Tempo: ${formatDate(p.due_date)}\nSisa Tagihan: *${formatRp(p.remaining_amount)}*\n\nMohon konfirmasinya jika sudah melakukan pembayaran. Terima kasih!`;
    window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
};

const agingMeta = [
    { key: 'Current', label: 'Current (0-30)', cls: 'text-emerald-600' },
    { key: '1-30 days', label: '1-30 Hari', cls: 'text-sky-600' },
    { key: '31-60 days', label: '31-60 Hari', cls: 'text-amber-600' },
    { key: '61-90 days', label: '61-90 Hari', cls: 'text-orange-600' },
    { key: 'Over 90 days', label: '> 90 Hari', cls: 'text-rose-600' },
];
</script>

<template>
    <Head title="Piutang Pelanggan" />
    <AuthenticatedLayout title="Piutang Pelanggan">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- 4 Summary Cards + Aging (identik CI3) -->
            <div class="shrink-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Total Piutang</div>
                    <div class="mt-1 text-xl font-bold text-[#435ebe] dark:text-blue-400">{{ formatRp(summary.total_unpaid) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Jumlah Piutang</div>
                    <div class="mt-1 text-xl font-bold">{{ summary.active_count }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-rose-200 dark:border-rose-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Jatuh Tempo</div>
                    <div class="mt-1 text-xl font-bold text-rose-600">{{ summary.overdue_count }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Current (Lancar)</div>
                    <div class="mt-1 text-xl font-bold text-emerald-600">{{ formatRp(summary.aging?.Current?.total_amount || 0) }}</div>
                </div>
            </div>

            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                <div v-for="m in agingMeta" :key="m.key" class="p-2 rounded-lg bg-gray-50 dark:bg-gray-800/50">
                    <div class="text-[11px] text-gray-500">{{ m.label }}</div>
                    <div class="text-sm font-bold mt-0.5" :class="m.cls">{{ formatRp(summary.aging?.[m.key]?.total_amount || 0) }}</div>
                    <div class="text-[11px] text-gray-400">{{ summary.aging?.[m.key]?.count || 0 }} tagihan</div>
                </div>
            </div>

            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap gap-3">
                <input v-model="search" type="text" placeholder="Cari invoice / nama pelanggan..." class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm w-full sm:w-64" />
                <div class="w-44">
                    <SelectInput
                        v-model="status"
                        :options="[
                            { value: '', label: 'Semua Status' },
                            { value: 'belum_lunas', label: 'Belum Lunas' },
                            { value: 'overdue', label: 'Overdue' },
                            { value: 'lunas', label: 'Lunas' },
                        ]"
                    />
                </div>
            </div>

            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Invoice / Pelanggan</th>
                            <th class="px-4 py-3 text-left">Jatuh Tempo</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Terbayar</th>
                            <th class="px-4 py-3 text-right">Sisa</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="p in receivables.data" :key="p.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold">{{ p.invoice_number }}</div>
                                <div class="text-xs text-gray-500">{{ p.customer?.name }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ formatDate(p.due_date) }}</td>
                            <td class="px-4 py-3 text-right">{{ formatRp(p.total_amount) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-600">{{ formatRp(p.paid_amount) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ formatRp(p.remaining_amount) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase"
                                    :class="p.status === 'lunas' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                >
                                    {{ p.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap space-x-1.5">
                                <button
                                    v-if="p.status !== 'lunas'"
                                    type="button"
                                    class="px-3 py-1 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-xs"
                                    @click="openPayment(p)"
                                >
                                    Bayar
                                </button>
                                <button
                                    v-if="p.status !== 'lunas'"
                                    type="button"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs"
                                    @click="sendWaReminder(p)"
                                >
                                    WA Tagih
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>

                <Pagination
                    :pagination="receivables"
                    :only="['receivables', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-1">Catat Pembayaran Piutang</h3>
                <p class="text-xs text-gray-500 mb-4">{{ selected?.invoice_number }} • Sisa: {{ formatRp(selected?.remaining_amount) }}</p>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Bayar</label>
                        <DatePicker v-model="form.payment_date" :clearable="false" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Jumlah Bayar</label>
                        <input v-model.number="form.payment_amount" type="number" min="1" :max="selected?.remaining_amount" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Metode</label>
                        <SelectInput
                            v-model="form.payment_method"
                            :options="[
                                { value: 'cash', label: 'Cash' },
                                { value: 'transfer', label: 'Transfer' },
                            ]"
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
