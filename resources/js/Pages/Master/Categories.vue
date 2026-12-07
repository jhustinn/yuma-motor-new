<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ categories: Array });

const showModal = ref(false);
const editing = ref(null);
const form = useForm({ name: '', description: '' });

const openCreate = () => {
    editing.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (cat) => {
    editing.value = cat;
    form.name = cat.name;
    form.description = cat.description || '';
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('categories.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('categories.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const remove = (cat) => {
    if (confirm(`Hapus kategori "${cat.name}"?`)) {
        router.delete(route('categories.destroy', cat.id));
    }
};
</script>

<template>
    <Head title="Kategori Barang" />
    <AuthenticatedLayout title="Kategori Barang">
        <div class="h-full flex flex-col min-h-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Kategori Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Kelola kategori sparepart &amp; barang bengkel</p>
                </div>
                <button
                    type="button"
                    class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm transition-colors"
                    @click="openCreate"
                >
                    + Tambah Kategori
                </button>
            </div>

            <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 flex flex-col overflow-hidden">
                <div class="flex-1 min-h-0 overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 uppercase text-xs sticky top-0 z-10 backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Nama Kategori</th>
                                <th class="px-4 py-3 text-left font-semibold">Deskripsi</th>
                                <th class="px-4 py-3 text-center font-semibold">Jumlah Barang</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="cat in categories" :key="cat.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ cat.name }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ cat.description || '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300">
                                        {{ cat.items_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-3">
                                    <button type="button" class="text-[#435ebe] dark:text-indigo-400 hover:underline font-medium" @click="openEdit(cat)">Edit</button>
                                    <button type="button" class="text-rose-600 dark:text-rose-400 hover:underline font-medium" @click="remove(cat)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!categories || categories.length === 0">
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada kategori barang.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">{{ editing ? 'Edit Kategori' : 'Tambah Kategori' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Nama</label>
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
