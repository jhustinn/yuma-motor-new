<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AccountingController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService
    ) {}

    public function coa(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $search = $request->string('search')->toString();

        $totalsByAccount = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->where('j.status', 'posted')
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as total_debit, COALESCE(SUM(l.credit), 0) as total_credit')
            ->get()
            ->keyBy('account_id');

        $query = ChartOfAccount::query()->orderBy('code');
        if ($type !== '') {
            $query->where('type', $type);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            });
        }

        $accounts = $query->get()->map(function ($acc) use ($totalsByAccount) {
            $row = $totalsByAccount->get($acc->id);
            $debit = (float) ($row->total_debit ?? 0);
            $credit = (float) ($row->total_credit ?? 0);
            $balance = $acc->normal_balance === 'debit' ? ($debit - $credit) : ($credit - $debit);

            return [
                'id' => $acc->id,
                'code' => $acc->code,
                'name' => $acc->name,
                'type' => $acc->type,
                'normal_balance' => $acc->normal_balance,
                'is_system' => $acc->is_system,
                'is_active' => $acc->is_active,
                'description' => $acc->description,
                'total_debit' => $debit,
                'total_credit' => $credit,
                'balance' => $balance,
            ];
        });

        $budgetCategories = DB::table('budget_categories')->orderBy('name')->get(['id', 'name', 'coa_account_id']);
        $expenseAccounts = ChartOfAccount::where('type', 'expense')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);
        $openingAccounts = ChartOfAccount::whereIn('type', ['asset', 'liability', 'equity'])
            ->where('code', '!=', '3-1001')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type', 'normal_balance']);

        $suggestedBalances = [
            '1-1101' => (float) DB::table('pos_balances')->sum('balance'),
            '1-1201' => (float) DB::table('piutang')->where('status', '!=', 'lunas')->sum('remaining_amount'),
            '1-1301' => (float) DB::table('items')->selectRaw('COALESCE(SUM(stock * hpp), 0) as val')->value('val'),
            '2-1101' => (float) DB::table('supplier_payables')->where('status', '!=', 'lunas')->sum('remaining_amount'),
        ];

        $hasOpeningBalance = JournalEntry::where('reference_type', 'opening_balance')->where('status', 'posted')->exists();

        return Inertia::render('Accounting/Coa', [
            'accounts' => $accounts,
            'budgetCategories' => $budgetCategories,
            'expenseAccounts' => $expenseAccounts,
            'openingAccounts' => $openingAccounts,
            'suggestedBalances' => $suggestedBalances,
            'hasOpeningBalance' => $hasOpeningBalance,
            'filters' => [
                'type' => $type,
                'search' => $search,
            ],
        ]);
    }

    public function storeOpeningBalance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.account_id' => ['required', 'exists:chart_of_accounts,id'],
            'entries.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $entry = $this->accountingService->recordOpeningBalance(
                $validated['entry_date'],
                $validated['entries'],
                $request->user()?->id
            );

            return back()->with('success', "Saldo Awal ({$entry->journal_number}) berhasil disimpan & diseimbangkan ke Modal Pemilik.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateBudgetMapping(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mappings' => ['required', 'array'],
            'mappings.*.id' => ['required', 'exists:budget_categories,id'],
            'mappings.*.coa_account_id' => ['nullable', 'exists:chart_of_accounts,id'],
        ]);

        foreach ($validated['mappings'] as $row) {
            DB::table('budget_categories')
                ->where('id', $row['id'])
                ->update(['coa_account_id' => $row['coa_account_id'] ?: null]);
        }

        return back()->with('success', 'Mapping akun COA untuk kategori pengeluaran berhasil disimpan.');
    }

    public function storeCoa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:chart_of_accounts,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:asset,liability,equity,revenue,cogs,expense'],
            'normal_balance' => ['required', 'in:debit,credit'],
            'description' => ['nullable', 'string'],
        ]);

        ChartOfAccount::create(array_merge($validated, [
            'is_system' => false,
            'is_active' => true,
        ]));

        return back()->with('success', "Akun {$validated['code']} - {$validated['name']} berhasil ditambahkan.");
    }

    public function updateCoa(Request $request, ChartOfAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:chart_of_accounts,code,' . $account->id],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:asset,liability,equity,revenue,cogs,expense'],
            'normal_balance' => ['required', 'in:debit,credit'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $account->update($validated);

        return back()->with('success', "Akun {$account->code} berhasil diperbarui.");
    }

    public function destroyCoa(ChartOfAccount $account): RedirectResponse
    {
        if ($account->is_system) {
            return back()->with('error', 'Akun sistem bawaan tidak dapat dihapus.');
        }

        if ($account->lines()->exists()) {
            return back()->with('error', 'Akun sudah memiliki transaksi jurnal dan tidak dapat dihapus.');
        }

        $account->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    public function journals(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();
        $refType = $request->string('reference_type')->toString();
        $search = $request->string('search')->toString();

        $query = JournalEntry::query()
            ->with(['lines.account:id,code,name', 'creator:id,name'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        if ($dateFrom !== '') {
            $query->whereDate('entry_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('entry_date', '<=', $dateTo);
        }
        if ($refType !== '') {
            $query->where('reference_type', $refType);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('journal_number', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        $journals = $query->paginate(20)->withQueryString();

        return Inertia::render('Accounting/Journals', [
            'journals' => $journals,
            'accounts' => fn () => ChartOfAccount::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type']),
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'reference_type' => $refType,
                'search' => $search,
            ],
        ]);
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $entry = $this->accountingService->createJournal(
                $validated['entry_date'],
                $validated['description'],
                $validated['lines'],
                'manual',
                null,
                $request->user()?->id
            );

            return back()->with('success', "Jurnal {$entry->journal_number} berhasil diposting.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function voidJournal(JournalEntry $journal): RedirectResponse
    {
        if ($journal->status === 'void') {
            return back()->with('error', 'Jurnal sudah berstatus void.');
        }

        $journal->update(['status' => 'void']);

        return back()->with('success', "Jurnal {$journal->journal_number} berhasil di-void.");
    }

    public function syncJournals(): RedirectResponse
    {
        $count = $this->accountingService->syncHistoricalJournals();

        return back()->with('success', "Sinkronisasi selesai: {$count} jurnal otomatis baru berhasil dibuat.");
    }

    public function ledger(Request $request): Response
    {
        $accounts = ChartOfAccount::orderBy('code')->get(['id', 'code', 'name', 'type', 'normal_balance']);
        $accountId = (int) ($request->input('account_id') ?: ($accounts->first()?->id ?? 0));
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        $selectedAccount = $accounts->firstWhere('id', $accountId);
        $openingBalance = 0.0;
        $mutations = [];
        $closingBalance = 0.0;

        if ($selectedAccount) {
            $prior = DB::table('journal_entry_lines as l')
                ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
                ->where('j.status', 'posted')
                ->where('l.account_id', $selectedAccount->id)
                ->whereDate('j.entry_date', '<', $dateFrom)
                ->selectRaw('COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
                ->first();

            $priorDebit = (float) ($prior->d ?? 0);
            $priorCredit = (float) ($prior->c ?? 0);
            $openingBalance = $selectedAccount->normal_balance === 'debit'
                ? ($priorDebit - $priorCredit)
                : ($priorCredit - $priorDebit);

            $rows = DB::table('journal_entry_lines as l')
                ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
                ->where('j.status', 'posted')
                ->where('l.account_id', $selectedAccount->id)
                ->whereDate('j.entry_date', '>=', $dateFrom)
                ->whereDate('j.entry_date', '<=', $dateTo)
                ->orderBy('j.entry_date')
                ->orderBy('j.id')
                ->orderBy('l.id')
                ->select(
                    'l.id',
                    'j.journal_number',
                    'j.entry_date',
                    'j.description',
                    'j.reference_type',
                    'l.memo',
                    'l.debit',
                    'l.credit'
                )
                ->get();

            $running = $openingBalance;
            foreach ($rows as $row) {
                $d = (float) $row->debit;
                $c = (float) $row->credit;
                $running += $selectedAccount->normal_balance === 'debit' ? ($d - $c) : ($c - $d);
                $mutations[] = [
                    'id' => $row->id,
                    'journal_number' => $row->journal_number,
                    'entry_date' => $row->entry_date,
                    'description' => $row->description,
                    'reference_type' => $row->reference_type,
                    'memo' => $row->memo,
                    'debit' => $d,
                    'credit' => $c,
                    'balance' => $running,
                ];
            }
            $closingBalance = $running;
        }

        return Inertia::render('Accounting/Ledger', [
            'accounts' => $accounts,
            'selectedAccount' => $selectedAccount,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'mutations' => $mutations,
            'filters' => [
                'account_id' => $accountId ? (string) $accountId : '',
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function reports(Request $request): Response
    {
        $dateFrom = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->string('date_to')->toString() ?: now()->toDateString();

        // Period mutations (for Laba Rugi)
        $periodSums = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->where('j.status', 'posted')
            ->whereDate('j.entry_date', '>=', $dateFrom)
            ->whereDate('j.entry_date', '<=', $dateTo)
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
            ->get()
            ->keyBy('account_id');

        // Cumulative up to dateTo (for Neraca & Neraca Saldo)
        $cumulativeSums = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->where('j.status', 'posted')
            ->whereDate('j.entry_date', '<=', $dateTo)
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
            ->get()
            ->keyBy('account_id');

        $accounts = ChartOfAccount::orderBy('code')->get();

        $trialBalance = [];
        $tbTotals = ['debit' => 0.0, 'credit' => 0.0];

        $revenues = [];
        $cogs = [];
        $expenses = [];
        $totalRevenue = 0.0;
        $totalCogs = 0.0;
        $totalExpenses = 0.0;

        $assets = [];
        $liabilities = [];
        $equities = [];
        $totalAssets = 0.0;
        $totalLiabilities = 0.0;
        $totalEquity = 0.0;

        $cumRevenue = 0.0;
        $cumCogs = 0.0;
        $cumExpenses = 0.0;

        foreach ($accounts as $acc) {
            $cum = $cumulativeSums->get($acc->id);
            $cumD = (float) ($cum->d ?? 0);
            $cumC = (float) ($cum->c ?? 0);
            $cumBal = $acc->normal_balance === 'debit' ? ($cumD - $cumC) : ($cumC - $cumD);

            if ($cumD > 0 || $cumC > 0) {
                $tbDebit = $cumD > $cumC ? ($cumD - $cumC) : 0.0;
                $tbCredit = $cumC > $cumD ? ($cumC - $cumD) : 0.0;
                $trialBalance[] = [
                    'id' => $acc->id,
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'type' => $acc->type,
                    'debit' => $tbDebit,
                    'credit' => $tbCredit,
                ];
                $tbTotals['debit'] += $tbDebit;
                $tbTotals['credit'] += $tbCredit;
            }

            $per = $periodSums->get($acc->id);
            $perD = (float) ($per->d ?? 0);
            $perC = (float) ($per->c ?? 0);

            if ($acc->type === 'revenue') {
                // Contra revenue (e.g. diskon, normal_balance = debit) reduces total revenue
                $amt = $acc->normal_balance === 'credit' ? ($perC - $perD) : -($perD - $perC);
                $revenues[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $amt];
                $totalRevenue += $amt;
                $cumRevenue += ($acc->normal_balance === 'credit' ? ($cumC - $cumD) : -($cumD - $cumC));
            } elseif ($acc->type === 'cogs') {
                $amt = $perD - $perC;
                $cogs[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $amt];
                $totalCogs += $amt;
                $cumCogs += ($cumD - $cumC);
            } elseif ($acc->type === 'expense') {
                $amt = $perD - $perC;
                $expenses[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $amt];
                $totalExpenses += $amt;
                $cumExpenses += ($cumD - $cumC);
            } elseif ($acc->type === 'asset') {
                $assets[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $cumBal];
                $totalAssets += $cumBal;
            } elseif ($acc->type === 'liability') {
                $liabilities[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $cumBal];
                $totalLiabilities += $cumBal;
            } elseif ($acc->type === 'equity') {
                $amt = $acc->normal_balance === 'credit' ? ($cumC - $cumD) : -($cumD - $cumC);
                $equities[] = ['code' => $acc->code, 'name' => $acc->name, 'amount' => $amt];
                $totalEquity += $amt;
            }
        }

        $grossProfit = $totalRevenue - $totalCogs;
        $netProfit = $grossProfit - $totalExpenses;
        $currentEarnings = ($cumRevenue - $cumCogs) - $cumExpenses;

        return Inertia::render('Accounting/Reports', [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'trialBalance' => $trialBalance,
            'trialBalanceTotals' => $tbTotals,
            'incomeStatement' => [
                'revenues' => $revenues,
                'cogs' => $cogs,
                'expenses' => $expenses,
                'total_revenue' => $totalRevenue,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
            ],
            'balanceSheet' => [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equities' => $equities,
                'current_earnings' => $currentEarnings,
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'total_equity' => $totalEquity + $currentEarnings,
                'total_liabilities_and_equity' => $totalLiabilities + $totalEquity + $currentEarnings,
            ],
        ]);
    }
}
