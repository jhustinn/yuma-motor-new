<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    items: Array,
    services: Array,
    customers: Array,
});

const searchQuery = ref('');
const searchType = ref('all');
const showDiscount = ref(false);
const showResults = ref(false);

const defaultDueDate = () => {
    const d = new Date();
    d.setDate(d.getDate() + 30);
    return d.toISOString().slice(0, 10);
};

const form = useForm({
    customer_id: '',
    customer_name: '',
    customer_phone: '',
    customer_address: '',
    customer_type: 'biasa',
    vehicle_info: '',
    discount_type: 'none',
    discount_value: 0,
    payment_method: 'cash',
    payment_status: 'lunas',
    payment_amount: 0,
    down_payment: 0,
    due_date: defaultDueDate(),
    items: [],
});

const searchResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const out = [];
    if (searchType.value === 'all' || searchType.value === 'item') {
        props.items
            .filter((i) => !q || i.name.toLowerCase().includes(q) || i.code.toLowerCase().includes(q))
            .slice(0, 12)
            .forEach((i) => out.push({ ...i, kind: 'item' }));
    }
    if (searchType.value === 'all' || searchType.value === 'service') {
        props.services
            .filter((s) => !q || s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q))
            .slice(0, 12)
            .forEach((s) => out.push({ ...s, kind: 'service' }));
    }
    return out;
});

const selectedCustomer = computed(() =>
    props.customers.find((c) => c.id === Number(form.customer_id)) || null
);

const onSelectCustomer = () => {
    const cust = selectedCustomer.value;
    if (cust) {
        form.customer_name = cust.name;
        form.customer_phone = cust.phone || '';
        form.customer_type = cust.customer_type;
        form.vehicle_info = cust.vehicle_info || '';
    }
};

const getLinePrice = (line) => {
    if (line.item_type === 'service') return Number(line.price_ecer);
    return form.customer_type === 'bengkel' ? Number(line.price_bengkel) : Number(line.price_ecer);
};

const addToCart = (entry) => {
    if (entry.kind === 'item') {
        if (entry.stock <= 0) return;
        const existing = form.items.find((l) => l.item_type === 'item' && l.item_id === entry.id);
        if (existing) {
            if (existing.quantity < entry.stock) existing.quantity += 1;
        } else {
            form.items.push({
                item_type: 'item',
                item_id: entry.id,
                code: entry.code,
                name: entry.name,
                max_stock: entry.stock,
                price_ecer: entry.harga_ecer,
                price_bengkel: entry.harga_bengkel,
                quantity: 1,
            });
        }
    } else {
        const existing = form.items.find((l) => l.item_type === 'service' && l.item_id === entry.id);
        if (existing) {
            existing.quantity += 1;
        } else {
            form.items.push({
                item_type: 'service',
                item_id: entry.id,
                code: entry.code,
                name: entry.name,
                max_stock: 999,
                price_ecer: entry.harga_jual,
                price_bengkel: entry.harga_jual,
                quantity: 1,
            });
        }
    }
    searchQuery.value = '';
    showResults.value = false;
};

const clearCart = () => {
    if (form.items.length && confirm('Kosongkan keranjang belanja?')) {
        form.items = [];
    }
};

const subtotalItems = computed(() =>
    form.items.filter((l) => l.item_type === 'item').reduce((s, l) => s + getLinePrice(l) * l.quantity, 0)
);
const subtotalServices = computed(() =>
    form.items.filter((l) => l.item_type === 'service').reduce((s, l) => s + getLinePrice(l) * l.quantity, 0)
);
const subtotal = computed(() => subtotalItems.value + subtotalServices.value);

const discountAmount = computed(() => {
    const val = Number(form.discount_value || 0);
    if (form.discount_type === 'rupiah') return Math.min(subtotal.value, val);
    if (form.discount_type === 'percent') return Math.min(subtotal.value, subtotal.value * (val / 100));
    return 0;
});

const grandTotal = computed(() => Math.max(0, subtotal.value - discountAmount.value));
const changeAmount = computed(() =>
    form.payment_status === 'lunas' ? Math.max(0, Number(form.payment_amount || 0) - grandTotal.value) : 0
);
const creditRemaining = computed(() =>
    Math.max(0, grandTotal.value - Math.min(grandTotal.value, Number(form.down_payment || 0)))
);

