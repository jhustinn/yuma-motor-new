<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CashflowService
{
    /**
     * Alokasikan pendapatan transaksi atau service order ke POS Keuangan:
     * - KREDIT: hanya DP yang masuk ke operasional
     * - LUNAS: jasa -> operasional, barang/part -> HPP ke restok, margin ke laba
     *
     * @param  array<int, array{item_type: string, hpp: float, quantity: int, subtotal: float}>  $items
     */
    public function allocateRevenue(
        string $referenceType,
        int $referenceId,
        string $paymentStatus,
        float $paidAmount,
        array $items,
        ?int $userId = null
    ): void {
        if ($paymentStatus === 'kredit') {
            if ($paidAmount > 0) {
                $this->addBalance('operasional', $paidAmount, 'DP transaksi kredit', $referenceType, $referenceId, $userId);
            }

            return;
        }

        $toOperasional = 0.0;
        $toRestok = 0.0;
        $toLaba = 0.0;

        foreach ($items as $item) {
            $subtotal = (float) ($item['subtotal'] ?? 0);
            if ($item['item_type'] === 'service') {
                $toOperasional += $subtotal;
            } else {
                $totalHpp = (float) ($item['hpp'] ?? 0) * (int) ($item['quantity'] ?? 1);
                $margin = max(0, $subtotal - $totalHpp);
                $toRestok += $totalHpp;
                $toLaba += $margin;
            }
        }

        if ($toOperasional > 0) {
            $this->addBalance('operasional', $toOperasional, 'Pendapatan jasa', $referenceType, $referenceId, $userId);
        }
        if ($toRestok > 0) {
            $this->addBalance('restok', $toRestok, 'HPP penjualan barang', $referenceType, $referenceId, $userId);
        }
        if ($toLaba > 0) {
            $this->addBalance('laba', $toLaba, 'Margin penjualan barang', $referenceType, $referenceId, $userId);
        }
    }

    public function addBalance(
        string $posType,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        $row = DB::table('pos_balances')->where('pos_type', $posType)->lockForUpdate()->first();
        $currentBalance = $row ? (float) $row->balance : 0.0;
        $newBalance = round($currentBalance + $amount, 2);

        if ($row) {
            DB::table('pos_balances')
                ->where('pos_type', $posType)
                ->update(['balance' => $newBalance, 'updated_at' => now()]);
        } else {
            DB::table('pos_balances')->insert([
                'pos_type' => $posType,
                'balance' => $newBalance,
                'updated_at' => now(),
            ]);
        }

        DB::table('pos_transactions')->insert([
            'pos_type' => $posType,
            'transaction_type' => 'credit',
            'amount' => $amount,
            'balance_after' => $newBalance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }

    public function debitBalance(
        string $posType,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null
    ): void {
        if ($amount <= 0) {
            return;
        }

        $row = DB::table('pos_balances')->where('pos_type', $posType)->lockForUpdate()->first();
        $currentBalance = $row ? (float) $row->balance : 0.0;

        if ($currentBalance < $amount) {
            throw new \RuntimeException("Saldo POS {$posType} tidak mencukupi (tersedia: Rp ".number_format($currentBalance, 0, ',', '.').').');
        }

        $newBalance = round($currentBalance - $amount, 2);

        DB::table('pos_balances')
            ->where('pos_type', $posType)
            ->update(['balance' => $newBalance, 'updated_at' => now()]);

        DB::table('pos_transactions')->insert([
            'pos_type' => $posType,
            'transaction_type' => 'debit',
            'amount' => $amount,
            'balance_after' => $newBalance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }
}
