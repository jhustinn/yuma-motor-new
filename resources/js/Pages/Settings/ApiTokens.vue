<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import SelectInput from '@/Components/SelectInput.vue';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    tokens: Array,
    users: Array,
    availableAbilities: Array,
    apiBaseUrl: String,
    newToken: { type: Object, default: null },
});

const activeTab = ref('tokens'); // tokens | docs
const showCreateModal = ref(false);
const copiedNew = ref(false);
const copiedBaseUrl = ref(false);

const form = useForm({
    user_id: props.users?.[0]?.id || '',
    name: '',
    abilities: ['*'],
    expiry_days: 30,
});

const isFullAccess = computed(() => form.abilities.includes('*'));

const toggleAbility = (key) => {
    if (key === '*') {
        form.abilities = form.abilities.includes('*') ? ['dashboard:read', 'items:read'] : ['*'];
        return;
    }
    const filtered = form.abilities.filter((a) => a !== '*');
    const idx = filtered.indexOf(key);
    if (idx >= 0) {
        filtered.splice(idx, 1);
    } else {
        filtered.push(key);
    }
    form.abilities = filtered;
};

const submitCreate = () => {
    form.post(route('settings.api-tokens.store'), {
        onSuccess: () => {
            showCreateModal.value = false;
            form.name = '';
            form.abilities = ['*'];
            form.expiry_days = 30;
            copiedNew.value = false;
        },
    });
};

const revokeToken = (t) => {
    if (confirm(`Cabut token "${t.name}" (${t.user_name})? Aplikasi mobile yang menggunakan token ini akan langsung ter-logout.`)) {
        router.delete(route('settings.api-tokens.destroy', t.id));
    }
};

const pruneExpired = () => {
    router.delete(route('settings.api-tokens.prune'));
};

const copyText = async (text, targetRef) => {
    try {
        await navigator.clipboard.writeText(text);
        targetRef.value = true;
        setTimeout(() => (targetRef.value = false), 2000);
    } catch {
        // ignore
    }
};

const stats = computed(() => {
    const all = props.tokens || [];
    const expired = all.filter((t) => t.is_expired).length;
    const active = all.length - expired;
    const usedRecently = all.filter((t) => {
        if (!t.last_used_at) return false;
        return Date.now() - new Date(t.last_used_at).getTime() <= 24 * 60 * 60 * 1000;
    }).length;
    return { total: all.length, active, expired, usedRecently };
});

// Quick API Tester
const testTokenInput = ref(props.newToken?.plain_text || '');
const testEndpoint = ref('/auth/profile');
const testLoading = ref(false);
const testResult = ref(null);

const runApiTest = async () => {
    const token = (testTokenInput.value || props.newToken?.plain_text || '').trim();
    if (!token) {
        testResult.value = { status: 400, body: { status: false, message: 'Masukkan Bearer Token terlebih dahulu.' } };
        return;
    }
    testLoading.value = true;
    try {
        const res = await fetch(`${props.apiBaseUrl}${testEndpoint.value}`, {
            headers: {
                Accept: 'application/json',
                Authorization: `Bearer ${token}`,
            },
        });
        const json = await res.json();
        testResult.value = { status: res.status, body: json };
    } catch (e) {
        testResult.value = { status: 500, body: { status: false, message: e.message } };
    } finally {
        testLoading.value = false;
    }
};

