<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    public const AVAILABLE_ABILITIES = [
        ['key' => '*', 'label' => 'Full Access (*)', 'desc' => 'Akses penuh seluruh endpoint mobile sesuai role user'],
        ['key' => 'dashboard:read', 'label' => 'Dashboard Read', 'desc' => 'Ringkasan penjualan, grafik & saldo POS'],
        ['key' => 'items:read', 'label' => 'Barang Read', 'desc' => 'Lihat daftar, cari, kategori & stok menipis'],
        ['key' => 'items:write', 'label' => 'Barang Write', 'desc' => 'Tambah, ubah & hapus barang (khusus Admin)'],
        ['key' => 'services:read', 'label' => 'Jasa Read', 'desc' => 'Lihat & cari daftar jasa servis'],
        ['key' => 'services:write', 'label' => 'Jasa Write', 'desc' => 'Tambah, ubah & hapus jasa (khusus Admin)'],
        ['key' => 'transactions:read', 'label' => 'Transaksi Read', 'desc' => 'Lihat riwayat & ringkasan transaksi harian'],
        ['key' => 'transactions:write', 'label' => 'Transaksi Write', 'desc' => 'Buat transaksi POS baru dari mobile app'],
        ['key' => 'service-orders:read', 'label' => 'Service Order Read', 'desc' => 'Lihat daftar & detail work order'],
        ['key' => 'service-orders:write', 'label' => 'Service Order Write', 'desc' => 'Buat work order & update status pengerjaan'],
        ['key' => 'receivables:read', 'label' => 'Piutang Read', 'desc' => 'Lihat piutang, aging, jatuh tempo & riwayat bayar'],
        ['key' => 'receivables:write', 'label' => 'Piutang Write', 'desc' => 'Catat pembayaran angsuran / pelunasan piutang'],
        ['key' => 'customers:read', 'label' => 'Customer Read', 'desc' => 'Lihat & cari data customer beserta kreditnya'],
    ];

    public function index(Request $request): Response
    {
        $usersById = User::all(['id', 'name', 'username', 'role'])->keyBy('id');

        $tokens = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (PersonalAccessToken $t) use ($usersById) {
                $owner = $usersById->get($t->tokenable_id);
                $isExpired = $t->expires_at !== null && $t->expires_at->isPast();

                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'user_id' => $t->tokenable_id,
                    'user_name' => $owner?->name ?? 'User Dihapus',
                    'user_username' => $owner?->username ?? '-',
                    'user_role' => $owner?->role ?? '-',
                    'abilities' => $t->abilities ?? ['*'],
                    'last_used_at' => $t->last_used_at?->toDateTimeString(),
                    'expires_at' => $t->expires_at?->toDateTimeString(),
                    'created_at' => $t->created_at?->toDateTimeString(),
                    'is_expired' => $isExpired,
                ];
            })
            ->values();

        return Inertia::render('Settings/ApiTokens', [
            'tokens' => $tokens,
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'username', 'role']),
            'availableAbilities' => self::AVAILABLE_ABILITIES,
            'apiBaseUrl' => url('/api'),
            'newToken' => $request->session()->get('new_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string'],
            'expiry_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ]);

        $owner = User::findOrFail($validated['user_id']);
        $abilities = in_array('*', $validated['abilities'], true) ? ['*'] : array_values($validated['abilities']);
        $expiryDays = (int) ($validated['expiry_days'] ?? 30);
        $expiresAt = $expiryDays > 0 ? now()->addDays($expiryDays) : null;

        $created = $owner->createToken($validated['name'], $abilities, $expiresAt);

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => 'create',
            'module' => 'api_tokens',
            'description' => "Membuat API Token '{$validated['name']}' untuk {$owner->username}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('settings.api-tokens')
            ->with('success', "Token API '{$validated['name']}' berhasil dibuat. Salin token sekarang.")
            ->with('new_token', [
                'name' => $validated['name'],
                'owner' => "{$owner->name} (@{$owner->username})",
                'plain_text' => $created->plainTextToken,
                'expires_at' => $expiresAt?->toDateTimeString(),
            ]);
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $token = PersonalAccessToken::find($tokenId);
        if (! $token) {
            return back()->with('error', 'Token tidak ditemukan.');
        }

        $name = $token->name;
        $token->delete();

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => 'delete',
            'module' => 'api_tokens',
            'description' => "Mencabut API Token '{$name}' (#{$tokenId})",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Token API '{$name}' berhasil dicabut.");
    }

    public function pruneExpired(Request $request): RedirectResponse
    {
        $deleted = PersonalAccessToken::whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();

        return back()->with('success', "{$deleted} token yang sudah kadaluarsa berhasil dibersihkan.");
    }
}
