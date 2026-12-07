<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({ transactions: Array });

const form = useForm({
    transaction_id: '',
    refund_method: 'cash',
    notes: '',
});

const submit = () => form.post(route('returns.store'));
const formatRp = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Buat Retur" />
    <AuthenticatedLayout title="Buat Retur">
        <div class="max-w-xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-base font-semibold">Proses Retur Transaksi</h2>
                <Link :href="route('returns.index')" class="text-xs text-[#435ebe] hover:underline">← Daftar Retur</Link>
            </div>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Pilih Transaksi</label>
                    <SelectInput
                        v-model="form.transaction_id"
                        required
                        :searchable="true"
                        :options="[{ value: '', label: '-- Pilih Invoice --' }, ...transactions.map((t) => ({ value: t.id, label: `${t.invoice_number} - ${t.customer_name || 'Umum'} (${formatRp(t.total)})` }))]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Metode Refund</label>
                    <SelectInput
                        v-model="form.refund_method"
                        :options="[
                            { value: 'cash', label: 'Cash' },
                            { value: 'transfer', label: 'Transfer' },
                            { value: 'store_credit', label: 'Store Credit' },
                            { value: 'piutang', label: 'Potong Piutang' },
                        ]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Catatan</label>
                    <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                    Proses Retur
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