const apiEndpoints = [
    { group: 'Auth & Token', method: 'POST', path: '/auth/login', auth: 'Public', desc: 'Login mobile (username, password, device_name?) -> Sanctum Bearer Token' },
    { group: 'Auth & Token', method: 'GET', path: '/auth/profile', auth: 'Bearer', desc: 'Profil user & detail token aktif' },
    { group: 'Auth & Token', method: 'POST', path: '/auth/refresh', auth: 'Bearer', desc: 'Perbarui token (cabut lama, terbitkan baru)' },
    { group: 'Auth & Token', method: 'POST', path: '/auth/logout', auth: 'Bearer', desc: 'Logout & cabut token aktif' },
    { group: 'Dashboard', method: 'GET', path: '/dashboard', auth: 'dashboard:read', desc: 'Ringkasan hari ini, bulan ini, low stock, saldo POS' },
    { group: 'Dashboard', method: 'GET', path: '/dashboard/sales-chart', auth: 'dashboard:read', desc: 'Grafik penjualan harian (?days=7)' },
    { group: 'Dashboard', method: 'GET', path: '/dashboard/quick-stats', auth: 'dashboard:read', desc: 'Statistik cepat & pertumbuhan omzet' },
    { group: 'Barang', method: 'GET', path: '/items', auth: 'items:read', desc: 'Daftar barang (?category_id, ?search, ?low_stock)' },
    { group: 'Barang', method: 'GET', path: '/items/search', auth: 'items:read', desc: 'Pencarian cepat POS (?q=...)' },
    { group: 'Barang', method: 'GET', path: '/items/categories', auth: 'items:read', desc: 'Daftar kategori barang' },
    { group: 'Barang', method: 'GET', path: '/items/low-stock', auth: 'items:read', desc: 'Barang dengan stok <= minimum' },
    { group: 'Barang', method: 'GET', path: '/items/{id}', auth: 'items:read', desc: 'Detail barang & rincian HPP' },
    { group: 'Barang', method: 'POST', path: '/items/create', auth: 'items:write (Admin)', desc: 'Tambah barang baru' },
    { group: 'Barang', method: 'PUT', path: '/items/{id}/update', auth: 'items:write (Admin)', desc: 'Update barang' },
    { group: 'Barang', method: 'DELETE', path: '/items/{id}/delete', auth: 'items:write (Admin)', desc: 'Hapus barang (stok 0)' },
    { group: 'Jasa', method: 'GET', path: '/services', auth: 'services:read', desc: 'Daftar jasa servis (?search=...)' },
    { group: 'Jasa', method: 'GET', path: '/services/search', auth: 'services:read', desc: 'Pencarian cepat jasa (?q=...)' },
    { group: 'Jasa', method: 'POST', path: '/services/create', auth: 'services:write (Admin)', desc: 'Tambah jasa servis baru' },
    { group: 'Transaksi POS', method: 'GET', path: '/transactions', auth: 'transactions:read', desc: 'Riwayat transaksi (?date_from, ?date_to, ?limit)' },
    { group: 'Transaksi POS', method: 'GET', path: '/transactions/today', auth: 'transactions:read', desc: 'Ringkasan transaksi hari ini' },
    { group: 'Transaksi POS', method: 'POST', path: '/transactions/create', auth: 'transactions:write', desc: 'Buat transaksi POS baru & potong stok' },
    { group: 'Transaksi POS', method: 'GET', path: '/transactions/{id}', auth: 'transactions:read', desc: 'Detail transaksi & daftar item' },
    { group: 'Service Order', method: 'GET', path: '/service-orders', auth: 'service-orders:read', desc: 'Daftar work order (?status, ?date_from, ?date_to)' },
    { group: 'Service Order', method: 'GET', path: '/service-orders/active', auth: 'service-orders:read', desc: 'Work order aktif (pending / in_progress)' },
    { group: 'Service Order', method: 'POST', path: '/service-orders/create', auth: 'service-orders:write', desc: 'Buat work order servis baru' },
    { group: 'Service Order', method: 'PUT', path: '/service-orders/{id}/status', auth: 'service-orders:write', desc: 'Update status WO (otomatis potong stok saat completed)' },
    { group: 'Piutang', method: 'GET', path: '/receivables', auth: 'receivables:read', desc: 'Daftar piutang (?status, ?customer_id)' },
    { group: 'Piutang', method: 'GET', path: '/receivables/summary', auth: 'receivables:read', desc: 'Ringkasan piutang & aging bucket' },
    { group: 'Piutang', method: 'GET', path: '/receivables/overdue', auth: 'receivables:read', desc: 'Daftar piutang jatuh tempo' },
    { group: 'Piutang', method: 'POST', path: '/receivables/{id}/payment', auth: 'receivables:write', desc: 'Catat pembayaran angsuran/lunas piutang' },
    { group: 'Customer', method: 'GET', path: '/customers', auth: 'customers:read', desc: 'Daftar customer (?search, ?has_piutang)' },
    { group: 'Customer', method: 'GET', path: '/customers/{id}', auth: 'customers:read', desc: 'Detail customer, limit kredit & piutang aktif' },
];
</script>

