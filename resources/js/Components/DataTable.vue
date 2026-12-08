<script setup>
import Pagination from '@/Components/Pagination.vue';
import { computed, ref } from 'vue';

const props = defineProps({
    columns: {
        type: Array,
        required: true, // [{ key, label, align?, sortable?, width?, headerClass?, cellClass? }]
    },
    rows: {
        type: Array,
        default: () => [],
    },
    pagination: {
        type: Object,
        default: null, // Laravel paginator object { data, links, total, from, to, current_page, last_page }
    },
    only: {
        type: Array,
        default: null, // Inertia partial reload keys e.g. ['items', 'filters']
    },
    rowKey: {
        type: [String, Function],
        default: 'id',
    },
    title: {
        type: String,
        default: '',
    },
    badge: {
        type: [String, Number],
        default: null,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    sortBy: {
        type: String,
        default: '',
    },
    sortDir: {
        type: String,
        default: 'asc',
    },
    clientSort: {
        type: Boolean,
        default: false,
    },
    defaultSortable: {
        type: Boolean,
        default: false,
    },
    clientPagination: {
        type: Boolean,
        default: false,
    },
    perPage: {
        type: [Number, String],
        default: 25,
    },
    perPageOptions: {
        type: Array,
        default: () => [10, 15, 25, 50, 100],
    },
    showPerPage: {
        type: Boolean,
        default: false,
    },
    striped: {
        type: Boolean,
        default: false,
    },
    hoverable: {
        type: Boolean,
        default: true,
    },
    emptyText: {
        type: String,
        default: 'Belum ada data',
    },
    hasPrependedRows: {
        type: Boolean,
        default: false,
    },
    rowClass: {
        type: Function,
        default: null,
    },
});

const emit = defineEmits(['sort', 'update:perPage', 'per-page-change', 'row-click']);

const localSortBy = ref('');
const localSortDir = ref('asc');
const localPage = ref(1);
const localPerPage = ref(Number(props.perPage || 25));
const paginationLoading = ref(false);
const effectiveLoading = computed(() => props.loading || paginationLoading.value);

const activeSortBy = computed(() => (props.clientSort ? localSortBy.value : props.sortBy));
const activeSortDir = computed(() => (props.clientSort ? localSortDir.value : props.sortDir));

const isColSortable = (col) => {
    if (col.sortable === false) return false;
    return Boolean(col.sortable ?? props.defaultSortable);
};

const resolvePath = (obj, path) => {
    if (!obj || !path) return undefined;
    if (!path.includes('.')) return obj[path];
    return path.split('.').reduce((acc, part) => acc?.[part], obj);
};

const toggleSort = (col) => {
    if (!isColSortable(col)) return;
    const key = col.sortKey || col.key;
    const nextDir = activeSortBy.value === key && activeSortDir.value === 'asc' ? 'desc' : 'asc';

    if (props.clientSort) {
        localSortBy.value = key;
        localSortDir.value = nextDir;
        localPage.value = 1;
    }
    emit('sort', { key, dir: nextDir });
};

const rawRows = computed(() => {
    if (props.rows && props.rows.length > 0) return props.rows;
    if (Array.isArray(props.pagination?.data)) return props.pagination.data;
    return [];
});

const sortedRows = computed(() => {
    const list = rawRows.value;
    if (!props.clientSort || !localSortBy.value) return list;

    const key = localSortBy.value;
    const dir = localSortDir.value === 'desc' ? -1 : 1;

    return [...list].sort((a, b) => {
        const va = resolvePath(a, key);
        const vb = resolvePath(b, key);
        if (va == null && vb == null) return 0;
        if (va == null) return 1;
        if (vb == null) return -1;
        if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * dir;
        return String(va).localeCompare(String(vb), 'id', { numeric: true, sensitivity: 'base' }) * dir;
    });
});

const effectivePerPage = computed(() => (props.clientPagination ? localPerPage.value : Number(props.perPage || 25)));

const displayRows = computed(() => {
    if (!props.clientPagination) return sortedRows.value;
    const per = effectivePerPage.value;
    const start = (localPage.value - 1) * per;
    return sortedRows.value.slice(start, start + per);
});

const effectivePagination = computed(() => {
    if (!props.clientPagination) return props.pagination;

    const total = sortedRows.value.length;
    const per = effectivePerPage.value;
    const lastPage = Math.max(1, Math.ceil(total / per));
    const current = Math.min(localPage.value, lastPage);
    const from = total === 0 ? 0 : (current - 1) * per + 1;
    const to = Math.min(total, current * per);

    const links = [{ label: 'Previous', url: null, page: current > 1 ? current - 1 : null, active: false }];
    for (let p = 1; p <= lastPage; p++) {
        if (p === 1 || p === lastPage || Math.abs(p - current) <= 1) {
            links.push({ label: String(p), url: null, page: p, active: p === current });
        } else if (links[links.length - 1]?.label !== '...') {
            links.push({ label: '...', url: null, page: null, active: false });
        }
    }
    links.push({ label: 'Next', url: null, page: current < lastPage ? current + 1 : null, active: false });

    return {
        total,
        from,
        to,
        current_page: current,
        last_page: lastPage,
        links,
    };
});

const resolveRowKey = (row, index) => {
    if (typeof props.rowKey === 'function') return props.rowKey(row, index);
    return row?.[props.rowKey] ?? index;
};

const alignClass = (align) => {
    if (align === 'right') return 'text-right';
    if (align === 'center') return 'text-center';
    return 'text-left';
};

const handlePerPageChange = (num) => {
    if (props.clientPagination) {
        localPerPage.value = num;
        localPage.value = 1;
    }
    emit('update:perPage', num);
    emit('per-page-change', num);
};
</script>

<template>
    <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden relative">
        <!-- Optional Card Header Bar -->
        <div
            v-if="title || $slots['header-left'] || $slots['header-right']"
            class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2 shrink-0"
        >
            <div class="flex items-center gap-2">
                <slot name="header-left">
                    <h3 v-if="title" class="text-sm font-bold text-gray-900 dark:text-white">
                        {{ title }}
                    </h3>
                    <span
                        v-if="badge !== null && badge !== undefined"
                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300"
                    >
                        {{ badge }}
                    </span>
                </slot>
            </div>
            <div v-if="$slots['header-right']" class="flex flex-wrap items-center gap-2">
                <slot name="header-right" />
            </div>
        </div>

        <!-- Subtle Loading Bar -->
        <div v-if="effectiveLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
            <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
        </div>

        <!-- Table-Only Scroll Region -->
        <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': effectiveLoading }">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800/90 text-gray-600 dark:text-gray-300 uppercase sticky top-0 z-10 backdrop-blur-xs shadow-[0_1px_0_0_rgba(0,0,0,0.05)]">
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :style="col.width ? { width: col.width } : undefined"
                            class="px-3 py-3 font-semibold tracking-wider whitespace-nowrap select-none"
                            :class="[
                                alignClass(col.align),
                                isColSortable(col) ? 'cursor-pointer hover:text-[#435ebe] dark:hover:text-indigo-400 transition-colors' : '',
                                isColSortable(col) && activeSortBy === (col.sortKey || col.key) ? 'text-[#435ebe] dark:text-indigo-400' : '',
                                col.headerClass || '',
                            ]"
                            :title="
                                isColSortable(col)
                                    ? activeSortBy === (col.sortKey || col.key) && activeSortDir === 'asc'
                                        ? 'Urutkan Descending (Z-A / Turun)'
                                        : 'Urutkan Ascending (A-Z / Naik)'
                                    : undefined
                            "
                            @click="toggleSort(col)"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <span>{{ col.label }}</span>
                                <span v-if="isColSortable(col)" class="inline-flex flex-col leading-none text-[8px]">
                                    <span
                                        :class="
                                            activeSortBy === (col.sortKey || col.key) && activeSortDir === 'asc'
                                                ? 'text-[#435ebe] dark:text-indigo-400 opacity-100'
                                                : 'opacity-30'
                                        "
                                    >▲</span>
                                    <span
                                        class="-mt-0.5"
                                        :class="
                                            activeSortBy === (col.sortKey || col.key) && activeSortDir === 'desc'
                                                ? 'text-[#435ebe] dark:text-indigo-400 opacity-100'
                                                : 'opacity-30'
                                        "
                                    >▼</span>
                                </span>
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800/80">
                    <slot name="prepend-rows" />

                    <tr
                        v-for="(row, index) in displayRows"
                        :key="resolveRowKey(row, index)"
                        class="transition-colors"
                        :class="[
                            hoverable ? 'hover:bg-gray-50/90 dark:hover:bg-gray-800/40' : '',
                            striped && index % 2 === 1 ? 'bg-gray-50/40 dark:bg-gray-900/40' : '',
                            rowClass ? rowClass(row, index) : '',
                        ]"
                        @click="emit('row-click', row, index)"
                    >
                        <td
                            v-for="col in columns"
                            :key="col.key"
                            class="px-3 py-2.5"
                            :class="[alignClass(col.align), col.cellClass || '']"
                        >
                            <slot :name="`cell-${col.key}`" :row="row" :value="row?.[col.key]" :index="index">
                                {{ row?.[col.key] ?? '-' }}
                            </slot>
                        </td>
                    </tr>

                    <tr v-if="displayRows.length === 0 && !hasPrependedRows">
                        <td :colspan="columns.length" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                            <slot name="empty">{{ emptyText }}</slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Reusable Pagination Footer -->
        <Pagination
            :pagination="effectivePagination"
            :only="only"
            :per-page="effectivePerPage"
            :per-page-options="perPageOptions"
            :show-per-page="showPerPage"
            @per-page-change="handlePerPageChange"
            @page-change="(p) => (localPage = p)"
            @loading="(val) => (paginationLoading = val)"
        />
    </div>
</template>
