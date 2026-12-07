<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ settings: Array });

const initial = {};
props.settings.forEach((s) => {
    initial[s.setting_key] = s.setting_value ?? '';
});

const form = useForm({ settings: initial });
const submit = () => form.post(route('settings.credit.update'));
</script>

<template>
    <Head title="Pengaturan Kredit" />
    <AuthenticatedLayout title="Pengaturan Kredit">
        <form @submit.prevent="submit" class="max-w-2xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div v-for="s in settings" :key="s.id" class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center border-b border-gray-100 dark:border-gray-800 pb-3">
                <div>
                    <div class="text-sm font-medium">{{ s.setting_key }}</div>
                    <div class="text-xs text-gray-500">{{ s.description }}</div>
                </div>
                <input
                    v-model="form.settings[s.setting_key]"
                    type="text"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                />
            </div>
            <div class="pt-2 flex justify-end">
                <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                    Simpan Kebijakan Kredit
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
