<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    use ApiResponse;

    public function login(Request $request): JsonResponse
    {
        $username = trim((string) ($request->input('username') ?? $request->input('email') ?? ''));
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            return $this->fail('Field wajib diisi: username, password', 400);
        }

        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return $this->fail('Username atau password salah', 401);
        }

        if (! $user->is_active) {
            return $this->fail('Akun user tidak aktif', 401);
        }

        $deviceName = trim((string) ($request->input('device_name') ?: 'mobile-app'));
        $ttlDays = max(1, min(365, (int) ($request->input('expires_in_days') ?: 7)));
        $expiresAt = now()->addDays($ttlDays);

        $abilities = $user->isAdmin()
            ? ['*']
            : [
                'dashboard:read',
                'items:read',
                'services:read',
                'transactions:read',
                'transactions:write',
                'service-orders:read',
                'service-orders:write',
                'receivables:read',
                'receivables:write',
                'customers:read',
            ];

        $newToken = $user->createToken($deviceName, $abilities, $expiresAt);

        $user->update(['last_login' => now()]);

        $request->setUserResolver(fn () => $user);
        $this->logApiActivity($request, 'login', 'auth', "Login mobile app ({$deviceName})");

        return $this->ok([
            'token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'abilities' => $abilities,
            'user' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 'Login berhasil');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->fail('Token tidak valid', 401);
        }

        $this->logApiActivity($request, 'logout', 'auth', "Logout mobile app ({$user->username})");

        $user->currentAccessToken()?->delete();

        return $this->ok(null, 'Logout berhasil');
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            return $this->fail('User tidak aktif', 401);
        }

        $token = $user->currentAccessToken();

        return $this->ok([
            'id' => (int) $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'last_login' => $user->last_login?->toDateTimeString(),
            'token' => $token ? [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'last_used_at' => $token->last_used_at?->toDateTimeString(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            return $this->fail('User tidak aktif', 401);
        }

        $current = $user->currentAccessToken();
        $deviceName = $current?->name ?: 'mobile-app';
        $abilities = $current?->abilities ?: ['*'];
        $expiresAt = now()->addDays(7);

        $current?->delete();
        $newToken = $user->createToken($deviceName, $abilities, $expiresAt);

        return $this->ok([
            'token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ], 'Token berhasil diperbarui');
    }
}
