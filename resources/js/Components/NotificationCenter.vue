<script setup>
import { useNotifications } from '@/composables/useNotifications';
import { formatDateTime } from '@/utils/dateFormat';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const {
    notifications,
    unreadCount,
    isConnected,
    wsStatus,
    soundEnabled,
    desktopPermission,
    markAllRead,
    openNotification,
    toggleSound,
    requestDesktopPermission,
    startRealtime,
    stopRealtime,
} = useNotifications();

const isOpen = ref(false);
const activeTab = ref('all'); // all | unread
const rootRef = ref(null);

const filteredList = computed(() => {
    if (activeTab.value === 'unread') {
        return notifications.value.filter((n) => !n.is_read);
    }
    return notifications.value;
});

const typeStyle = (type) => ({
    success: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    danger: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
    info: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
}[type] || 'bg-gray-100 text-gray-700');

const categoryLabel = (cat) => ({
    stock: 'Stok',
    transaction: 'POS',
    service_order: 'Servis',
    purchase_order: 'PO',
    receivable: 'Piutang',
    payable: 'Utang',
    system: 'Sistem',
}[cat] || cat);

const onClickOutside = (e) => {
    if (isOpen.value && rootRef.value && !rootRef.value.contains(e.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    startRealtime();
    document.addEventListener('click', onClickOutside);
});

onUnmounted(() => {
    stopRealtime();
    document.removeEventListener('click', onClickOutside);
});
</script>

<template>
    <div ref="rootRef" class="relative">
        <button
            type="button"
            class="relative p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
            title="Notifikasi Realtime"
            @click="isOpen = !isOpen"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"
                />
            </svg>

            <!-- Live status dot -->
            <span
                class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 rounded-full"
                :class="
                    wsStatus === 'connected'
                        ? 'bg-emerald-500'
                        : isConnected
                          ? 'bg-amber-400'
                          : 'bg-gray-400'
                "
                :title="
                    wsStatus === 'connected'
                        ? 'Reverb WebSocket Terhubung (Realtime)'
                        : isConnected
                          ? 'Mode Sync Fallback (5s)'
                          : 'Menghubungkan...'
                "
            />

            <!-- Unread Badge -->
            <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow"
            >
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown Panel -->
        <div
            v-if="isOpen"
            class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xl z-50 overflow-hidden"
        >
            <!-- Top Header -->
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-bold text-gray-900 dark:text-white">Notifikasi</span>
                    <span
                        class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                        :class="
                            wsStatus === 'connected'
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'
                        "
                    >
                        {{ wsStatus === 'connected' ? '⚡ Reverb Live' : '↻ Sync' }}
                    </span>
                    <span
                        v-if="unreadCount > 0"
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300"
                    >
                        {{ unreadCount }} baru
                    </span>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        class="p-1.5 rounded-md text-xs hover:bg-gray-100 dark:hover:bg-gray-800"
                        :class="soundEnabled ? 'text-[#435ebe] dark:text-indigo-400' : 'text-gray-400'"
                        :title="soundEnabled ? 'Suara Aktif (Klik untuk mute)' : 'Suara Nonaktif (Klik untuk aktifkan)'"
                        @click="toggleSound"
                    >
                        {{ soundEnabled ? '🔔' : '🔕' }}
                    </button>

                    <button
                        v-if="desktopPermission === 'default'"
                        type="button"
                        class="px-2 py-1 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-[#435ebe] dark:text-indigo-300 text-[10px] font-semibold hover:bg-indigo-100"
                        @click="requestDesktopPermission"
                    >
                        Izin Desktop
                    </button>

                    <button
                        v-if="unreadCount > 0"
                        type="button"
                        class="text-[11px] font-semibold text-[#435ebe] dark:text-indigo-400 hover:underline"
                        @click="markAllRead"
                    >
                        Tandai Dibaca
                    </button>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-800 flex gap-2 text-xs bg-gray-50/70 dark:bg-gray-800/30">
                <button
                    type="button"
                    class="px-2.5 py-1 rounded-md font-semibold transition-colors"
                    :class="activeTab === 'all' ? 'bg-[#435ebe] text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200/60'"
                    @click="activeTab = 'all'"
                >
                    Semua
                </button>
                <button
                    type="button"
                    class="px-2.5 py-1 rounded-md font-semibold transition-colors"
                    :class="activeTab === 'unread' ? 'bg-[#435ebe] text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-200/60'"
                    @click="activeTab = 'unread'"
                >
                    Belum Dibaca ({{ unreadCount }})
                </button>
            </div>

            <!-- Items List -->
            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                <div v-if="!filteredList.length" class="px-4 py-8 text-center text-xs text-gray-500">
                    Tidak ada notifikasi {{ activeTab === 'unread' ? 'yang belum dibaca' : '' }}.
                </div>

                <button
                    v-for="item in filteredList"
                    :key="item.id"
                    type="button"
                    class="w-full text-left px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors flex gap-2.5 items-start"
                    :class="!item.is_read ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : ''"
                    @click="() => { isOpen = false; openNotification(item); }"
                >
                    <span
                        class="mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 uppercase"
                        :class="typeStyle(item.type)"
                    >
                        {{ categoryLabel(item.category) }}
                    </span>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">
                                {{ item.title }}
                            </span>
                            <span v-if="!item.is_read" class="w-2 h-2 rounded-full bg-[#435ebe] shrink-0 mt-1" />
                        </div>
                        <p class="text-[11px] text-gray-600 dark:text-gray-300 line-clamp-2 mt-0.5">
                            {{ item.message }}
                        </p>
                        <div class="text-[10px] text-gray-400 mt-1">
                            {{ formatDateTime(item.created_at) }}
                        </div>
                    </div>
                </button>
            </div>

            <!-- Footer -->
            <div class="px-4 py-2.5 border-t border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/30 text-center">
                <Link
                    :href="route('notifications.index')"
                    class="text-xs font-semibold text-[#435ebe] dark:text-indigo-400 hover:underline"
                    @click="isOpen = false"
                >
                    Lihat Semua Riwayat Notifikasi →
                </Link>
            </div>
        </div>
    </div>
</template>
