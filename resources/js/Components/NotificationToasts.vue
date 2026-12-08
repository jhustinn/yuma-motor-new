<script setup>
import { useNotifications } from '@/composables/useNotifications';

const { toasts, openNotification, dismissToast } = useNotifications();

const accentClass = (type) => ({
    success: 'border-l-emerald-500',
    warning: 'border-l-amber-500',
    danger: 'border-l-rose-500',
    info: 'border-l-[#435ebe]',
}[type] || 'border-l-[#435ebe]');

const badgeClass = (type) => ({
    success: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    danger: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
    info: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
}[type] || 'bg-gray-100 text-gray-700');
</script>

<template>
    <div v-if="toasts.length" class="fixed bottom-4 right-4 z-50 w-80 sm:w-96 space-y-2 pointer-events-none">
        <div
            v-for="item in toasts"
            :key="item.id"
            class="pointer-events-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 border-l-4 rounded-xl shadow-lg p-3.5 flex items-start gap-3 transition-all cursor-pointer hover:shadow-xl"
            :class="accentClass(item.type)"
            @click="openNotification(item)"
        >
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase" :class="badgeClass(item.type)">
                        {{ item.category }}
                    </span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white truncate">
                        {{ item.title }}
                    </span>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 line-clamp-2">
                    {{ item.message }}
                </p>
            </div>
            <button
                type="button"
                class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 text-xs font-bold px-1"
                @click.stop="dismissToast(item.id)"
            >
                ✕
            </button>
        </div>
    </div>
</template>
