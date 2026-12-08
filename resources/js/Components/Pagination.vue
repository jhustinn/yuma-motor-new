<script setup>
import SelectInput from '@/Components/SelectInput.vue';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    pagination: {
        type: Object,
        default: null,
    },
    only: {
        type: Array,
        default: null,
    },
    perPage: {
        type: [Number, String],
        default: null,
    },
    perPageOptions: {
        type: Array,
        default: () => [10, 15, 25, 50, 100],
    },
    showPerPage: {
        type: Boolean,
        default: false,
    },
    preserveScroll: {
        type: Boolean,
        default: true,
    },
    preserveState: {
        type: Boolean,
        default: true,
    },
    showProgress: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:perPage', 'per-page-change', 'page-change', 'loading']);

const total = computed(() => Number(props.pagination?.total ?? 0));
const from = computed(() => Number(props.pagination?.from ?? 0));
const to = computed(() => Number(props.pagination?.to ?? 0));
const currentPage = computed(() => Number(props.pagination?.current_page ?? 1));
const lastPage = computed(() => Number(props.pagination?.last_page ?? 1));

const normalizedLinks = computed(() => {
    const raw = props.pagination?.links;
    if (!Array.isArray(raw)) return [];

    return raw.map((link, idx) => {
        let label = String(link.label ?? '');
        const isPrev = idx === 0 || label.toLowerCase().includes('previous') || label.includes('&laquo;');
        const isNext = idx === raw.length - 1 || label.toLowerCase().includes('next') || label.includes('&raquo;');
        if (isPrev) label = '‹';
        if (isNext) label = '›';

        return {
            ...link,
            cleanLabel: label,
            isNav: isPrev || isNext,
            isEllipsis: label === '...',
        };
    });
});

const perPageSelectOptions = computed(() =>
    props.perPageOptions.map((n) => ({ value: Number(n), label: `${n} / hal` }))
);

const onPerPageUpdate = (val) => {
    const num = Number(val);
    emit('update:perPage', num);
    emit('per-page-change', num);
};

const onClientLinkClick = (link) => {
    if (!link.url && link.page) {
        emit('page-change', link.page);
    }
};

const visitPage = (url) => {
    if (!url) return;

    const currentUrl = new URL(window.location.href);
    const targetUrl = new URL(url, window.location.origin);
    const mergedUrl = new URL(targetUrl.pathname, window.location.origin);

    // Preserve all active query parameters (sort_by, sort_dir, per_page, filters)
    currentUrl.searchParams.forEach((val, key) => {
        if (key !== 'page' && val !== '') {
            mergedUrl.searchParams.set(key, val);
        }
    });

    // Apply page & any explicit params from Laravel paginator link
    targetUrl.searchParams.forEach((val, key) => {
        if (val !== '') {
            mergedUrl.searchParams.set(key, val);
        }
    });

    router.get(
        mergedUrl.pathname + mergedUrl.search,
        {},
        {
            only: props.only && props.only.length ? props.only : undefined,
            preserveScroll: props.preserveScroll,
            preserveState: props.preserveState,
            showProgress: props.showProgress,
            onStart: () => emit('loading', true),
            onFinish: () => emit('loading', false),
        }
    );
};
</script>

<template>
    <div
        v-if="pagination && (total > 0 || normalizedLinks.length > 3)"
        class="shrink-0 px-4 py-2.5 border-t border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/80 flex flex-wrap items-center justify-between gap-3 text-xs"
    >
        <!-- Info & Per Page -->
        <div class="flex flex-wrap items-center gap-3 text-gray-500 dark:text-gray-400">
            <span>
                Menampilkan
                <strong class="text-gray-800 dark:text-gray-200">{{ from }}</strong>–<strong class="text-gray-800 dark:text-gray-200">{{ to }}</strong>
                dari
                <strong class="text-gray-800 dark:text-gray-200">{{ total }}</strong> data
                <span v-if="lastPage > 1" class="hidden sm:inline text-gray-400">
                    • Hal {{ currentPage }}/{{ lastPage }}
                </span>
            </span>

            <div v-if="showPerPage && perPage" class="w-28">
                <SelectInput
                    :model-value="Number(perPage)"
                    size="xs"
                    :options="perPageSelectOptions"
                    @update:model-value="onPerPageUpdate"
                />
            </div>
        </div>

        <!-- Page Buttons (Partial Reload Only) -->
        <nav v-if="lastPage > 1 && normalizedLinks.length > 0" class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            <template v-for="(link, idx) in normalizedLinks" :key="idx">
                <span
                    v-if="link.isEllipsis"
                    class="px-2 py-1 text-gray-400 select-none"
                >
                    ...
                </span>
                <span
                    v-else-if="!link.url && !link.page"
                    class="min-w-[28px] h-7 px-2 inline-flex items-center justify-center rounded-md border border-gray-200/80 dark:border-gray-800 text-gray-300 dark:text-gray-600 cursor-not-allowed select-none"
                >
                    {{ link.cleanLabel }}
                </span>
                <button
                    v-else-if="!link.url && link.page"
                    type="button"
                    class="min-w-[28px] h-7 px-2 inline-flex items-center justify-center rounded-md border text-xs transition-colors"
                    :class="
                        link.active
                            ? 'bg-[#435ebe] border-[#435ebe] text-white font-semibold shadow-xs'
                            : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                    "
                    @click="onClientLinkClick(link)"
                >
                    {{ link.cleanLabel }}
                </button>
                <a
                    v-else
                    :href="link.url"
                    class="min-w-[28px] h-7 px-2 inline-flex items-center justify-center rounded-md border text-xs transition-colors"
                    :class="[
                        link.active
                            ? 'bg-[#435ebe] border-[#435ebe] text-white font-semibold shadow-xs'
                            : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700',
                        link.isNav ? 'font-bold text-sm' : '',
                    ]"
                    @click.prevent="visitPage(link.url)"
                >
                    {{ link.cleanLabel }}
                </a>
            </template>
        </nav>
    </div>
</template>
