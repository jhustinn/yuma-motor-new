<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ users: Array });

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    username: '',
    name: '',
    email: '',
    password: '',
    role: 'kasir',
    is_active: true,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    showModal.value = true;
};

const openEdit = (u) => {
    editing.value = u;
    form.username = u.username;
    form.name = u.name;
    form.email = u.email || '';
    form.password = '';
    form.role = u.role;
    form.is_active = Boolean(u.is_active);
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('users.update', editing.value.id), { onSuccess: () => (showModal.value = false) });
    } else {
        form.post(route('users.store'), { onSuccess: () => (showModal.value = false) });
    }
};

const toggleStatus = (u) => router.patch(route('users.toggle-status', u.id));
const remove = (u) => confirm(`Hapus pengguna "${u.username}"?`) && router.delete(route('users.destroy', u.id));
</script>

<template>
    <Head title="Pengguna" />
    <AuthenticatedLayout title="Pengguna">
        <div class="space-y-4">
            <div class="flex justify-end">
                <button type="button" class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium" @click="openCreate">
                    + Tambah Pengguna
                </button>
            </div>
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Username / Nama</th>
                            <th class="px-4 py-3 text-center">Role</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-left">Last Login</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="u in users" :key="u.id">
                            <td class="px-4 py-3">
                                <div class="font-semibold">{{ u.name }}</div>
                                <div class="text-xs text-gray-500">{{ u.username }}</div>
                            </td>
                            <td class="px-4 py-3 text-center uppercase text-xs font-semibold">{{ u.role }}</td>
                            <td class="px-4 py-3 text-center">
                                <button
                                    type="button"
                                    @click="toggleStatus(u)"
                                    class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="u.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                >
                                    {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ formatDateTime(u.last_login) }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="text-[#435ebe] hover:underline font-medium" @click="openEdit(u)">Edit</button>
                                <button type="button" class="text-rose-600 hover:underline font-medium" @click="remove(u)">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-md w-full p-6 border border-gray-200 dark:border-gray-800">
                <h3 class="text-lg font-bold mb-4">{{ editing ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h3>
                <form @submit.prevent="submit" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Username</label>
                        <input v-model="form.username" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nama Lengkap</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Role</label>
                        <SelectInput
                            v-model="form.role"
                            :options="[
                                { value: 'admin', label: 'Admin' },
                                { value: 'kasir', label: 'Kasir' },
                            ]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Password {{ editing ? '(kosongkan jika tidak diubah)' : '' }}</label>
                        <input v-model="form.password" type="password" :required="!editing" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="px-4 py-2 rounded-lg border text-sm" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white text-sm font-medium">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
