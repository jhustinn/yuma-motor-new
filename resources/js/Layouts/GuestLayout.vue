<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50 dark:bg-gray-950 px-4">
        <div class="mb-6 text-center">
            <Link href="/" class="inline-flex flex-col items-center gap-2">
                <div class="w-12 h-12 rounded-xl bg-[#435ebe] text-white font-bold text-lg flex items-center justify-center shadow-lg">
                    YM
                </div>
                <div class="text-xl font-bold text-gray-900 dark:text-white">YumaMotor</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">Sistem Manajemen Keuangan Bengkel</div>
            </Link>
        </div>

        <div class="w-full sm:max-w-md px-6 py-6 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden rounded-2xl">
            <slot />
        </div>
    </div>
</template>
