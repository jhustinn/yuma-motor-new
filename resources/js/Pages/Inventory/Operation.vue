<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    mode: String,
    title: String,
    items: Array,
    suppliers: Array,
});

const form = useForm({
    item_id: '',
    movement_type: props.mode,
    quantity: 1,
    supplier_id: '',
    cost: '',
    notes: '',
});

const onSelectItem = () => {
    const found = props.items.find((i) => i.id === Number(form.item_id));
    if (found && props.mode === 'adjustment') {
        form.quantity = found.stock;
    }
};

const submit = () => form.post(route('inventory.adjust'));
</script>

<template>
    <Head :title="title" />
    <AuthenticatedLayout :title="title">
        <div class="max-w-xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
            <h2 class="text-base font-semibold mb-4">{{ title }}</h2>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Pilih Barang</label>
                    <SelectInput
                        v-model="form.item_id"
                        required
                        :searchable="true"
                        :options="[{ value: '', label: '-- Pilih Barang --' }, ...items.map((i) => ({ value: i.id, label: `${i.code} - ${i.name} (Stok: ${i.stock} ${i.unit})` }))]"
                        @change="onSelectItem"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">
                        {{ mode === 'adjustment' ? 'Stok Fisik Aktual' : 'Jumlah' }}
                    </label>
                    <input v-model.number="form.quantity" type="number" :min="mode === 'adjustment' ? 0 : 1" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                </div>
                <div v-if="mode === 'in' && suppliers.length">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Supplier</label>
                    <SelectInput
                        v-model="form.supplier_id"
                        :options="[{ value: '', label: '-- Pilih Supplier --' }, ...suppliers.map((s) => ({ value: s.id, label: s.name }))]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Catatan</label>
                    <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-sm font-medium">
                    Simpan
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
