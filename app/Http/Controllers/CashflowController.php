<?php

namespace App\Http\Controllers;

use App\Services\CashflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CashflowController extends Controller
{
    public function __construct(
        private readonly CashflowService $cashflowService
    ) {}

    public function index(Request $request): Response
    {
        $posType = $request->string('pos_type')->toString();
        $balances = DB::table('pos_balances')->pluck('balance', 'pos_type');

        $transactions = DB::table('pos_transactions')
            ->leftJoin('users', 'pos_transactions.user_id', '=', 'users.id')
            ->when($posType !== '', fn ($q) => $q->where('pos_transactions.pos_type', $posType))
            ->orderByDesc('pos_transactions.id')
            ->limit(50)
            ->get([
                'pos_transactions.*',
                'users.name as user_name',
            ]);

        return Inertia::render('Cashflow/Index', [
            'balances' => [
                'operasional' => (float) ($balances['operasional'] ?? 0),
                'restok' => (float) ($balances['restok'] ?? 0),
                'laba' => (float) ($balances['laba'] ?? 0),
            ],
            'transactions' => $transactions,
            'filters' => ['pos_type' => $posType],
        ]);
    }

    public function mutate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pos_type' => ['required', 'in:operasional,restok,laba'],
            'transaction_type' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($validated, $request) {
                if ($validated['transaction_type'] === 'credit') {
                    $this->cashflowService->addBalance(
                        posType: $validated['pos_type'],
                        amount: (float) $validated['amount'],
                        description: $validated['description'],
                        referenceType: 'manual',
                        userId: $request->user()?->id
                    );
                } else {
                    $this->cashflowService->debitBalance(
                        posType: $validated['pos_type'],
                        amount: (float) $validated['amount'],
                        description: $validated['description'],
                        referenceType: 'manual',
                        userId: $request->user()?->id
                    );
                }
            });

            return back()->with('success', 'Mutasi kas POS berhasil dicatat.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