const availableCreditLimit = computed(() => {
    if (!selectedCustomer.value) return 0;
    return Math.max(0, Number(selectedCustomer.value.credit_limit || 0) - Number(selectedCustomer.value.total_piutang || 0));
});

const creditLimitExceeded = computed(() =>
    form.payment_status === 'kredit' &&
    selectedCustomer.value &&
    Number(selectedCustomer.value.credit_limit || 0) > 0 &&
    creditRemaining.value > availableCreditLimit.value
);

const addQuickAmount = (amt) => {
    form.payment_amount = Number(form.payment_amount || 0) + amt;
};

const setExactAmount = () => {
    form.payment_amount = grandTotal.value;
};

const submit = () => {
    if (form.payment_status === 'lunas' && Number(form.payment_amount) === 0) {
        form.payment_amount = grandTotal.value;
    }
    form.post(route('transactions.store'));
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="POS Penjualan" />
    <AuthenticatedLayout title="POS Penjualan">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left Column: Search & Cart (col-lg-8) -->
            <div class="lg:col-span-8 space-y-4">
                <!-- Search Section -->
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm relative">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-8 relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari barang atau jasa (kode/nama)..."
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm py-2.5"
                                @focus="showResults = true"
                                @input="showResults = true"
                            />
                        </div>
                        <div class="sm:col-span-4">
                            <SelectInput
                                v-model="searchType"
                                :options="[
                                    { value: 'all', label: 'Semua' },
                                    { value: 'item', label: 'Barang' },
                                    { value: 'service', label: 'Jasa' },
                                ]"
                            />
                        </div>
                    </div>

                    <!-- Search Results Grid / Dropdown -->
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-64 overflow-y-auto pr-1">
                        <button
                            v-for="res in searchResults"
                            :key="`${res.kind}-${res.id}`"
                            type="button"
                            :disabled="res.kind === 'item' && res.stock <= 0"
                            class="text-left p-3 rounded-xl border border-gray-200 dark:border-gray-800 hover:border-[#435ebe] hover:bg-[#435ebe]/5 disabled:opacity-40 transition"
                            @click="addToCart(res)"
                        >
                            <div class="flex justify-between items-start gap-2">
                                <span class="font-semibold text-xs text-gray-900 dark:text-white line-clamp-1">{{ res.name }}</span>
                                <span
                                    class="text-[10px] px-1.5 py-0.5 rounded font-semibold shrink-0"
                                    :class="res.kind === 'item' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700'"
                                >
                                    {{ res.kind === 'item' ? `Stok ${res.stock}` : 'Jasa' }}
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 mt-0.5">{{ res.code }}</div>
                            <div class="mt-1.5 font-bold text-xs text-[#435ebe] dark:text-blue-400">
                                {{ formatRp(res.kind === 'service' ? res.harga_jual : (form.customer_type === 'bengkel' ? res.harga_bengkel : res.harga_ecer)) }}
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Cart Section -->
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                        <h3 class="font-semibold text-sm text-gray-900 dark:text-white">Keranjang Belanja</h3>
                        <button
                            type="button"
                            class="px-3 py-1 rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-xs font-medium"
                            @click="clearCart"
                        >
                            Kosongkan
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800/60 text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Item</th>
                                    <th class="px-4 py-3 text-right">Harga</th>
                                    <th class="px-4 py-3 text-center">Qty</th>
                                    <th class="px-4 py-3 text-right">Subtotal</th>
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-if="form.items.length === 0">
                                    <td colspan="5" class="px-4 py-10 text-center text-gray-400 text-sm">
                                        Keranjang kosong. Cari dan tambahkan item.
                                    </td>
                                </tr>
                                <tr v-for="(line, idx) in form.items" :key="`${line.item_type}-${line.item_id}`">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ line.name }}</div>
                                        <div class="text-xs text-gray-400">{{ line.code }} • {{ line.item_type === 'item' ? 'Barang' : 'Jasa' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ formatRp(getLinePrice(line)) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <input
                                            v-model.number="line.quantity"
                                            type="number"
                                            min="1"
                                            :max="line.max_stock"
                                            class="w-16 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs text-center"
                                        />
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ formatRp(getLinePrice(line) * line.quantity) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button" class="text-rose-500 hover:text-rose-700 text-xs font-medium" @click="form.items.splice(idx, 1)">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Summary & Payment (col-lg-4) -->
            <form @submit.prevent="submit" class="lg:col-span-4 space-y-4">
                <!-- Tipe Customer -->
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-2">
                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase">Tipe Customer</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="form.customer_type = 'biasa'"
                            class="py-2 px-3 rounded-lg text-xs font-semibold border transition"
                            :class="form.customer_type === 'biasa' ? 'bg-[#435ebe] border-[#435ebe] text-white' : 'border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300'"
                        >
                            Biasa (Ecer)
                        </button>
                        <button
                            type="button"
                            @click="form.customer_type = 'bengkel'"
                            class="py-2 px-3 rounded-lg text-xs font-semibold border transition"
                            :class="form.customer_type === 'bengkel' ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300'"
                        >
                            Bengkel
                        </button>
                    </div>
                    <div class="text-[11px] text-gray-500">
                        {{ form.customer_type === 'bengkel' ? 'Harga khusus sesama bengkel (wholesale)' : 'Harga ecer untuk customer biasa' }}
                    </div>
                </div>

                <!-- Info Pelanggan -->
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-2.5">
                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase">Info Pelanggan (Opsional)</div>
                    <SelectInput
                        v-model="form.customer_id"
                        size="sm"
                        :searchable="true"
                        placeholder="Pilih Customer Terdaftar..."
                        :options="[{ value: '', label: '-- Pelanggan Umum / Manual --' }, ...customers.map((c) => ({ value: c.id, label: `${c.name} (${c.customer_type})` }))]"
                        @change="onSelectCustomer"
                    />
                    <input v-model="form.customer_name" type="text" placeholder="Nama Pelanggan" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                    <input v-model="form.customer_phone" type="text" placeholder="No. Telepon" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                    <input v-model="form.vehicle_info" type="text" placeholder="Info Kendaraan (Plat/Tipe)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                </div>

                <!-- Ringkasan -->
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-2 text-sm">
                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase mb-1">Ringkasan</div>
                    <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                        <span>Subtotal Barang:</span>
                        <span>{{ formatRp(subtotalItems) }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                        <span>Subtotal Jasa:</span>
                        <span>{{ formatRp(subtotalServices) }}</span>
                    </div>
                    <div class="flex justify-between font-semibold">
                        <span>Subtotal:</span>
                        <span>{{ formatRp(subtotal) }}</span>
                    </div>

                    <div class="pt-2 border-t border-gray-200 dark:border-gray-800 space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-xs text-gray-500">Diskon:</span>
                            <button type="button" class="text-xs text-[#435ebe] font-medium hover:underline" @click="showDiscount = !showDiscount">
                                {{ showDiscount ? 'Tutup Diskon' : '+ Tambah Diskon' }}
                            </button>
                        </div>
                        <div v-if="showDiscount" class="space-y-2">
                            <div class="grid grid-cols-3 gap-1.5">
                                <button type="button" @click="form.discount_type = 'none'; form.discount_value = 0" class="py-1 rounded text-xs border" :class="form.discount_type === 'none' ? 'bg-gray-800 text-white border-gray-800' : 'border-gray-300 dark:border-gray-700'">Tidak Ada</button>
                                <button type="button" @click="form.discount_type = 'rupiah'" class="py-1 rounded text-xs border" :class="form.discount_type === 'rupiah' ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'border-gray-300 dark:border-gray-700'">Rupiah</button>
                                <button type="button" @click="form.discount_type = 'percent'" class="py-1 rounded text-xs border" :class="form.discount_type === 'percent' ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'border-gray-300 dark:border-gray-700'">Persen</button>
                            </div>
                            <input
                                v-if="form.discount_type !== 'none'"
                                v-model.number="form.discount_value"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs text-right"
                            />
                        </div>
                        <div v-if="discountAmount > 0" class="flex justify-between text-xs text-rose-600">
                            <span>Potongan Diskon:</span>
                            <span>- {{ formatRp(discountAmount) }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-200 dark:border-gray-800 flex justify-between items-center">
                        <span class="font-bold">Total:</span>
                        <span class="text-xl font-bold text-[#435ebe] dark:text-blue-400">{{ formatRp(grandTotal) }}</span>
                    </div>
                </div>

                <!-- Pembayaran -->
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm space-y-3">
                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase">Pembayaran</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="form.payment_status = 'lunas'"
                            class="py-2 rounded-lg text-xs font-semibold border"
                            :class="form.payment_status === 'lunas' ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-gray-300 dark:border-gray-700'"
                        >
                            Lunas
                        </button>
                        <button
                            type="button"
                            @click="form.payment_status = 'kredit'"
                            class="py-2 rounded-lg text-xs font-semibold border"
                            :class="form.payment_status === 'kredit' ? 'bg-amber-500 border-amber-500 text-white' : 'border-gray-300 dark:border-gray-700'"
                        >
                            Kredit
                        </button>
                    </div>

                    <template v-if="form.payment_status === 'kredit'">
                        <div v-if="form.errors.customer_id" class="text-xs text-rose-600">{{ form.errors.customer_id }}</div>
                        <div v-if="selectedCustomer" class="p-3 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-xs space-y-0.5 text-sky-900 dark:text-sky-200">
                            <div class="font-bold">{{ selectedCustomer.name }}</div>
                            <div>Limit Kredit: {{ formatRp(selectedCustomer.credit_limit) }}</div>
                            <div>Total Piutang: {{ formatRp(selectedCustomer.total_piutang) }}</div>
                            <div>Sisa Limit: {{ formatRp(availableCreditLimit) }}</div>
                        </div>
                        <div v-if="creditLimitExceeded" class="p-2.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-xs">
                            Peringatan: Sisa piutang melebihi sisa limit kredit customer!
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Jatuh Tempo</label>
                            <input v-model="form.due_date" type="date" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Uang Muka (DP)</label>
                            <input v-model.number="form.down_payment" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs text-right" />
                        </div>
                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800 text-xs flex justify-between font-semibold">
                            <span>Sisa Piutang:</span>
                            <span class="text-rose-600">{{ formatRp(creditRemaining) }}</span>
                        </div>
                    </template>

                    <template v-else>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="form.payment_method = 'cash'" class="py-1.5 rounded-lg text-xs font-medium border" :class="form.payment_method === 'cash' ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'border-gray-300 dark:border-gray-700'">Tunai</button>
                            <button type="button" @click="form.payment_method = 'transfer'" class="py-1.5 rounded-lg text-xs font-medium border" :class="form.payment_method === 'transfer' ? 'bg-[#435ebe] text-white border-[#435ebe]' : 'border-gray-300 dark:border-gray-700'">Transfer</button>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Jumlah Bayar</label>
                            <input v-model.number="form.payment_amount" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm text-right font-semibold" />
                        </div>
                        <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 flex justify-between items-center text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Kembalian:</span>
                            <span class="font-bold text-emerald-600">{{ formatRp(changeAmount) }}</span>
                        </div>
                        <div>
                            <div class="text-[11px] text-gray-400 mb-1.5">Nominal Cepat</div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="addQuickAmount(10000)" class="px-2.5 py-1 rounded border border-gray-300 dark:border-gray-700 text-xs">10rb</button>
                                <button type="button" @click="addQuickAmount(20000)" class="px-2.5 py-1 rounded border border-gray-300 dark:border-gray-700 text-xs">20rb</button>
                                <button type="button" @click="addQuickAmount(50000)" class="px-2.5 py-1 rounded border border-gray-300 dark:border-gray-700 text-xs">50rb</button>
                                <button type="button" @click="addQuickAmount(100000)" class="px-2.5 py-1 rounded border border-gray-300 dark:border-gray-700 text-xs">100rb</button>
                                <button type="button" @click="setExactAmount" class="px-2.5 py-1 rounded border border-[#435ebe] text-[#435ebe] text-xs font-medium">Uang Pas</button>
                            </div>
                        </div>
                    </template>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || form.items.length === 0"
                    class="w-full py-3 rounded-xl bg-[#435ebe] hover:bg-[#384ea3] disabled:opacity-50 text-white font-bold text-sm shadow-sm transition"
                >
                    Proses Transaksi
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
