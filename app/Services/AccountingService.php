<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountingService
{
    public function accountId(string $code): ?int
    {
        return ChartOfAccount::where('code', $code)->value('id');
    }

    public function createJournal(
        string $entryDate,
        string $description,
        array $lines,
        ?string $referenceType = 'manual',
        ?int $referenceId = null,
        ?int $userId = null
    ): JournalEntry {
        $normalized = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            $normalized[] = [
                'account_id' => (int) $line['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $line['memo'] ?? null,
            ];
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if (empty($normalized) || $totalDebit <= 0) {
            throw new InvalidArgumentException('Jurnal harus memiliki minimal satu baris debit dan kredit.');
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new InvalidArgumentException("Jurnal tidak seimbang (Debit: {$totalDebit}, Kredit: {$totalCredit}).");
        }

        return DB::transaction(function () use ($entryDate, $description, $normalized, $totalDebit, $totalCredit, $referenceType, $referenceId, $userId) {
            $dateObj = Carbon::parse($entryDate);
            $prefix = 'JRN-' . $dateObj->format('Ymd') . '-';
            $lastNum = JournalEntry::where('journal_number', 'like', $prefix . '%')
                ->orderByDesc('journal_number')
                ->value('journal_number');
            $seq = $lastNum ? ((int) substr($lastNum, -4)) + 1 : 1;
            $journalNumber = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $entry = JournalEntry::create([
                'journal_number' => $journalNumber,
                'entry_date' => $dateObj->toDateString(),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => mb_substr($description, 0, 255),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            foreach ($normalized as $line) {
                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'memo' => $line['memo'],
                ]);
            }

            return $entry;
        });
    }

    public function recordPosTransaction(int $transactionId): ?JournalEntry
    {
        if (JournalEntry::where('reference_type', 'transaction')->where('reference_id', $transactionId)->exists()) {
            return null;
        }

        $trx = DB::table('transactions')->where('id', $transactionId)->first();
        if (! $trx) {
            return null;
        }

        $cashId = $this->accountId(($trx->payment_method ?? 'cash') === 'transfer' ? '1-1102' : '1-1101');
        $piutangId = $this->accountId('1-1201');
        $inventoryId = $this->accountId('1-1301');
        $revItemsId = $this->accountId('4-1001');
        $revServicesId = $this->accountId('4-1002');
        $discountId = $this->accountId('4-2001');
        $hppId = $this->accountId('5-1001');

        if (! $cashId || ! $piutangId || ! $inventoryId || ! $revItemsId || ! $revServicesId || ! $hppId) {
            return null;
        }

        $total = (float) $trx->total;
        $subtotalItems = (float) ($trx->subtotal_items ?? 0);
        $subtotalServices = (float) ($trx->subtotal_services ?? 0);
        $discount = (float) ($trx->discount_amount ?? 0);

        // Ensure gross revenue (credit) matches total + discount (debit) even on legacy rows
        $expectedGross = $total + $discount;
        $currentGross = $subtotalItems + $subtotalServices;
        if (abs($expectedGross - $currentGross) > 0.01) {
            if ($subtotalItems > 0 || $subtotalServices <= 0) {
                $subtotalItems += ($expectedGross - $currentGross);
            } else {
                $subtotalServices += ($expectedGross - $currentGross);
            }
        }

        $paid = ($trx->payment_status ?? 'lunas') === 'kredit' ? min($total, (float) ($trx->down_payment ?? 0)) : $total;
        $piutang = max(0.0, $total - $paid);

        $cogs = (float) DB::table('transaction_items')
            ->where('transaction_id', $transactionId)
            ->where('item_type', 'item')
            ->selectRaw('COALESCE(SUM(hpp * quantity), 0) as total_hpp')
            ->value('total_hpp');

        $lines = [
            ['account_id' => $cashId, 'debit' => $paid, 'credit' => 0, 'memo' => 'Penerimaan ' . ($trx->payment_method ?? 'cash')],
            ['account_id' => $piutangId, 'debit' => $piutang, 'credit' => 0, 'memo' => 'Piutang ' . $trx->invoice_number],
        ];
        if ($discount > 0 && $discountId) {
            $lines[] = ['account_id' => $discountId, 'debit' => $discount, 'credit' => 0, 'memo' => 'Diskon penjualan'];
        }
        $lines[] = ['account_id' => $revItemsId, 'debit' => 0, 'credit' => $subtotalItems, 'memo' => 'Penjualan barang'];
        $lines[] = ['account_id' => $revServicesId, 'debit' => 0, 'credit' => $subtotalServices, 'memo' => 'Penjualan jasa'];

        if ($cogs > 0) {
            $lines[] = ['account_id' => $hppId, 'debit' => $cogs, 'credit' => 0, 'memo' => 'HPP barang terjual'];
            $lines[] = ['account_id' => $inventoryId, 'debit' => 0, 'credit' => $cogs, 'memo' => 'Pengurangan persediaan'];
        }

        return $this->createJournal(
            Carbon::parse($trx->transaction_date)->toDateString(),
            "Penjualan POS {$trx->invoice_number} ({$trx->customer_name})",
            $lines,
            'transaction',
            $transactionId,
            $trx->user_id
        );
    }

    public function recordServiceOrder(int $serviceOrderId): ?JournalEntry
    {
        if (JournalEntry::where('reference_type', 'service_order')->where('reference_id', $serviceOrderId)->exists()) {
            return null;
        }

        $so = DB::table('service_orders')->where('id', $serviceOrderId)->first();
        if (! $so || $so->status !== 'completed') {
            return null;
        }

        $cashId = $this->accountId(($so->payment_method ?? 'cash') === 'transfer' ? '1-1102' : '1-1101');
        $piutangId = $this->accountId('1-1201');
        $inventoryId = $this->accountId('1-1301');
        $revItemsId = $this->accountId('4-1001');
        $revServicesId = $this->accountId('4-1002');
        $discountId = $this->accountId('4-2001');
        $hppId = $this->accountId('5-1001');

        if (! $cashId || ! $piutangId || ! $inventoryId || ! $revItemsId || ! $revServicesId || ! $hppId) {
            return null;
        }

        $total = (float) $so->total;
        $subParts = (float) ($so->subtotal_parts ?? 0);
        $subServices = (float) ($so->subtotal_services ?? 0);
        $discount = (float) ($so->discount_amount ?? 0);

        $expectedGross = $total + $discount;
        $currentGross = $subParts + $subServices;
        if (abs($expectedGross - $currentGross) > 0.01) {
            if ($subServices > 0 || $subParts <= 0) {
                $subServices += ($expectedGross - $currentGross);
            } else {
                $subParts += ($expectedGross - $currentGross);
            }
        }

        $paid = ($so->payment_status ?? 'lunas') === 'kredit' ? min($total, (float) ($so->down_payment ?? 0)) : $total;
        $piutang = max(0.0, $total - $paid);

        $cogs = (float) DB::table('service_order_items')
            ->where('service_order_id', $serviceOrderId)
            ->where('item_type', 'part')
            ->selectRaw('COALESCE(SUM(hpp * quantity), 0) as total_hpp')
            ->value('total_hpp');

        $lines = [
            ['account_id' => $cashId, 'debit' => $paid, 'credit' => 0, 'memo' => 'Penerimaan ' . ($so->payment_method ?? 'cash')],
            ['account_id' => $piutangId, 'debit' => $piutang, 'credit' => 0, 'memo' => 'Piutang ' . $so->wo_number],
        ];
        if ($discount > 0 && $discountId) {
            $lines[] = ['account_id' => $discountId, 'debit' => $discount, 'credit' => 0, 'memo' => 'Diskon servis'];
        }
        $lines[] = ['account_id' => $revItemsId, 'debit' => 0, 'credit' => $subParts, 'memo' => 'Sparepart servis'];
        $lines[] = ['account_id' => $revServicesId, 'debit' => 0, 'credit' => $subServices, 'memo' => 'Jasa servis'];

        if ($cogs > 0) {
            $lines[] = ['account_id' => $hppId, 'debit' => $cogs, 'credit' => 0, 'memo' => 'HPP sparepart servis'];
            $lines[] = ['account_id' => $inventoryId, 'debit' => 0, 'credit' => $cogs, 'memo' => 'Pengurangan persediaan'];
        }

        return $this->createJournal(
            Carbon::parse($so->order_date)->toDateString(),
            "Service Order {$so->wo_number} ({$so->customer_name})",
            $lines,
            'service_order',
            $serviceOrderId,
            $so->user_id
        );
    }

    public function recordPiutangPayment(int $paymentId): ?JournalEntry
    {
        if (JournalEntry::where('reference_type', 'piutang_payment')->where('reference_id', $paymentId)->exists()) {
            return null;
        }

        $pay = DB::table('piutang_payments as pp')
            ->leftJoin('piutang as p', 'p.id', '=', 'pp.piutang_id')
            ->where('pp.id', $paymentId)
            ->select('pp.*', 'p.invoice_number')
            ->first();
        if (! $pay || (float) $pay->payment_amount <= 0) {
            return null;
        }

        $cashId = $this->accountId(($pay->payment_method ?? 'cash') === 'cash' ? '1-1101' : '1-1102');
        $piutangId = $this->accountId('1-1201');
        if (! $cashId || ! $piutangId) {
            return null;
        }

        $amount = (float) $pay->payment_amount;

        return $this->createJournal(
            Carbon::parse($pay->payment_date)->toDateString(),
            "Pelunasan Piutang " . ($pay->invoice_number ?? "#{$pay->piutang_id}"),
            [
                ['account_id' => $cashId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Pembayaran piutang'],
                ['account_id' => $piutangId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Pengurangan piutang'],
            ],
            'piutang_payment',
            $paymentId,
            $pay->received_by
        );
    }

    public function recordExpense(int $expenseId): ?JournalEntry
    {
        if (JournalEntry::where('reference_type', 'expense')->where('reference_id', $expenseId)->exists()) {
            return null;
        }

        $exp = DB::table('expenses as e')
            ->leftJoin('budget_categories as bc', 'bc.id', '=', 'e.category_id')
            ->where('e.id', $expenseId)
            ->select('e.*', 'bc.name as category_name', 'bc.coa_account_id')
            ->first();
        if (! $exp || (float) $exp->amount <= 0) {
            return null;
        }

        $expenseAccId = $exp->coa_account_id ? (int) $exp->coa_account_id : $this->accountId('6-1001');
        $cashId = $this->accountId('1-1101');
        if (! $expenseAccId || ! $cashId) {
            return null;
        }

        $amount = (float) $exp->amount;
        $desc = 'Pengeluaran ' . ($exp->category_name ? "[{$exp->category_name}] " : '') . ($exp->description ?? '');

        return $this->createJournal(
            Carbon::parse($exp->expense_date)->toDateString(),
            trim($desc),
            [
                ['account_id' => $expenseAccId, 'debit' => $amount, 'credit' => 0, 'memo' => $exp->description ?? 'Beban'],
                ['account_id' => $cashId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Kas keluar'],
            ],
            'expense',
            $expenseId,
            $exp->user_id ?? null
        );
    }

    public function recordPurchaseOrderReceipt(int $poId, float $amount, string $poNumber = ''): ?JournalEntry
    {
        if ($amount <= 0 || JournalEntry::where('reference_type', 'purchase_order')->where('reference_id', $poId)->exists()) {
            return null;
        }

        $inventoryId = $this->accountId('1-1301');
        $payableId = $this->accountId('2-1101');
        if (! $inventoryId || ! $payableId) {
            return null;
        }

        return $this->createJournal(
            now()->toDateString(),
            'Penerimaan PO ' . ($poNumber ?: "#{$poId}"),
            [
                ['account_id' => $inventoryId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Penambahan persediaan'],
                ['account_id' => $payableId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Utang supplier'],
            ],
            'purchase_order',
            $poId
        );
    }

    public function recordSupplierPayment(int $paymentId): ?JournalEntry
    {
        if (JournalEntry::where('reference_type', 'supplier_payable_payment')->where('reference_id', $paymentId)->exists()) {
            return null;
        }

        $pay = DB::table('supplier_payable_payments as sp')
            ->leftJoin('supplier_payables as p', 'p.id', '=', 'sp.supplier_payable_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->where('sp.id', $paymentId)
            ->select('sp.*', 'p.invoice_number', 's.name as supplier_name')
            ->first();

        if (! $pay || (float) $pay->payment_amount <= 0) {
            return null;
        }

        $payableId = $this->accountId('2-1101');
        $cashId = $this->accountId(($pay->payment_method ?? 'transfer') === 'cash' ? '1-1101' : '1-1102');
        if (! $payableId || ! $cashId) {
            return null;
        }

        $amount = (float) $pay->payment_amount;

        return $this->createJournal(
            Carbon::parse($pay->payment_date)->toDateString(),
            'Pembayaran Utang Supplier ' . ($pay->supplier_name ?? '') . ' (' . ($pay->invoice_number ?? "#{$pay->supplier_payable_id}") . ')',
            [
                ['account_id' => $payableId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Pelunasan utang usaha'],
                ['account_id' => $cashId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Kas/Bank keluar'],
            ],
            'supplier_payable_payment',
            $paymentId,
            $pay->paid_by
        );
    }

    public function recordOpeningBalance(string $entryDate, array $entries, ?int $userId = null): JournalEntry
    {
        $equityId = $this->accountId('3-1001');
        if (! $equityId) {
            throw new InvalidArgumentException('Akun 3-1001 Modal Pemilik tidak ditemukan.');
        }

        // Void previous opening balance journals so saldo awal tidak dobel
        JournalEntry::where('reference_type', 'opening_balance')
            ->where('status', 'posted')
            ->update(['status' => 'void']);

        $accounts = ChartOfAccount::whereIn('id', array_column($entries, 'account_id'))->get()->keyBy('id');
        $lines = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($entries as $item) {
            $amount = round((float) ($item['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $acc = $accounts->get((int) $item['account_id']);
            if (! $acc || $acc->id === $equityId) {
                continue;
            }
            if ($acc->normal_balance === 'debit') {
                $lines[] = ['account_id' => $acc->id, 'debit' => $amount, 'credit' => 0, 'memo' => 'Saldo awal'];
                $totalDebit += $amount;
            } else {
                $lines[] = ['account_id' => $acc->id, 'debit' => 0, 'credit' => $amount, 'memo' => 'Saldo awal'];
                $totalCredit += $amount;
            }
        }

        $diff = round($totalDebit - $totalCredit, 2);
        if ($diff > 0) {
            $lines[] = ['account_id' => $equityId, 'debit' => 0, 'credit' => $diff, 'memo' => 'Penyeimbang Modal Pemilik (Saldo Awal)'];
        } elseif ($diff < 0) {
            $lines[] = ['account_id' => $equityId, 'debit' => abs($diff), 'credit' => 0, 'memo' => 'Penyeimbang Modal Pemilik (Saldo Awal)'];
        }

        return $this->createJournal(
            $entryDate,
            'Jurnal Saldo Awal Neraca',
            $lines,
            'opening_balance',
            null,
            $userId
        );
    }

    public function syncHistoricalJournals(): int
    {
        $created = 0;

        foreach (DB::table('transactions')->orderBy('id')->pluck('id') as $id) {
            if ($this->recordPosTransaction((int) $id)) {
                $created++;
            }
        }
        foreach (DB::table('service_orders')->where('status', 'completed')->orderBy('id')->pluck('id') as $id) {
            if ($this->recordServiceOrder((int) $id)) {
                $created++;
            }
        }
        foreach (DB::table('piutang_payments')->orderBy('id')->pluck('id') as $id) {
            if ($this->recordPiutangPayment((int) $id)) {
                $created++;
            }
        }
        foreach (DB::table('expenses')->orderBy('id')->pluck('id') as $id) {
            if ($this->recordExpense((int) $id)) {
                $created++;
            }
        }

        return $created;
    }
}
