<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { useNotifications } from '@/composables/useNotifications';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    notifications: Object,
    unreadCount: Number,
    filters: Object,
});

const {
    wsStatus,
    soundEnabled,
    desktopPermission,
    toggleSound,
    requestDesktopPermission,
    sendTestNotification,
    markRead,
    markAllRead,
} = useNotifications();

const category = ref(props.filters?.category || '');
const type = ref(props.filters?.type || '');
const status = ref(props.filters?.status || '');
const search = ref(props.filters?.search || '');
const testing = ref(false);
const tableLoading = ref(false);

const columns = [
    { key: 'status', label: 'Status', align: 'center', width: '90px' },
    { key: 'category', label: 'Kategori', width: '110px' },
    { key: 'title', label: 'Judul & Pesan' },
    { key: 'created_at', label: 'Waktu', width: '190px' },
    { key: 'actions', label: 'Aksi', align: 'right', width: '160px', sortable: false },
];

const applyFilters = () => {
    router.get(
        route('notifications.index'),
        {
            category: category.value || undefined,
            type: type.value || undefined,
            status: status.value || undefined,
            search: search.value.trim() || undefined,
        },
        {
            only: ['notifications', 'unreadCount', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

let timer = null;
watch([category, type, status], applyFilters);
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(applyFilters, 300);
});

const resetFilters = () => {
    category.value = '';
    type.value = '';
    status.value = '';
    search.value = '';
};

const handleTest = async () => {
    testing.value = true;
    try {
        await sendTestNotification();
        router.reload({ only: ['notifications', 'unreadCount'] });
    } finally {
        testing.value = false;
    }
};

const handleMarkAll = async () => {
    await markAllRead();
    router.reload({ only: ['notifications', 'unreadCount'] });
};

const openRow = async (row) => {
    await markRead(row);
    if (row.url) {
        router.visit(row.url);
    } else {
        router.reload({ only: ['notifications', 'unreadCount'] });
    }
};

const typeBadge = (t) => ({
    success: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    danger: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
    info: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
}[t] || 'bg-gray-100 text-gray-700');
</script>

<template>
    <Head title="Notifikasi Realtime" />
    <AuthenticatedLayout title="Pusat Notifikasi Realtime">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <!-- Control & Filter Bar -->
            <div class="shrink-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari judul / pesan notifikasi..."
                        class="w-56 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs py-1.5"
                    />
                    <div class="w-40">
                        <SelectInput
                            v-model="category"
                            size="sm"
                            :options="[
                                { value: '', label: 'Semua Kategori' },
                                { value: 'stock', label: 'Stok Menipis' },
                                { value: 'transaction', label: 'Transaksi POS' },
                                { value: 'service_order', label: 'Service Order' },
                                { value: 'purchase_order', label: 'Purchase Order' },
                                { value: 'receivable', label: 'Piutang' },
                                { value: 'payable', label: 'Utang Supplier' },
                                { value: 'system', label: 'Sistem' },
                            ]"
                        />
                    </div>
                    <div class="w-36">
                        <SelectInput
                            v-model="status"
                            size="sm"
                            :options="[
                                { value: '', label: 'Semua Status' },
                                { value: 'unread', label: 'Belum Dibaca' },
                                { value: 'read', label: 'Sudah Dibaca' },
                            ]"
                        />
                    </div>
                    <button
                        v-if="category || type || status || search"
                        type="button"
                        class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-xs"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold"
                        :class="
                            wsStatus === 'connected'
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                        "
                    >
                        {{ wsStatus === 'connected' ? '⚡ Reverb WebSocket Live' : '↻ Sync Mode (Fallback)' }}
                    </span>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium"
                        @click="toggleSound"
                    >
                        {{ soundEnabled ? '🔔 Suara: Aktif' : '🔕 Suara: Mute' }}
                    </button>
                    <button
                        v-if="desktopPermission === 'default'"
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800 text-[#435ebe] dark:text-indigo-400 text-xs font-semibold"
                        @click="requestDesktopPermission"
                    >
                        Aktifkan Notif Desktop
                    </button>
                    <button
                        type="button"
                        :disabled="testing"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                        @click="handleTest"
                    >
                        {{ testing ? 'Mengirim...' : '⚡ Test Notifikasi Realtime' }}
                    </button>
                    <button
                        v-if="unreadCount > 0"
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold"
                        @click="handleMarkAll"
                    >
                        ✓ Tandai Semua Dibaca ({{ unreadCount }})
                    </button>
                </div>
            </div>

            <!-- Reusable DataTable -->
            <DataTable
                title="Riwayat Notifikasi"
                :badge="`${unreadCount} belum dibaca`"
                :columns="columns"
                :pagination="notifications"
                :only="['notifications', 'unreadCount', 'filters']"
                :loading="tableLoading"
                empty-text="Belum ada notifikasi."
            >
                <template #cell-status="{ row }">
                    <span
                        class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                        :class="
                            row.is_read
                                ? 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
                                : 'bg-indigo-100 text-[#435ebe] dark:bg-indigo-900/40 dark:text-indigo-300'
                        "
                    >
                        {{ row.is_read ? 'DIBACA' : 'BARU' }}
                    </span>
                </template>

                <template #cell-category="{ row }">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" :class="typeBadge(row.type)">
                        {{ row.category }}
                    </span>
                </template>

                <template #cell-title="{ row }">
                    <div class="font-semibold text-gray-900 dark:text-white">{{ row.title }}</div>
                    <div class="text-gray-600 dark:text-gray-300 mt-0.5">{{ row.message }}</div>
                </template>

                <template #cell-created_at="{ row }">
                    <span class="text-gray-500 whitespace-nowrap">{{ formatDateTime(row.created_at) }}</span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex gap-1.5">
                        <button
                            v-if="!row.is_read"
                            type="button"
                            class="px-2.5 py-1 rounded border border-gray-200 dark:border-gray-700 text-xs hover:bg-gray-100 dark:hover:bg-gray-800"
                            @click="() => { markRead(row); row.is_read = true; }"
                        >
                            Tandai Baca
                        </button>
                        <button
                            v-if="row.url"
                            type="button"
                            class="px-2.5 py-1 rounded bg-[#435ebe] text-white text-xs font-medium hover:bg-[#384ea3]"
                            @click="openRow(row)"
                        >
                            Buka →
                        </button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
