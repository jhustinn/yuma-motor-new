<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import UserMenu from '@/Components/UserMenu.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import NotificationCenter from '@/Components/NotificationCenter.vue';
import NotificationToasts from '@/Components/NotificationToasts.vue';
import { useTheme } from '@/composables/useTheme';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const { isDark, toggle: toggleTheme } = useTheme();
const sidebarCollapsed = ref(localStorage.getItem('sidebar_collapsed') === '1');
const mobileSidebarOpen = ref(false);

const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    localStorage.setItem('sidebar_collapsed', sidebarCollapsed.value ? '1' : '0');
};
</script>

<template>
    <div class="h-screen overflow-hidden bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 flex">
        <!-- Mobile backdrop -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-30 bg-black/50 md:hidden"
            @click="mobileSidebarOpen = false"
        />

        <!-- Sidebar -->
        <Sidebar
            :collapsed="sidebarCollapsed"
            :mobile-open="mobileSidebarOpen"
            @toggle="toggleSidebar"
            @close-mobile="mobileSidebarOpen = false"
        />

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
            <!-- Header -->
            <header class="h-16 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between px-4 md:px-6 sticky top-0 z-20">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        class="md:hidden p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800"
                        @click="mobileSidebarOpen = true"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="truncate">
                        <slot name="header">
                            <h1 class="text-lg font-semibold text-gray-900 dark:text-white truncate">
                                {{ title || 'Dashboard' }}
                            </h1>
                        </slot>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Theme Toggle -->
                    <button
                        type="button"
                        @click="toggleTheme"
                        class="p-2 text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors"
                        :title="isDark ? 'Light mode' : 'Dark mode'"
                    >
                        <svg v-if="isDark" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>

                    <!-- Notification Bell -->
                    <NotificationCenter />

                    <!-- User Menu -->
                    <UserMenu />
                </div>
            </header>

            <!-- Live Realtime Toast Popups -->
            <NotificationToasts />

            <!-- Page Content -->
            <main class="flex-1 flex flex-col min-h-0 p-3 sm:p-4 md:p-6 overflow-y-auto">
                <div class="hidden md:block">
                    <Breadcrumb :title="title" />
                </div>

                <div
                    v-if="page.props.flash?.success"
                    class="mb-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ page.props.flash.error }}
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
