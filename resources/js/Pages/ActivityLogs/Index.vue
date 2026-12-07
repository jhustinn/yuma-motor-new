<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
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

let timer = null;
watch([moduleFilter, actionFilter, search], () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('activity-logs.index'),
            {
                module: moduleFilter.value || undefined,
                action: actionFilter.value || undefined,
                search: search.value || undefined,
            },
            { preserveState: true, replace: true }
        );
    }, 250);
});
</script>

<template>
    <Head title="Log Aktivitas" />
    <AuthenticatedLayout title="Log Aktivitas">
        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 flex flex-wrap gap-3">
                <input v-model="search" type="text" placeholder="Cari user / deskripsi..." class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm w-full sm:w-64" />
                <div class="w-48">
                    <SelectInput
                        v-model="moduleFilter"
                        :options="[{ value: '', label: 'Semua Modul' }, ...modules.map((m) => ({ value: m, label: m }))]"
                    />
                </div>
                <div class="w-48">
                    <SelectInput
                        v-model="actionFilter"
                        :options="[{ value: '', label: 'Semua Aksi' }, ...actions.map((a) => ({ value: a, label: a }))]"
                    />
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Waktu</th>
                            <th class="px-4 py-3 text-left">User</th>
                            <th class="px-4 py-3 text-left">Modul / Aksi</th>
                            <th class="px-4 py-3 text-left">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ l.created_at }}</td>
                            <td class="px-4 py-3 font-medium">{{ l.user_name || '-' }}</td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 font-semibold">{{ l.module }}</span>
                                <span class="ml-1 uppercase text-gray-500">{{ l.action }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ l.description }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="logs.links?.length > 3" class="flex justify-end gap-1">
                <Link
                    v-for="(link, idx) in logs.links"
                    :key="idx"
                    :href="link.url || '#'"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg text-xs border border-gray-200 dark:border-gray-700"
                    :class="[link.active ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'bg-white dark:bg-gray-900', !link.url && 'opacity-40 pointer-events-none']"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
