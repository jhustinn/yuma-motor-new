<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const items = computed(() => {
    const crumbs = [{ label: 'Dashboard', href: route('dashboard') }];
    const current = props.title;
    if (current && current !== 'Dashboard') {
        crumbs.push({ label: current, href: null });
    }
    return crumbs;
});
</script>

<template>
    <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 mb-4">
        <template v-for="(item, idx) in items" :key="idx">
            <span v-if="idx > 0" class="text-gray-400 dark:text-gray-600">/</span>
            <Link
                v-if="item.href && idx < items.length - 1"
                :href="item.href"
                class="hover:text-gray-900 dark:hover:text-white transition-colors"
            >
                {{ item.label }}
            </Link>
            <span v-else class="font-medium text-gray-700 dark:text-gray-200">
                {{ item.label }}
            </span>
        </template>
    </nav>
</template>
