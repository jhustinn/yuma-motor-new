<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    services: Object,
    currentHppPerJam: Number,
    filters: Object,
});

const search = ref(props.filters.search || '');
const tableLoading = ref(false);
let timer = null;
watch(search, (val) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('services.index'),
            { search: val || undefined },
            {
                only: ['services', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                showProgress: false,
                onStart: () => (tableLoading.value = true),
                onFinish: () => (tableLoading.value = false),
            }
        );
    }, 250);
});

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    code: '',
    name: '',
    hpp_per_jam: props.currentHppPerJam || 0,
    harga_jual: 0,
    estimated_duration: 60,
    warranty_days: 0,
    warranty_km: '',
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.hpp_per_jam = props.currentHppPerJam || 0;
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (service) => {
    editing.value = service;
    form.code = service.code;
    form.name = service.name;
    form.hpp_per_jam = service.hpp_per_jam;
    form.harga_jual = service.harga_jual;
    form.estimated_duration = service.estimated_duration;
    form.warranty_days = service.warranty_days || 0;
    form.warranty_km = service.warranty_km || '';
    form.clearErrors();
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('services.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('services.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (service) => {
    if (confirm(`Hapus jasa "${service.name}"?`)) {
        router.delete(route('services.destroy', service.id));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Jasa Servis" />
    <AuthenticatedLayout title="Jasa Servis">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- HPP Info Card (identik CI3) -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">HPP Jasa Saat Ini</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        HPP per jam dihitung dari total biaya mekanik dibagi jam produktif. Min. harga jual disarankan 2x HPP/jam.
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-lg font-bold text-[#435ebe] dark:text-blue-400">{{ formatRp(currentHppPerJam) }}/jam</div>
                    <div class="text-xs text-gray-500">Min. harga: {{ formatRp((currentHppPerJam || 0) * 2) }}</div>
                </div>
            </div>

            <!-- Search & Add -->
            <div class="shrink-0 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-wrap justify-between gap-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari kode atau nama jasa..."
                    class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm w-full sm:w-72"
                />
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white font-medium text-sm" @click="openCreate">
                    + Tambah Jasa
                </button>
            </div>

            <!-- Table Card (Table-Only Scroll + Partial Pagination) -->
            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col overflow-hidden">
                <div v-if="tableLoading" class="h-0.5 w-full bg-indigo-100 dark:bg-gray-800 overflow-hidden shrink-0">
                    <div class="h-full w-1/3 bg-[#435ebe] animate-pulse rounded-full" />
                </div>
                <div class="flex-1 min-h-0 overflow-auto" :class="{ 'opacity-60 transition-opacity': tableLoading }">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-xs shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode</th>
                            <th class="px-4 py-3 text-left">Nama Jasa</th>
                            <th class="px-4 py-3 text-right">HPP / Jam</th>
                            <th class="px-4 py-3 text-right">Harga Jual</th>
                            <th class="px-4 py-3 text-right">Min. Harga</th>
                            <th class="px-4 py-3 text-right">Margin</th>
                            <th class="px-4 py-3 text-center">Durasi</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="srv in services.data" :key="srv.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ srv.code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <span>{{ srv.name }}</span>
                                    <span v-if="srv.is_low_margin" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800" title="Margin rendah (< 2x HPP)">!</span>
                                </div>
                                <div v-if="srv.warranty_days" class="text-xs text-gray-400">Garansi {{ srv.warranty_days }} hari</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ formatRp(srv.hpp_per_jam) }}</td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ formatRp(srv.harga_jual) }}</td>
                            <td class="px-4 py-3 text-right text-xs text-gray-500 whitespace-nowrap">{{ formatRp(srv.min_price) }}</td>
                            <td class="px-4 py-3 text-right text-xs font-semibold whitespace-nowrap" :class="srv.is_low_margin ? 'text-amber-600' : 'text-emerald-600'">
                                {{ srv.margin_pct }}%
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">{{ srv.estimated_duration }} menit</td>
                            <td class="px-4 py-3 text-center space-x-2 whitespace-nowrap">
                                <button type="button" class="text-[#435ebe] dark:text-blue-400 hover:underline font-medium text-xs" @click="openEdit(srv)">Edit</button>
                                <button type="button" class="text-rose-600 hover:underline font-medium text-xs" @click="remove(srv)">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="services.data.length === 0">
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">Belum ada data jasa.</td>
                        </tr>
                    </tbody>
                </table>
                </div>

                <Pagination
                    :pagination="services"
                    :only="['services', 'filters']"
                    @loading="(val) => (tableLoading = val)"
                />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-lg w-full p-6 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">{{ editing ? 'Edit Jasa' : 'Tambah Jasa' }}</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-700" @click="showModal = false">✕</button>
                </div>
                <form @submit.prevent="submit" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Kode Jasa</label>
                        <input v-model="form.code" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                        <div v-if="form.errors.code" class="text-xs text-rose-600 mt-1">{{ form.errors.code }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Durasi (menit)</label>
                        <input v-model="form.estimated_duration" type="number" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nama Jasa</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">HPP / Jam</label>
                        <input v-model="form.hpp_per_jam" type="number" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Harga Jual</label>
                        <input v-model="form.harga_jual" type="number" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Garansi (Hari)</label>
                        <input v-model="form.warranty_days" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Garansi (KM)</label>
                        <input v-model="form.warranty_km" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white font-medium text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
