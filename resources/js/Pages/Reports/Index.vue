<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    filters: Object,
    summary: Object,
    stockValuation: Object,
    piutangAging: Array,
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);

const applyFilter = () => {
    router.get(route('reports.index'), { date_from: dateFrom.value, date_to: dateTo.value }, { preserveState: true });
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const reportCards = [
    { title: 'Laporan Profit', desc: 'Analisis margin keuntungan dari penjualan produk dan jasa.', href: 'reports.index', color: 'border-l-[#435ebe]' },
    { title: 'Laporan Stok', desc: 'Distribusi stok berdasarkan pergerakan (Fast/Medium/Slow).', href: 'items.index', color: 'border-l-sky-500' },
    { title: 'Laporan Kategori', desc: 'Ringkasan nilai stok dan potensi margin per kategori.', href: 'categories.index', color: 'border-l-emerald-500' },
    { title: 'Laporan Cashflow', desc: 'Riwayat transaksi dan saldo untuk setiap pos keuangan.', href: 'cashflow.index', color: 'border-l-rose-500' },
    { title: 'Laporan Service Order', desc: 'Rekapitulasi work order servis bengkel dan statusnya.', href: 'service-orders.index', color: 'border-l-amber-500' },
    { title: 'Laporan Budget', desc: 'Perbandingan anggaran bulanan dan realisasi pengeluaran.', href: 'budgets.index', color: 'border-l-indigo-500' },
    { title: 'Laporan Aging Piutang', desc: 'Analisis umur piutang pelanggan (Current s/d >90 hari).', href: 'receivables.index', color: 'border-l-orange-500' },
    { title: 'Laporan Pergerakan Stok', desc: 'Histori lengkap barang masuk, keluar, dan stock opname.', href: 'inventory.movements', color: 'border-l-teal-500' },
    { title: 'Export / Import Data', desc: 'Unduh laporan CSV/JSON atau backup seluruh data sistem.', href: 'export.index', color: 'border-l-purple-500' },
];
</script>

<template>
    <Head title="Semua Laporan" />
    <AuthenticatedLayout title="Semua Laporan">
        <div class="space-y-6">
            <!-- Filter Periode -->
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap items-center gap-3">
                <input v-model="dateFrom" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                <span class="text-gray-500 text-sm">s/d</span>
                <input v-model="dateTo" type="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm" @click="applyFilter">
                    Tampilkan
                </button>
            </div>

            <!-- Ringkasan Keuangan Periode -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Total Omzet (POS + WO)</div>
                    <div class="mt-2 text-xl font-bold text-gray-900 dark:text-white">{{ formatRp(summary.gross_revenue) }}</div>
                    <div class="text-xs text-gray-500 mt-1">POS: {{ summary.pos_count }} • WO: {{ summary.so_count }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Laba Kotor (Estimasi)</div>
                    <div class="mt-2 text-xl font-bold text-emerald-600">{{ formatRp(summary.gross_profit) }}</div>
                    <div class="text-xs text-gray-500 mt-1">HPP POS: {{ formatRp(summary.total_hpp) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                    <div class="text-xs text-gray-500 uppercase">Total Pengeluaran</div>
                    <div class="mt-2 text-xl font-bold text-rose-600">{{ formatRp(summary.total_expenses) }}</div>
                </div>
                <div class="bg-[#0f172a] text-white p-5 rounded-xl border border-slate-800 shadow-sm">
                    <div class="text-xs text-slate-400 uppercase">Laba Bersih Periode</div>
                    <div class="mt-2 text-xl font-bold text-blue-400">{{ formatRp(summary.net_profit) }}</div>
                </div>
            </div>

            <!-- Report Hub Cards (identik CI3 reports/index.php) -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="card in reportCards"
                    :key="card.title"
                    class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 border-l-4 p-5 shadow-sm flex flex-col justify-between gap-4"
                    :class="card.color"
                >
                    <div>
                        <h3 class="font-semibold text-sm text-gray-900 dark:text-white">{{ card.title }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ card.desc }}</p>
                    </div>
                    <div>
                        <Link :href="route(card.href)" class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-medium">
                            Lihat Laporan →
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Valuasi Stok & Piutang -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-3">
                    <h3 class="font-semibold text-sm">Valuasi Aset Stok Saat Ini</h3>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Total Unit Stok</span>
                        <span class="font-semibold">{{ stockValuation.total_qty }} pcs</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Nilai Modal (HPP)</span>
                        <span class="font-semibold">{{ formatRp(stockValuation.hpp_value) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Potensi Nilai Jual Ecer</span>
                        <span class="font-bold text-emerald-600">{{ formatRp(stockValuation.retail_value) }}</span>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-semibold text-sm">Piutang Belum Lunas</div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-64 overflow-y-auto">
                        <div v-if="piutangAging.length === 0" class="p-5 text-sm text-gray-500">Tidak ada piutang aktif.</div>
                        <div v-for="p in piutangAging" :key="p.id" class="px-5 py-3 flex justify-between text-sm">
                            <div>
                                <div class="font-medium">{{ p.customer_name }}</div>
                                <div class="text-xs text-gray-500">{{ p.invoice_number }} • Jatuh tempo: {{ p.due_date }}</div>
                            </div>
                            <div class="font-semibold text-rose-600">{{ formatRp(p.remaining_amount) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
