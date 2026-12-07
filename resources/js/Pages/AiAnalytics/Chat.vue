<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';

const question = ref('');
const loading = ref(false);
const messages = ref([
    { role: 'assistant', text: 'Halo! Tanyakan ringkasan penjualan, stok menipis, atau piutang YumaMotor.' },
]);

const send = async () => {
    const q = question.value.trim();
    if (!q || loading.value) return;
    messages.value.push({ role: 'user', text: q });
    question.value = '';
    loading.value = true;
    try {
        const res = await axios.post(route('ai-analytics.ask'), { question: q });
        messages.value.push({ role: 'assistant', text: res.data.answer });
    } catch {
        messages.value.push({ role: 'assistant', text: 'Maaf, gagal memproses pertanyaan.' });
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <Head title="Tanya AI" />
    <AuthenticatedLayout title="Tanya AI">
        <div class="max-w-2xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col h-[70vh]">
            <div class="flex-1 p-5 space-y-3 overflow-y-auto">
                <div
                    v-for="(m, idx) in messages"
                    :key="idx"
                    class="p-3 rounded-xl text-sm max-w-[85%]"
                    :class="m.role === 'user' ? 'ml-auto bg-[#435ebe] text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200'"
                >
                    {{ m.text }}
                </div>
            </div>
            <form @submit.prevent="send" class="p-4 border-t border-gray-200 dark:border-gray-800 flex gap-2">
                <input
                    v-model="question"
                    type="text"
                    placeholder="Contoh: bagaimana kondisi stok atau piutang?"
                    class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                />
                <button type="submit" :disabled="loading" class="px-4 py-2 rounded-lg bg-[#435ebe] text-white text-sm font-medium">
                    Kirim
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
