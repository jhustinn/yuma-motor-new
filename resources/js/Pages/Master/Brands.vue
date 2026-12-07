<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ brands: Array });

const showModal = ref(false);
const editing = ref(null);
const form = useForm({ name: '', description: '', is_active: true });

const openCreate = () => {
    editing.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (brand) => {
    editing.value = brand;
    form.name = brand.name;
    form.description = brand.description || '';
    form.is_active = Boolean(brand.is_active);
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('brands.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('brands.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (brand) => {
    if (confirm(`Hapus brand "${brand.name}"?`)) {
        router.delete(route('brands.destroy', brand.id));
    }
};
</script>

<template>
    <Head title="Brand / Merk" />
    <AuthenticatedLayout title="Brand / Merk">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Brand / Merk</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Kelola daftar merek produk &amp; sparepart</p>
                </div>
                <button
                    type="button"
                    class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm transition-colors"
                    @click="openCreate"
                >
                    + Tambah Brand
                </button>
            </div>

            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Brand</th>
                                <th class="px-4 py-3 text-left font-semibold">Deskripsi</th>
                                <th class="px-4 py-3 text-center font-semibold">Barang</th>
                                <th class="px-4 py-3 text-center font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="b in brands" :key="b.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ b.name }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ b.description || '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300">
                                        {{ b.items_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :class="b.is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                                    >
                                        {{ b.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-3">
                                    <button type="button" class="text-[#435ebe] dark:text-indigo-400 hover:underline font-medium" @click="openEdit(b)">Edit</button>
                                    <button type="button" class="text-rose-600 dark:text-rose-400 hover:underline font-medium" @click="remove(b)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!brands || brands.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada data brand.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">{{ editing ? 'Edit Brand' : 'Tambah Brand' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Nama Brand</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm focus:border-[#435ebe] focus:ring-[#435ebe]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Deskripsi</label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm focus:border-[#435ebe] focus:ring-[#435ebe]"
                        />
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 text-[#435ebe] focus:ring-[#435ebe]" />
                        Aktif
                    </label>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 text-sm"
                            @click="showModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm disabled:opacity-60"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
