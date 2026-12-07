<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    returns: Array,
    stats: Object,
    warranties: Array,
    transactions: Array,
    filters: Object,
});

const status = ref(props.filters?.status || '');
const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');

const applyFilters = () => {
    router.get(
        route('returns.index'),
        {
            status: status.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const showModal = ref(false);
const form = useForm({
    transaction_id: '',
    refund_method: 'cash',
    notes: '',
});

const submit = () => {
    form.post(route('returns.store'), {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Garansi & Retur" />
    <AuthenticatedLayout title="Garansi & Retur">
        <div class="space-y-5">
            <!-- 6 Stats Cards (identik CI3 returns/index.php) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="bg-[#435ebe] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] opacity-80 uppercase">Total Retur</div>
                    <div class="mt-1 text-xl font-bold">{{ stats?.total_returns || 0 }}</div>
                </div>
                <div class="bg-amber-500 text-slate-950 p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] opacity-80 uppercase font-semibold">Pending</div>
                    <div class="mt-1 text-xl font-bold">{{ stats?.pending_returns || 0 }}</div>
                </div>
                <div class="bg-emerald-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] opacity-80 uppercase">Disetujui</div>
                    <div class="mt-1 text-xl font-bold">{{ stats?.approved_returns || 0 }}</div>
                </div>
                <div class="bg-rose-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] opacity-80 uppercase">Ditolak</div>
                    <div class="mt-1 text-xl font-bold">{{ stats?.rejected_returns || 0 }}</div>
                </div>
                <div class="bg-purple-600 text-white p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] opacity-80 uppercase">Selesai</div>
                    <div class="mt-1 text-xl font-bold">{{ stats?.completed_returns || 0 }}</div>
                </div>
                <div class="bg-[#0f172a] text-white p-4 rounded-xl shadow-sm">
                    <div class="text-[11px] text-slate-400 uppercase">Total Refund</div>
                    <div class="mt-1 text-base font-bold text-blue-400">{{ formatRp(stats?.total_refunded || 0) }}</div>
                </div>
            </div>

            <!-- Filter & Action -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between items-end gap-3">
                <form @submit.prevent="applyFilters" class="flex flex-wrap gap-3 items-end">
                    <div class="w-44">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                        <SelectInput
                            v-model="status"
                            :options="[
                                { value: '', label: 'Semua Status' },
                                { value: 'pending', label: 'Pending' },
                                { value: 'approved', label: 'Disetujui' },
                                { value: 'rejected', label: 'Ditolak' },
                                { value: 'completed', label: 'Selesai' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Dari Tanggal</label>
                        <input v-model="dateFrom" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Sampai Tanggal</label>
                        <input v-model="dateTo" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">Filter</button>
                </form>

                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm" @click="showModal = true">
                    + Proses Retur Transaksi
                </button>
            </div>

            <!-- Lists -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Riwayat Retur</div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-96 overflow-y-auto">
                        <div v-if="returns.length === 0" class="p-5 text-sm text-gray-500">Belum ada data retur.</div>
                        <div v-for="r in returns" :key="r.id" class="px-5 py-3 flex justify-between text-sm">
                            <div>
                                <div class="font-semibold">{{ r.return_number }} ({{ r.reference_number }})</div>
                                <div class="text-xs text-gray-500">{{ r.customer_name }} • {{ r.refund_method }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-rose-600">{{ formatRp(r.total_return) }}</div>
                                <span class="text-[11px] uppercase px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800">{{ r.status }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Daftar Garansi Servis</div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-96 overflow-y-auto">
                        <div v-if="warranties.length === 0" class="p-5 text-sm text-gray-500">Belum ada data garansi.</div>
                        <div v-for="w in warranties" :key="w.id" class="px-5 py-3 flex justify-between text-sm">
                            <div>
                                <div class="font-semibold">{{ w.warranty_number }} ({{ w.wo_number }})</div>
                                <div class="text-xs text-gray-500">{{ w.customer_name }} • {{ w.vehicle_plate }}</div>
                            </div>
                            <div class="text-right text-xs">
                                <div class="font-medium">s/d {{ w.end_date }}</div>
                                <span class="uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">{{ w.status }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">Proses Retur Transaksi</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Pilih Transaksi</label>
                        <SelectInput
                            v-model="form.transaction_id"
                            required
                            :searchable="true"
                            :options="[{ value: '', label: '-- Pilih Invoice --' }, ...transactions.map((t) => ({ value: t.id, label: `${t.invoice_number} - ${t.customer_name || 'Umum'} (${formatRp(t.total)})` }))]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Metode Refund</label>
                        <SelectInput
                            v-model="form.refund_method"
                            :options="[
                                { value: 'cash', label: 'Cash' },
                                { value: 'transfer', label: 'Transfer' },
                                { value: 'store_credit', label: 'Store Credit' },
                                { value: 'piutang', label: 'Potong Piutang' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Proses Retur</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
