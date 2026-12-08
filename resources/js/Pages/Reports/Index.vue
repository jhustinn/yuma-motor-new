<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const mainReports = [
    {
        title: 'Laporan Profit',
        desc: 'Analisis margin keuntungan dari penjualan produk dan jasa secara terpisah.',
        href: 'reports.profit',
        iconBg: 'bg-[#9694ff]',
        icon: 'chart',
    },
    {
        title: 'Laporan Stok',
        desc: 'Distribusi stok berdasarkan kategori pergerakan (Fast/Medium/Slow Moving).',
        href: 'reports.stock',
        iconBg: 'bg-[#57caeb]',
        icon: 'box',
    },
    {
        title: 'Laporan Kategori',
        desc: 'Ringkasan nilai stok dan potensi margin per kategori barang.',
        href: 'reports.category',
        iconBg: 'bg-[#5ddab4]',
        icon: 'tags',
    },
    {
        title: 'Laporan Cashflow',
        desc: 'Riwayat transaksi dan saldo untuk setiap pos keuangan.',
        href: 'reports.cashflow',
        iconBg: 'bg-[#ff7976]',
        icon: 'cash',
    },
    {
        title: 'Laporan Service Order',
        desc: 'Statistik service order, pelanggan, dan jenis kendaraan.',
        href: 'reports.service-order',
        iconBg: 'bg-[#ff9f43]',
        icon: 'tools',
    },
    {
        title: 'Laporan Budget',
        desc: 'Perbandingan budget vs realisasi tahunan per kategori.',
        href: 'reports.budget',
        iconBg: 'bg-[#00cfe8]',
        icon: 'wallet',
    },
];

const receivableReports = [
    {
        title: 'Laporan Aging Piutang',
        desc: 'Analisis umur piutang berdasarkan kategori (0-30, 31-60, 61-90, 90+ hari).',
        href: 'reports.receivables-aging',
        iconBg: 'bg-[#e83e8c]',
        icon: 'clock',
    },
    {
        title: 'Piutang per Customer',
        desc: 'Breakdown piutang berdasarkan customer dengan detail aging.',
        href: 'reports.receivables-customer',
        iconBg: 'bg-[#20c997]',
        icon: 'users',
    },
    {
        title: 'Riwayat Pembayaran',
        desc: 'Riwayat pembayaran cicilan piutang dengan detail metode pembayaran.',
        href: 'reports.receivables-payments',
        iconBg: 'bg-[#6610f2]',
        icon: 'receipt',
    },
];
</script>

<template>
    <Head title="Laporan" />
    <AuthenticatedLayout title="Laporan">
        <div class="h-full overflow-y-auto pr-1 space-y-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Laporan</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Pilih jenis laporan yang ingin dilihat</p>
            </div>

            <!-- Main Reports Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="card in mainReports"
                    :key="card.title"
                    class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm flex flex-col justify-between gap-4 hover:shadow-md transition-shadow"
                >
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white shrink-0" :class="card.iconBg">
                                <svg v-if="card.icon === 'chart'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                                <svg v-else-if="card.icon === 'box'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <svg v-else-if="card.icon === 'tags'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                <svg v-else-if="card.icon === 'cash'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <svg v-else-if="card.icon === 'tools'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <h3 class="font-bold text-base text-gray-900 dark:text-white">{{ card.title }}</h3>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ card.desc }}</p>
                    </div>
                    <div>
                        <Link
                            :href="route(card.href)"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium transition-colors"
                        >
                            <span>Lihat Laporan</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Receivables Reports Section -->
            <div class="space-y-3 pt-2">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#435ebe]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Laporan Piutang
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="card in receivableReports"
                        :key="card.title"
                        class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm flex flex-col justify-between gap-4 hover:shadow-md transition-shadow"
                    >
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white shrink-0" :class="card.iconBg">
                                    <svg v-if="card.icon === 'clock'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <svg v-else-if="card.icon === 'users'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h3 class="font-bold text-base text-gray-900 dark:text-white">{{ card.title }}</h3>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ card.desc }}</p>
                        </div>
                        <div>
                            <Link
                                :href="route(card.href)"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-sm font-medium transition-colors"
                            >
                                <span>Lihat Laporan</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
