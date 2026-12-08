<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request): Response
    {
        $month = $request->integer('month') ?: (int) now()->month;
        $year = $request->integer('year') ?: (int) now()->year;

        $categories = DB::table('budget_categories')->where('is_active', true)->orderBy('name')->get();

        $budgets = DB::table('budgets')
            ->join('budget_categories', 'budgets.category_id', '=', 'budget_categories.id')
            ->where('budgets.month', $month)
            ->where('budgets.year', $year)
            ->select('budgets.*', 'budget_categories.name as category_name')
            ->orderBy('budget_categories.name')
            ->get();

        $spentByCategory = DB::table('expenses')
            ->whereMonth('expense_date', $month)
            ->whereYear('expense_date', $year)
            ->selectRaw('category_id, COALESCE(SUM(amount), 0) as total_spent')
            ->groupBy('category_id')
            ->pluck('total_spent', 'category_id');

        $budgets = $budgets->map(function ($b) use ($spentByCategory) {
            $b->spent_amount = (float) ($spentByCategory[$b->category_id] ?? 0);
            return $b;
        });

        $expenses = DB::table('expenses')
            ->join('budget_categories', 'expenses.category_id', '=', 'budget_categories.id')
            ->whereMonth('expenses.expense_date', $month)
            ->whereYear('expenses.expense_date', $year)
            ->orderByDesc('expenses.expense_date')
            ->select('expenses.*', 'budget_categories.name as category_name')
            ->get();

        return Inertia::render('Budgets/Index', [
            'categories' => $categories,
            'budgets' => $budgets,
            'expenses' => $expenses,
            'filters' => [
                'month' => $month,
                'year' => $year,
            ],
        ]);
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:2020'],
            'category_id' => ['required', 'exists:budget_categories,id'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::table('budgets')->updateOrInsert(
            [
                'month' => $validated['month'],
                'year' => $validated['year'],
                'category_id' => $validated['category_id'],
            ],
            [
                'budget_amount' => $validated['budget_amount'],
                'notes' => $validated['notes'] ?? null,
                'user_id' => $request->user()?->id,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return back()->with('success', 'Anggaran bulanan berhasil disimpan.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category_id' => ['required', 'exists:budget_categories,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $expenseId = DB::table('expenses')->insertGetId([
            'expense_date' => $validated['expense_date'],
            'category_id' => $validated['category_id'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'user_id' => $request->user()?->id,
            'created_at' => now(),
        ]);

        app(\App\Services\AccountingService::class)->recordExpense($expenseId);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function copyPrevious(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_month' => ['required', 'integer', 'between:1,12'],
            'target_year' => ['required', 'integer', 'min:2020'],
        ]);

        $targetDate = \Carbon\Carbon::createFromDate($validated['target_year'], $validated['target_month'], 1);
        $prevDate = $targetDate->copy()->subMonth();

        $prevBudgets = DB::table('budgets')
            ->where('month', $prevDate->month)
            ->where('year', $prevDate->year)
            ->get();

        if ($prevBudgets->isEmpty()) {
            return back()->with('error', 'Tidak ada budget pada bulan sebelumnya untuk disalin.');
        }

        $copied = 0;
        foreach ($prevBudgets as $b) {
            DB::table('budgets')->updateOrInsert(
                [
                    'month' => $validated['target_month'],
                    'year' => $validated['target_year'],
                    'category_id' => $b->category_id,
                ],
                [
                    'budget_amount' => $b->budget_amount,
                    'notes' => $b->notes,
                    'user_id' => $request->user()?->id,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $copied++;
        }

        return back()->with('success', "Berhasil menyalin {$copied} kategori budget dari bulan sebelumnya.");
    }
}
