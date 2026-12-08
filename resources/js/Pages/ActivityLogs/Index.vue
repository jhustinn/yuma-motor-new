<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    logs: Object,
    modules: Array,
    actions: Array,
    filters: Object,
});

const moduleFilter = ref(props.filters.module || '');
const actionFilter = ref(props.filters.action || '');
const search = ref(props.filters.search || '');
const sortBy = ref(props.filters.sort_by || 'created_at');
const sortDir = ref(props.filters.sort_dir || 'desc');
const perPage = ref(Number(props.filters.per_page || 25));
const tableLoading = ref(false);

const columns = [
    { key: 'created_at', label: 'Waktu', sortable: true, width: '210px' },
    { key: 'user_name', label: 'User', sortable: true, width: '150px' },
    { key: 'module', label: 'Modul / Aksi', sortable: true, width: '170px' },
    { key: 'description', label: 'Deskripsi', sortable: true },
];

const applyFilters = () => {
    router.get(
        route('activity-logs.index'),
        {
            module: moduleFilter.value || undefined,
            action: actionFilter.value || undefined,
            search: search.value || undefined,
            sort_by: sortBy.value !== 'created_at' || sortDir.value !== 'desc' ? sortBy.value : undefined,
            sort_dir: sortBy.value !== 'created_at' || sortDir.value !== 'desc' ? sortDir.value : undefined,
            per_page: perPage.value !== 25 ? perPage.value : undefined,
        },
        {
            only: ['logs', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            showProgress: false,
            onStart: () => (tableLoading.value = true),
            onFinish: () => (tableLoading.value = false),
        }
    );
};

watch(
    () => props.filters,
    (f) => {
        if (!f) return;
        sortBy.value = f.sort_by || 'created_at';
        sortDir.value = f.sort_dir || 'desc';
        perPage.value = Number(f.per_page || 25);
    },
    { deep: true }
);

let timer = null;
watch([moduleFilter, actionFilter, search], ([m, a, s], [oldM, oldA, oldS]) => {
    if (m === oldM && a === oldA && s === oldS) return;
    clearTimeout(timer);
    timer = setTimeout(applyFilters, 250);
});

const handleSort = ({ key, dir }) => {
    sortBy.value = key;
    sortDir.value = dir;
    applyFilters();
};

const handlePerPageChange = (num) => {
    perPage.value = num;
    applyFilters();
};
</script>

<template>
    <Head title="Log Aktivitas" />
    <AuthenticatedLayout title="Log Aktivitas">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 flex flex-wrap gap-3">
                <input v-model="search" type="text" placeholder="Cari user / deskripsi..." class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm w-full sm:w-64" />
                <div class="w-48">
                    <SelectInput
                        v-model="moduleFilter"
                        :options="[{ value: '', label: 'Semua Modul' }, ...(modules || []).map((m) => ({ value: m, label: m }))]"
                    />
                </div>
                <div class="w-48">
                    <SelectInput
                        v-model="actionFilter"
                        :options="[{ value: '', label: 'Semua Aksi' }, ...(actions || []).map((a) => ({ value: a, label: a }))]"
                    />
                </div>
            </div>

            <DataTable
                title="Log Aktivitas"
                :badge="`${logs.total || 0} log`"
                :columns="columns"
                :pagination="logs"
                :only="['logs', 'filters']"
                :sort-by="sortBy"
                :sort-dir="sortDir"
                :per-page="perPage"
                :show-per-page="true"
                :loading="tableLoading"
                empty-text="Belum ada log aktivitas."
                @sort="handleSort"
                @per-page-change="handlePerPageChange"
            >
                <template #cell-created_at="{ row }">
                    <span class="text-xs text-gray-500 whitespace-nowrap">{{ formatDateTime(row.created_at) }}</span>
                </template>
                <template #cell-user_name="{ row }">
                    <span class="font-medium">{{ row.user_name || '-' }}</span>
                </template>
                <template #cell-module="{ row }">
                    <span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 font-semibold">{{ row.module }}</span>
                    <span class="ml-1 uppercase text-gray-500">{{ row.action }}</span>
                </template>
                <template #cell-description="{ row }">
                    <span class="text-gray-600 dark:text-gray-300">{{ row.description }}</span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
