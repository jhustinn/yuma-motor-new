<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait ApiResponse
{
    protected function ok(mixed $data = null, string $message = '', int $code = 200, array $extra = []): JsonResponse
    {
        $payload = ['status' => true];
        if ($message !== '') {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }
        foreach ($extra as $k => $v) {
            $payload[$k] = $v;
        }

        return response()->json($payload, $code);
    }

    protected function fail(string $message, int $code = 400, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'status' => false,
            'message' => $message,
        ], $extra), $code);
    }

    protected function formatCurrency(float|int|string|null $amount): array
    {
        $val = (float) ($amount ?? 0);

        return [
            'raw' => $val,
            'formatted' => 'Rp ' . number_format($val, 0, ',', '.'),
        ];
    }

    protected function requireAbility(Request $request, string $ability): ?JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            return $this->fail('User tidak aktif atau tidak terautentikasi.', 401);
        }

        $token = $user->currentAccessToken();
        if ($token && ! $user->tokenCan('*') && ! $user->tokenCan($ability)) {
            return $this->fail("Token tidak memiliki izin '{$ability}'.", 403);
        }

        return null;
    }

    protected function requireAdmin(Request $request, string $message = 'Akses ditolak. Hanya admin yang diizinkan.'): ?JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return $this->fail($message, 403);
        }

        return null;
    }

    protected function logApiActivity(Request $request, string $action, string $module, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'module' => $module,
            'description' => "[Mobile API] {$description}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
