<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    balances: Object,
    transactions: Array,
    filters: Object,
});

const posType = ref(props.filters.pos_type || '');
watch(posType, (val) => {
    router.get(
        route('cashflow.index'),
        { pos_type: val || undefined },
        { only: ['transactions', 'filters'], preserveState: true, preserveScroll: true, replace: true, showProgress: false }
    );
});

const showModal = ref(false);
const modalTitle = ref('Catat Mutasi Kas POS');
const form = useForm({
    pos_type: 'operasional',
    transaction_type: 'debit',
    amount: 0,
    description: '',
});

const openMutate = (pos = 'operasional', trxType = 'debit', desc = '', title = 'Catat Mutasi Kas POS') => {
    modalTitle.value = title;
    form.pos_type = pos;
    form.transaction_type = trxType;
    form.amount = 0;
    form.description = desc;
    showModal.value = true;
};

const submit = () => {
    form.post(route('cashflow.mutate'), {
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
    <Head title="Cashflow & Pos Keuangan" />
    <AuthenticatedLayout title="Cashflow">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Header + Quick Actions (identik CI3 cashflow/index.php) -->
            <div class="shrink-0 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Aliran Kas &amp; Pos Keuangan</h2>
                    <p class="text-xs text-gray-500">Kelola aliran kas operasional, restok, dan laba bengkel</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="px-3.5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold" @click="openMutate('operasional', 'debit', 'Pembayaran Gaji Mekanik', 'Bayar Gaji')">
                        Bayar Gaji
                    </button>
                    <button type="button" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold" @click="openMutate('laba', 'debit', 'Transfer / Tarik Laba', 'Transfer Laba')">
                        Transfer Laba
                    </button>
                </div>
            </div>

            <!-- 3 POS Balance Cards (identik CI3) -->
            <div class="shrink-0 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-[#435ebe] text-white p-5 rounded-xl shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <div class="text-xs opacity-80 uppercase">POS Operasional</div>
                        <div class="mt-1 text-2xl font-bold">{{ formatRp(balances.operasional) }}</div>
                        <div class="text-xs opacity-75 mt-0.5">Pendapatan jasa &amp; gaji mekanik</div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="px-2.5 py-1 rounded bg-white text-[#435ebe] text-xs font-semibold" @click="posType = 'operasional'">Lihat Riwayat</button>
                        <button type="button" class="px-2.5 py-1 rounded border border-white/60 text-white text-xs" @click="openMutate('operasional', 'debit', 'Pembayaran Gaji Mekanik', 'Bayar Gaji')">Bayar Gaji</button>
                    </div>
                </div>

                <div class="bg-amber-500 text-slate-950 p-5 rounded-xl shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <div class="text-xs opacity-80 uppercase font-semibold">POS Restok</div>
                        <div class="mt-1 text-2xl font-bold">{{ formatRp(balances.restok) }}</div>
                        <div class="text-xs opacity-80 mt-0.5">HPP produk &amp; pembelian stok</div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-semibold" @click="posType = 'restok'">Lihat Riwayat</button>
                        <Link :href="route('inventory.purchase')" class="px-2.5 py-1 rounded border border-slate-900/50 text-slate-950 text-xs font-semibold">Restok</Link>
                    </div>
                </div>

                <div class="bg-emerald-600 text-white p-5 rounded-xl shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <div class="text-xs opacity-80 uppercase">POS Laba &amp; Cadangan</div>
                        <div class="mt-1 text-2xl font-bold">{{ formatRp(balances.laba) }}</div>
                        <div class="text-xs opacity-75 mt-0.5">Margin produk &amp; cadangan</div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="px-2.5 py-1 rounded bg-white text-emerald-700 text-xs font-semibold" @click="posType = 'laba'">Lihat Riwayat</button>
                        <button type="button" class="px-2.5 py-1 rounded border border-white/60 text-white text-xs" @click="openMutate('laba', 'debit', 'Transfer / Tarik Laba', 'Transfer Laba')">Transfer</button>
                    </div>
                </div>
            </div>

            <!-- Filter & Mutate -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="w-48">
                    <SelectInput
                        v-model="posType"
                        :options="[
                            { value: '', label: 'Semua Pos' },
                            { value: 'operasional', label: 'Operasional' },
                            { value: 'restok', label: 'Restok' },
                            { value: 'laba', label: 'Laba' },
                        ]"
                    />
                </div>
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm" @click="openMutate()">
                    + Catat Mutasi Kas
                </button>
            </div>

            <!-- Table -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Tanggal / Keterangan</th>
                            <th class="px-4 py-3 text-left">Pos</th>
                            <th class="px-4 py-3 text-center">Tipe</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3 text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="t in transactions" :key="t.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ t.description || '-' }}</div>
                                <div class="text-xs text-gray-400">{{ formatDateTime(t.created_at) }} • {{ t.user_name || 'Sistem' }}</div>
                            </td>
                            <td class="px-4 py-3 uppercase text-xs font-semibold">{{ t.pos_type }}</td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase"
                                    :class="t.transaction_type === 'credit' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                >
                                    {{ t.transaction_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ formatRp(t.amount) }}</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ formatRp(t.balance_after) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">{{ modalTitle }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Pos Keuangan</label>
                        <SelectInput
                            v-model="form.pos_type"
                            :options="[
                                { value: 'operasional', label: 'Operasional' },
                                { value: 'restok', label: 'Restok' },
                                { value: 'laba', label: 'Laba' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Jenis Mutasi</label>
                        <SelectInput
                            v-model="form.transaction_type"
                            :options="[
                                { value: 'debit', label: 'Debit (Keluar / Gaji / Tarik Laba)' },
                                { value: 'credit', label: 'Credit (Masuk / Tambah Modal)' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nominal</label>
                        <input v-model.number="form.amount" type="number" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Keterangan</label>
                        <input v-model="form.description" type="text" required placeholder="Gaji mekanik / Tarik profit / dll" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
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
