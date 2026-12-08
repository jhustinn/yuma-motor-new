<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

const props = defineProps({
    item: { type: Object, default: null },
    duplicateData: { type: Object, default: null },
    movementCategory: { type: String, default: null },
    categories: Array,
    brands: Array,
});

const isEdit = computed(() => Boolean(props.item));
const initial = props.item || props.duplicateData || {};

const form = useForm({
    code: initial.code || '',
    name: initial.name || '',
    category_id: initial.category_id ? String(initial.category_id) : '',
    brand_id: initial.brand_id ? String(initial.brand_id) : '',
    unit: initial.unit || 'pcs',
    harga_beli: Number(initial.harga_beli || 0),
    ongkir: Number(initial.ongkir || 0),
    risiko: Number(initial.risiko || 0),
    harga_ecer: Number(initial.harga_ecer || 0),
    harga_bengkel: Number(initial.harga_bengkel || 0),
    stock: Number(initial.stock || 0),
    min_stock: Number(initial.min_stock || 0),
    warranty_months: Number(initial.warranty_months || 0),
});

const marginEcerInput = ref('');
const marginBengkelInput = ref('');
const generatingCode = ref(false);

const categoryOptions = computed(() => [
    { value: '', label: 'Pilih Kategori' },
    ...(props.categories || []).map((c) => ({ value: String(c.id), label: c.name })),
]);

const brandOptions = computed(() => [
    { value: '', label: 'Pilih Brand (Opsional)' },
    ...(props.brands || []).map((b) => ({ value: String(b.id), label: b.name })),
]);

const risikoAmount = computed(() => (Number(form.harga_beli || 0) * Number(form.risiko || 0)) / 100);
const calculatedHpp = computed(() => Math.round(Number(form.harga_beli || 0) + Number(form.ongkir || 0) + risikoAmount.value));

const marginEcerPct = computed(() => {
    if (calculatedHpp.value <= 0) return 0;
    return ((Number(form.harga_ecer || 0) - calculatedHpp.value) / calculatedHpp.value) * 100;
});

const marginBengkelPct = computed(() => {
    if (calculatedHpp.value <= 0) return 0;
    return ((Number(form.harga_bengkel || 0) - calculatedHpp.value) / calculatedHpp.value) * 100;
});

const applyMarginEcer = (pct = null) => {
    const val = pct !== null ? pct : Number(marginEcerInput.value || 0);
    if (pct !== null) marginEcerInput.value = String(pct);
    form.harga_ecer = Math.round(calculatedHpp.value * (1 + val / 100));
};

const applyMarginBengkel = (pct = null) => {
    const val = pct !== null ? pct : Number(marginBengkelInput.value || 0);
    if (pct !== null) marginBengkelInput.value = String(pct);
    form.harga_bengkel = Math.round(calculatedHpp.value * (1 + val / 100));
};

const generateCodeFromCategory = async () => {
    if (!form.category_id) return;
    const cat = (props.categories || []).find((c) => String(c.id) === String(form.category_id));
    if (!cat) return;
    const prefix = cat.name.substring(0, 3).toUpperCase();
    generatingCode.value = true;
    try {
        const res = await axios.get(route('items.next-code'), { params: { prefix } });
        if (res.data?.success && res.data.code) {
            form.code = res.data.code;
        }
    } finally {
        generatingCode.value = false;
    }
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('items.update', props.item.id));
    } else {
        form.post(route('items.store'));
    }
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));

const marginTextClass = (pct) => {
    if (pct < 0) return 'text-rose-600 dark:text-rose-400';
    if (pct < 10) return 'text-amber-500 dark:text-amber-400';
    return 'text-emerald-600 dark:text-emerald-400';
};