<template>
    <Head title="API & Token Mobile Apps" />
    <AuthenticatedLayout title="API & Token Mobile Apps (Sanctum)">
        <div class="flex flex-col flex-1 min-h-0 space-y-4">
            <!-- Summary Cards -->
            <div class="shrink-0 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                    <div class="text-xs text-gray-500">Token Aktif</div>
                    <div class="text-2xl font-bold text-[#435ebe] dark:text-indigo-400 mt-1">{{ stats.active }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                    <div class="text-xs text-gray-500">Aktif 24 Jam Terakhir</div>
                    <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ stats.usedRecently }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                    <div class="text-xs text-gray-500">Token Kadaluarsa</div>
                    <div class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">{{ stats.expired }}</div>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm">
                    <div class="text-xs text-gray-500">Base URL Mobile API</div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <code class="text-xs font-mono bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded truncate flex-1">{{ apiBaseUrl }}</code>
                        <button
                            type="button"
                            class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-[11px] font-medium shrink-0"
                            @click="copyText(apiBaseUrl, copiedBaseUrl)"
                        >
                            {{ copiedBaseUrl ? 'Disalin!' : 'Salin' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Newly Created Plaintext Token Banner -->
            <div
                v-if="newToken?.plain_text"
                class="shrink-0 rounded-xl border-2 border-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 p-4 shadow-sm space-y-2"
            >
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-emerald-800 dark:text-emerald-300">
                            🔑 Token Baru Berhasil Dibuat: {{ newToken.name }}
                        </h4>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">
                            Pemilik: <strong>{{ newToken.owner }}</strong> •
                            Salin token ini sekarang karena <strong>tidak akan ditampilkan lagi</strong> setelah halaman dimuat ulang.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                        @click="copyText(newToken.plain_text, copiedNew)"
                    >
                        {{ copiedNew ? '✓ Token Disalin' : '📋 Salin Bearer Token' }}
                    </button>
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-emerald-200 dark:border-emerald-800 font-mono text-xs break-all select-all text-gray-900 dark:text-gray-100">
                    {{ newToken.plain_text }}
                </div>
            </div>

            <!-- Toolbar & Tabs -->
            <div class="shrink-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5 shadow-sm flex flex-wrap justify-between items-center gap-3">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                        :class="
                            activeTab === 'tokens'
                                ? 'bg-[#435ebe] text-white'
                                : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200'
                        "
                        @click="activeTab = 'tokens'"
                    >
                        Daftar Token ({{ tokens.length }})
                    </button>
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                        :class="
                            activeTab === 'docs'
                                ? 'bg-[#435ebe] text-white'
                                : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200'
                        "
                        @click="activeTab = 'docs'"
                    >
                        Dokumentasi &amp; Test API Mobile
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        v-if="stats.expired > 0"
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/20 text-xs font-medium"
                        @click="pruneExpired"
                    >
                        Bersihkan Kadaluarsa ({{ stats.expired }})
                    </button>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] text-white text-xs font-semibold shadow-sm"
                        @click="showCreateModal = true"
                    >
                        + Buat Token API Baru
                    </button>
                </div>
            </div>

            <!-- TAB 1: Token Table -->
            <div
                v-if="activeTab === 'tokens'"
                class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto"
            >
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-300 shadow-sm">
                        <tr>
                            <th class="px-4 py-3 text-left">Nama Perangkat / Token</th>
                            <th class="px-4 py-3 text-left">Pengguna</th>
                            <th class="px-4 py-3 text-left">Hak Akses (Abilities)</th>
                            <th class="px-4 py-3 text-left">Terakhir Dipakai</th>
                            <th class="px-4 py-3 text-left">Kadaluarsa</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                        <tr v-if="!tokens.length">
                            <td colspan="7" class="px-4 py-10 text-center text-gray-500">
                                Belum ada API Token terdaftar. Login lewat Mobile App (<code>POST /api/auth/login</code>) atau buat token manual di tombol <strong>+ Buat Token API Baru</strong>.
                            </td>
                        </tr>
                        <tr v-for="t in tokens" :key="t.id" class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ t.name }}</div>
                                <div class="text-[11px] text-gray-400">Dibuat: {{ formatDateTime(t.created_at) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ t.user_name }}</div>
                                <div class="text-gray-500 font-mono">@{{ t.user_username }} • {{ t.user_role }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-xs">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="ab in t.abilities"
                                        :key="ab"
                                        class="px-1.5 py-0.5 rounded text-[10px] font-mono font-medium"
                                        :class="
                                            ab === '*'
                                                ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300'
                                                : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                        "
                                    >
                                        {{ ab }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                {{ t.last_used_at ? formatDateTime(t.last_used_at) : 'Belum pernah' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                {{ t.expires_at ? formatDateTime(t.expires_at) : 'Tidak kadaluarsa' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="
                                        t.is_expired
                                            ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300'
                                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                    "
                                >
                                    {{ t.is_expired ? 'KADALUARSA' : 'AKTIF' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-900/30 dark:text-rose-300 font-medium"
                                    @click="revokeToken(t)"
                                >
                                    Cabut Token
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- TAB 2: API Docs & Tester -->
            <div v-else class="flex-1 min-h-0 flex flex-col space-y-4 overflow-hidden">
                <!-- Interactive Quick Tester -->
                <div class="shrink-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm space-y-3">
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Uji Coba Endpoint Mobile API (Live Tester)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                        <div class="md:col-span-5">
                            <input
                                v-model="testTokenInput"
                                type="text"
                                placeholder="Tempel Bearer Token di sini (misal: 1|abc123...)"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs font-mono py-1.5"
                            />
                        </div>
                        <div class="md:col-span-4">
                            <SelectInput
                                v-model="testEndpoint"
                                size="sm"
                                :options="[
                                    { value: '/auth/profile', label: 'GET /api/auth/profile' },
                                    { value: '/dashboard', label: 'GET /api/dashboard' },
                                    { value: '/dashboard/quick-stats', label: 'GET /api/dashboard/quick-stats' },
                                    { value: '/items?low_stock=1', label: 'GET /api/items?low_stock=1' },
                                    { value: '/services', label: 'GET /api/services' },
                                    { value: '/transactions/today', label: 'GET /api/transactions/today' },
                                    { value: '/service-orders/active', label: 'GET /api/service-orders/active' },
                                    { value: '/receivables/summary', label: 'GET /api/receivables/summary' },
                                    { value: '/customers', label: 'GET /api/customers' },
                                ]"
                            />
                        </div>
                        <div class="md:col-span-3">
                            <button
                                type="button"
                                :disabled="testLoading"
                                class="w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold"
                                @click="runApiTest"
                            >
                                {{ testLoading ? 'Menguji...' : '▶ Kirim Request GET' }}
                            </button>
                        </div>
                    </div>

                    <div v-if="testResult" class="rounded-lg bg-slate-950 text-slate-100 p-3 text-xs font-mono max-h-44 overflow-auto">
                        <div class="text-emerald-400 font-bold mb-1">HTTP {{ testResult.status }}</div>
                        <pre class="whitespace-pre-wrap">{{ JSON.stringify(testResult.body, null, 2) }}</pre>
                    </div>
                </div>

                <!-- Endpoints Reference Table -->
                <div class="flex-1 min-h-0 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase shadow-sm">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Modul</th>
                                <th class="px-4 py-2.5 text-left">Method</th>
                                <th class="px-4 py-2.5 text-left">Endpoint</th>
                                <th class="px-4 py-2.5 text-left">Scope / Izin</th>
                                <th class="px-4 py-2.5 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(ep, idx) in apiEndpoints" :key="idx" class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                                <td class="px-4 py-2 font-semibold text-gray-700 dark:text-gray-300">{{ ep.group }}</td>
                                <td class="px-4 py-2">
                                    <span
                                        class="px-2 py-0.5 rounded font-mono font-bold text-[10px]"
                                        :class="
                                            ep.method === 'GET'
                                                ? 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300'
                                                : ep.method === 'POST' || ep.method === '/POST'
                                                  ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                                                  : ep.method === 'PUT'
                                                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                                    : 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300'
                                        "
                                    >
                                        {{ ep.method.replace('/', '') }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 font-mono text-[#435ebe] dark:text-indigo-400">/api{{ ep.path }}</td>
                                <td class="px-4 py-2 font-mono text-gray-500">{{ ep.auth }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ ep.desc }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Token Modal -->
        <Modal :show="showCreateModal" max-width="xl" @close="showCreateModal = false">
            <div class="p-6 space-y-4">
                <div class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Buat Token API Mobile App</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-600 text-sm" @click="showCreateModal = false">✕</button>
                </div>

                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Pengguna Pemilik</label>
                            <SelectInput
                                v-model="form.user_id"
                                required
                                :searchable="true"
                                :options="users.map((u) => ({ value: u.id, label: `${u.name} (@${u.username} - ${u.role})` }))"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Masa Berlaku</label>
                            <SelectInput
                                v-model="form.expiry_days"
                                :options="[
                                    { value: 7, label: '7 Hari (Default Mobile Login)' },
                                    { value: 30, label: '30 Hari' },
                                    { value: 90, label: '90 Hari' },
                                    { value: 365, label: '1 Tahun' },
                                    { value: 0, label: 'Tidak Kadaluarsa (Permanen)' },
                                ]"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                            Nama Perangkat / Aplikasi <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Contoh: Android Kasir Bengkel 1 / Flutter Owner App"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 text-xs"
                        />
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">Hak Akses Token (Abilities)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-1">
                            <label
                                v-for="ab in availableAbilities"
                                :key="ab.key"
                                class="flex items-start gap-2 p-2 rounded-lg border cursor-pointer text-xs transition-colors"
                                :class="
                                    form.abilities.includes(ab.key) || (isFullAccess && ab.key !== '*')
                                        ? 'border-[#435ebe] bg-indigo-50/60 dark:bg-indigo-950/30'
                                        : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800'
                                "
                            >
                                <input
                                    type="checkbox"
                                    :checked="form.abilities.includes(ab.key) || (isFullAccess && ab.key !== '*')"
                                    :disabled="isFullAccess && ab.key !== '*'"
                                    class="mt-0.5 rounded border-gray-300 text-[#435ebe] focus:ring-[#435ebe]"
                                    @change="toggleAbility(ab.key)"
                                />
                                <div>
                                    <div class="font-semibold text-gray-900 dark:text-gray-100">{{ ab.label }}</div>
                                    <div class="text-[11px] text-gray-500">{{ ab.desc }}</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-medium"
                            @click="showCreateModal = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing || !form.abilities.length"
                            class="px-4 py-2 rounded-lg bg-[#435ebe] hover:bg-[#384ea3] disabled:opacity-50 text-white text-xs font-semibold"
                        >
                            {{ form.processing ? 'Membuat...' : 'Generate Token API' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
