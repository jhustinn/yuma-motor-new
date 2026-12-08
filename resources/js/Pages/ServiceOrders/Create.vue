<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DatePicker from '@/Components/DatePicker.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

const props = defineProps({
    items: Array,
    services: Array,
    customers: Array,
    mechanics: Array,
});

const search = ref('');
const plateHistory = ref([]);
const loadingHistory = ref(false);
const historyChecked = ref(false);

const form = useForm({
    customer_id: '',
    customer_name: '',
    customer_phone: '',
    customer_type: 'biasa',
    vehicle_plate: '',
    vehicle_type: '',
    odometer_km: '',
    mechanic_id: '',
    next_service_date: new Date(Date.now() + 60 * 86400000).toISOString().slice(0, 10),
    keluhan: '',
    discount_type: 'none',
    discount_value: 0,
    payment_method: 'cash',
    payment_status: 'lunas',
    payment_amount: 0,
    down_payment: 0,
    due_date: '',
    items: [],
});

const mechanicOptions = computed(() => [
    { value: '', label: '-- Pilih Mekanik (Opsional) --' },
    ...(props.mechanics || []).map((m) => ({ value: m.id, label: m.specialty ? `${m.name} (${m.specialty})` : m.name })),
]);

const checkPlateHistory = async () => {
    if (!form.vehicle_plate.trim()) return;
    loadingHistory.value = true;
    historyChecked.value = true;
    try {
        const res = await axios.get(route('service-orders.vehicle-history'), { params: { plate: form.vehicle_plate } });
        plateHistory.value = res.data || [];
    } catch {
        plateHistory.value = [];
    } finally {
        loadingHistory.value = false;
    }
};

const onSelectCustomer = () => {
    const cust = props.customers.find((c) => c.id === Number(form.customer_id));
    if (cust) {
        form.customer_name = cust.name;
        form.customer_phone = cust.phone || '';
        form.customer_type = cust.customer_type;
        if (!form.vehicle_type && cust.vehicle_info) {
            form.vehicle_type = cust.vehicle_info;
        }
    }
};

const addPart = (item) => {
    if (item.stock <= 0) return;
    const existing = form.items.find((l) => l.item_type === 'part' && l.item_id === item.id);
    if (existing) {
        if (existing.quantity < item.stock) existing.quantity += 1;
        return;
    }
    form.items.push({
        item_type: 'part',
        item_id: item.id,
        name: item.name,
        price_ecer: item.harga_ecer,
        price_bengkel: item.harga_bengkel,
        max_stock: item.stock,
        quantity: 1,
    });
};

const addService = (srv) => {
    const existing = form.items.find((l) => l.item_type === 'service' && l.item_id === srv.id);
    if (existing) {
        existing.quantity += 1;
        return;
    }
    form.items.push({
        item_type: 'service',
        item_id: srv.id,
        name: srv.name,
        price_ecer: srv.harga_jual,
        price_bengkel: srv.harga_jual,
        max_stock: 999,
        quantity: 1,
    });
};

const linePrice = (l) => (l.item_type === 'service' ? Number(l.price_ecer) : form.customer_type === 'bengkel' ? Number(l.price_bengkel) : Number(l.price_ecer));
const subtotal = computed(() => form.items.reduce((s, l) => s + linePrice(l) * l.quantity, 0));
const total = computed(() => {
    const val = Number(form.discount_value || 0);
    const disc = form.discount_type === 'rupiah' ? val : form.discount_type === 'percent' ? subtotal.value * (val / 100) : 0;
    return Math.max(0, subtotal.value - Math.min(subtotal.value, disc));
});

const submit = () => {
    if (form.payment_status === 'lunas' && Number(form.payment_amount) === 0) {
        form.payment_amount = total.value;
    }
    form.post(route('service-orders.store'));
};

const formatRp = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val || 0));
</script>