const marginBarClass = (pct) => {
    if (pct < 0) return 'bg-rose-500';
    if (pct < 10) return 'bg-amber-400';
    return 'bg-emerald-500';
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Barang' : 'Tambah Barang'" />
    <AuthenticatedLayout :title="isEdit ? 'Edit Barang' : 'Tambah Barang Baru'">
        <div class="h-full overflow-y-auto pr-1 space-y-5 pb-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ isEdit ? 'Edit Barang' : 'Tambah Barang Baru' }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ isEdit ? 'Edit data barang & kalkulasi ulang HPP' : 'Tambah barang baru ke inventori' }}</p>
                </div>
                <Link :href="route('items.index')" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-sm font-medium">
                    ← Kembali
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Left Form Column -->
                <div class="lg:col-span-8 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Data Barang</div>
                    <form @submit.prevent="submit" class="p-5 space-y-5">
                        <!-- Basic Info -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Kode Barang <span class="text-rose-500">*</span>
                                </label>
                                <div class="flex gap-1.5">
                                    <input
                                        v-model="form.code"
                                        type="text"
                                        required
                                        placeholder="OLI-001"
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                                    />
                                    <button
                                        v-if="!isEdit"
                                        type="button"
                                        class="px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 text-xs font-semibold shrink-0"
                                        title="Auto Generate Kode dari Kategori"
                                        @click="generateCodeFromCategory"
                                    >
                                        {{ generatingCode ? '...' : 'Auto' }}
                                    </button>
                                </div>
                                <p v-if="form.errors.code" class="text-xs text-rose-600 mt-1">{{ form.errors.code }}</p>
                            </div>
                            <div class="sm:col-span-8">
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Nama Barang <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Contoh: Oli Mesin 1L"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                                />
                                <p v-if="form.errors.name" class="text-xs text-rose-600 mt-1">{{ form.errors.name }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Kategori <span class="text-rose-500">*</span>
                                </label>
                                <SelectInput v-model="form.category_id" :options="categoryOptions" />
                                <p v-if="form.errors.category_id" class="text-xs text-rose-600 mt-1">{{ form.errors.category_id }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Brand / Merk</label>
                                <SelectInput v-model="form.brand_id" :options="brandOptions" />
                                <span class="text-[11px] text-gray-400">Contoh: Shell, Castrol, Federal</span>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Satuan <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.unit"
                                    type="text"
                                    required
                                    placeholder="pcs, liter, set"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
                                />
                            </div>
                        </div>

                        <hr class="border-gray-200 dark:border-gray-800" />

                        <!-- Komponen HPP -->
                        <div>
                            <h3 class="font-bold text-sm text-gray-900 dark:text-white mb-3">Komponen HPP</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Harga Beli <span class="text-rose-500">*</span>
                                    </label>
                                    <CurrencyInput v-model="form.harga_beli" prefix="Rp" required />
                                    <p v-if="form.errors.harga_beli" class="text-xs text-rose-600 mt-1">{{ form.errors.harga_beli }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Ongkir</label>
                                    <CurrencyInput v-model="form.ongkir" prefix="Rp" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Risiko (%)</label>
                                    <input v-model.number="form.risiko" type="number" min="0" max="100" step="0.5" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                                </div>
                            </div>
                        </div>

                        <hr class="border-gray-200 dark:border-gray-800" />

                        <!-- Harga Jual & Smart Margin Calculator -->
                        <div>
                            <h3 class="font-bold text-sm text-gray-900 dark:text-white mb-3">Harga Jual</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Harga Ecer (Retail) <span class="text-rose-500">*</span>
                                    </label>
                                    <CurrencyInput v-model="form.harga_ecer" prefix="Rp" required />
                                    <span class="text-[11px] text-gray-400">Harga untuk customer biasa</span>

                                    <div class="mt-2 p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-2">
                                        <div class="text-[11px] text-gray-500">Hitung cepat dari margin:</div>
                                        <div class="flex gap-1.5">
                                            <input v-model="marginEcerInput" type="number" step="0.1" min="0" placeholder="Margin %" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs" />
                                            <button type="button" class="px-3 py-1 rounded-lg bg-[#435ebe] text-white text-xs font-semibold" @click="applyMarginEcer()">→</button>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1">
                                            <button v-for="p in [15, 20, 25, 30]" :key="p" type="button" class="py-1 rounded border border-gray-300 dark:border-gray-700 hover:bg-[#435ebe] hover:text-white text-xs font-medium" @click="applyMarginEcer(p)">
                                                {{ p }}%
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Harga Bengkel (Wholesale) <span class="text-rose-500">*</span>
                                    </label>
                                    <CurrencyInput v-model="form.harga_bengkel" prefix="Rp" required />
                                    <span class="text-[11px] text-gray-400">Harga untuk sesama bengkel</span>
                                    <p v-if="form.errors.harga_bengkel" class="text-xs text-rose-600 mt-1">{{ form.errors.harga_bengkel }}</p>

                                    <div class="mt-2 p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-2">
                                        <div class="text-[11px] text-gray-500">Hitung cepat dari margin:</div>
                                        <div class="flex gap-1.5">
                                            <input v-model="marginBengkelInput" type="number" step="0.1" min="0" placeholder="Margin %" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs" />
                                            <button type="button" class="px-3 py-1 rounded-lg bg-[#435ebe] text-white text-xs font-semibold" @click="applyMarginBengkel()">→</button>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1">
                                            <button v-for="p in [10, 12, 15, 20]" :key="p" type="button" class="py-1 rounded border border-gray-300 dark:border-gray-700 hover:bg-[#435ebe] hover:text-white text-xs font-medium" @click="applyMarginBengkel(p)">
                                                {{ p }}%
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.harga_ecer > 0 && form.harga_ecer < calculatedHpp" class="mt-3 p-3 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-xs">
                                <strong>Peringatan:</strong> Harga ecer lebih rendah dari HPP. Margin akan negatif.
                            </div>
                            <div v-if="form.harga_bengkel > 0 && form.harga_bengkel < calculatedHpp" class="mt-2 p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-800 dark:text-rose-200 text-xs">
                                <strong>Peringatan:</strong> Harga bengkel tidak boleh lebih rendah dari HPP.
                            </div>
                        </div>

                        <hr class="border-gray-200 dark:border-gray-800" />

                        <!-- Stok & Garansi -->
                        <div>
                            <h3 class="font-bold text-sm text-gray-900 dark:text-white mb-3">Stok &amp; Garansi</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div v-if="!isEdit">
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Stok Awal</label>
                                    <input v-model.number="form.stock" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Stok Minimum</label>
                                    <input v-model.number="form.min_stock" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                                    <span class="text-[11px] text-gray-400">Alert jika stok di bawah nilai ini</span>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Garansi (Bulan)</label>
                                    <input v-model.number="form.warranty_months" type="number" min="0" max="120" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right" />
                                    <span class="text-[11px] text-gray-400">0 = tidak ada garansi</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-4 border-t border-gray-200 dark:border-gray-800">
                            <Link :href="route('items.index')" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm font-medium">Batal</Link>
                            <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white font-semibold text-sm disabled:opacity-60">
                                {{ isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right Column: HPP Breakdown, Margin & Movement Cards -->
                <div class="lg:col-span-4 space-y-4">
                    <!-- Kalkulasi HPP -->
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 bg-[#435ebe] text-white font-bold text-sm">Kalkulasi HPP</div>
                        <div class="p-4 space-y-2 text-sm">
                            <div class="flex justify-between"><span>Harga Beli</span><span>{{ formatRp(form.harga_beli) }}</span></div>
                            <div class="flex justify-between"><span>Ongkir</span><span>{{ formatRp(form.ongkir) }}</span></div>
                            <div class="flex justify-between"><span>Risiko ({{ form.risiko }}%)</span><span>{{ formatRp(Math.round(risikoAmount)) }}</span></div>
                            <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-800 font-bold text-base text-[#435ebe] dark:text-indigo-400">
                                <span>Total HPP</span>
                                <span>{{ formatRp(calculatedHpp) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Margin Card -->
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Margin</div>
                        <div class="p-4 space-y-5 text-xs">
                            <div class="space-y-1.5">
                                <div class="text-gray-500 font-semibold uppercase">Margin Ecer (Retail)</div>
                                <div class="flex justify-between"><span>Harga Ecer</span><span>{{ formatRp(form.harga_ecer) }}</span></div>
                                <div class="flex justify-between"><span>HPP</span><span>{{ formatRp(calculatedHpp) }}</span></div>
                                <div class="flex justify-between pt-1.5 border-t border-gray-200 dark:border-gray-800 font-bold text-sm">
                                    <span>Margin</span>
                                    <span :class="marginTextClass(marginEcerPct)">{{ marginEcerPct.toFixed(2) }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all" :class="marginBarClass(marginEcerPct)" :style="{ width: Math.min(Math.max(marginEcerPct, 0), 100) + '%' }" />
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="text-gray-500 font-semibold uppercase">Margin Bengkel (Wholesale)</div>
                                <div class="flex justify-between"><span>Harga Bengkel</span><span>{{ formatRp(form.harga_bengkel) }}</span></div>
                                <div class="flex justify-between"><span>HPP</span><span>{{ formatRp(calculatedHpp) }}</span></div>
                                <div class="flex justify-between pt-1.5 border-t border-gray-200 dark:border-gray-800 font-bold text-sm">
                                    <span>Margin</span>
                                    <span :class="marginTextClass(marginBengkelPct)">{{ marginBengkelPct.toFixed(2) }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all" :class="marginBarClass(marginBengkelPct)" :style="{ width: Math.min(Math.max(marginBengkelPct, 0), 100) + '%' }" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Pergerakan (Edit Only) -->
                    <div v-if="isEdit" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Status Pergerakan</div>
                        <div class="p-4 space-y-3 text-center">
                            <span
                                class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase"
                                :class="{
                                    'bg-emerald-100 text-emerald-700': movementCategory === 'fast',
                                    'bg-amber-100 text-amber-800': movementCategory === 'medium',
                                    'bg-rose-100 text-rose-700': movementCategory === 'slow',
                                }"
                            >
                                {{ movementCategory === 'fast' ? 'Fast Moving' : movementCategory === 'medium' ? 'Medium Moving' : 'Slow Moving' }}
                            </span>
                            <p class="text-xs text-gray-500">
                                {{ item.last_sale_date ? `Terakhir terjual: ${formatDate(item.last_sale_date)}` : 'Belum pernah terjual' }}
                            </p>
                            <div v-if="movementCategory === 'slow'" class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 text-xs text-left">
                                Barang ini termasuk <strong>Slow Moving</strong>. Pertimbangkan untuk tidak menambah stok sebelum stok yang ada habis.
                            </div>
                            <div class="pt-2 border-t border-gray-200 dark:border-gray-800 text-left">
                                <div class="text-xs text-gray-500">Stok saat ini:</div>
                                <div class="text-lg font-bold" :class="item.stock <= item.min_stock ? 'text-rose-600' : 'text-gray-900 dark:text-white'">
                                    {{ item.stock }} {{ item.unit }}
                                    <span v-if="item.stock <= item.min_stock" class="ml-2 px-2 py-0.5 rounded-full text-[11px] bg-rose-100 text-rose-700">Stok Rendah</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