<template>
    <Head title="Buat Work Order" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('service-orders.index')" class="text-sm text-slate-500 hover:text-slate-800">← Kembali</Link>
                <h2 class="text-lg font-semibold text-slate-800">Buat Service Order Baru</h2>
            </div>
        </template>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pilih Pelanggan Terdaftar (Opsional)</label>
                        <SelectInput
                            v-model="form.customer_id"
                            :searchable="true"
                            :options="[{ value: '', label: '-- Input Manual --' }, ...customers.map((c) => ({ value: c.id, label: `${c.name} (${c.customer_type})` }))]"
                            @change="onSelectCustomer"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nama Pelanggan</label>
                        <input v-model="form.customer_name" type="text" required class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">No. HP</label>
                        <input v-model="form.customer_phone" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Plat Nomor</label>
                        <div class="mt-1 flex gap-1.5">
                            <input v-model="form.vehicle_plate" type="text" required placeholder="B 1234 XYZ" class="w-full rounded-lg border-slate-300 text-sm uppercase" />
                            <button
                                type="button"
                                class="px-2.5 py-1.5 rounded-lg bg-[#435ebe] hover:bg-[#364fa8] text-white text-xs font-semibold shrink-0"
                                @click="checkPlateHistory"
                            >
                                {{ loadingHistory ? '...' : 'Riwayat' }}
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Tipe Motor</label>
                        <input v-model="form.vehicle_type" type="text" placeholder="Vario 160 / NMAX" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Odometer (KM)</label>
                        <input v-model.number="form.odometer_km" type="number" min="0" placeholder="Contoh: 18500" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mekanik Penanggung Jawab</label>
                        <SelectInput v-model="form.mechanic_id" :options="mechanicOptions" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jadwal Servis Berikutnya</label>
                        <DatePicker v-model="form.next_service_date" />
                    </div>
                    <div class="sm:col-span-2" v-if="historyChecked">
                        <div class="p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-xs space-y-1.5">
                            <div class="font-bold text-[#435ebe]">Riwayat Servis Plat {{ form.vehicle_plate.toUpperCase() }} ({{ plateHistory.length }})</div>
                            <div v-if="plateHistory.length === 0" class="text-slate-500">Belum ada riwayat servis sebelumnya untuk plat ini.</div>
                            <div v-for="h in plateHistory.slice(0, 3)" :key="h.id" class="border-t border-indigo-100 pt-1.5">
                                <div class="flex justify-between font-semibold">
                                    <span>{{ h.wo_number }} • {{ formatDate(h.order_date) }}</span>
                                    <span>{{ h.odometer_km ? `${Number(h.odometer_km).toLocaleString('id-ID')} km` : '-' }}</span>
                                </div>
                                <div class="text-slate-600">{{ h.keluhan || '-' }} ({{ (h.items || []).map((x) => x.item_name).join(', ') }})</div>
                            </div>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700">Keluhan / Catatan Servis</label>
                        <textarea v-model="form.keluhan" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="font-semibold text-slate-800 text-sm">Tambah Jasa &amp; Sparepart</h3>
                        <input v-model="search" type="text" placeholder="Filter jasa/part..." class="rounded-lg border-slate-300 text-xs w-48" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 uppercase mb-2">Jasa</div>
                            <div class="space-y-1.5 max-h-56 overflow-y-auto">
                                <button
                                    v-for="s in services.filter((x) => !search || x.name.toLowerCase().includes(search.toLowerCase()))"
                                    :key="s.id"
                                    type="button"
                                    class="w-full text-left px-3 py-2 rounded-lg border border-slate-200 hover:border-amber-400 text-xs flex justify-between"
                                    @click="addService(s)"
                                >
                                    <span class="font-medium">{{ s.name }}</span>
                                    <span class="font-semibold text-emerald-700">{{ formatRp(s.harga_jual) }}</span>
                                </button>
                            </div>
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-slate-500 uppercase mb-2">Sparepart</div>
                            <div class="space-y-1.5 max-h-56 overflow-y-auto">
                                <button
                                    v-for="i in items.filter((x) => !search || x.name.toLowerCase().includes(search.toLowerCase()))"
                                    :key="i.id"
                                    type="button"
                                    :disabled="i.stock <= 0"
                                    class="w-full text-left px-3 py-2 rounded-lg border border-slate-200 hover:border-amber-400 disabled:opacity-40 text-xs flex justify-between"
                                    @click="addPart(i)"
                                >
                                    <span class="font-medium truncate">{{ i.name }} ({{ i.stock }})</span>
                                    <span class="font-semibold text-amber-700">{{ formatRp(form.customer_type === 'bengkel' ? i.harga_bengkel : i.harga_ecer) }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 space-y-4">
                    <h3 class="font-semibold text-slate-800">Rincian Work Order</h3>
                    <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                        <div v-if="form.items.length === 0" class="py-6 text-center text-sm text-slate-400">Belum ada jasa/part dipilih</div>
                        <div v-for="(line, idx) in form.items" :key="`${line.item_type}-${line.item_id}`" class="py-2 flex items-center justify-between gap-2 text-sm">
                            <div class="flex-1 min-w-0">
                                <div class="font-medium truncate">{{ line.name }}</div>
                                <div class="text-xs text-slate-400 uppercase">{{ line.item_type }} • {{ formatRp(linePrice(line)) }}</div>
                            </div>
                            <input v-model.number="line.quantity" type="number" min="1" :max="line.max_stock" class="w-14 rounded border-slate-300 text-xs text-center" />
                            <div class="w-24 text-right font-semibold">{{ formatRp(linePrice(line) * line.quantity) }}</div>
                            <button type="button" class="text-rose-500 text-xs" @click="form.items.splice(idx, 1)">✕</button>
                        </div>
                    </div>

                    <div class="pt-3 border-t flex justify-between font-bold text-lg">
                        <span>Total</span>
                        <span>{{ formatRp(total) }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-2 border-t">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Metode</label>
                            <SelectInput
                                v-model="form.payment_method"
                                :options="[
                                    { value: 'cash', label: 'Cash' },
                                    { value: 'transfer', label: 'Transfer' },
                                ]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Status Bayar</label>
                            <SelectInput
                                v-model="form.payment_status"
                                :options="[
                                    { value: 'lunas', label: 'Lunas' },
                                    { value: 'kredit', label: 'Kredit' },
                                ]"
                            />
                        </div>
                        <div v-if="form.payment_status === 'lunas'" class="col-span-2">
                            <label class="block text-xs font-medium text-slate-700">Jumlah Bayar</label>
                            <input v-model.number="form.payment_amount" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                        </div>
                        <template v-else>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">DP</label>
                                <input v-model.number="form.down_payment" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Jatuh Tempo</label>
                                <DatePicker v-model="form.due_date" :clearable="false" />
                            </div>
                        </template>
                    </div>

                    <button type="submit" :disabled="form.processing || form.items.length === 0" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-slate-950 font-bold text-sm">
                        Simpan Work Order
                    </button>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
