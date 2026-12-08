<?php

namespace App\Http\Controllers;

use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ReturnController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $returns = DB::table('returns')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('return_date', '<=', $dateTo))
            ->orderByDesc('return_date')
            ->limit(50)
            ->get();

        $stats = [
            'total_returns' => DB::table('returns')->count(),
            'pending_returns' => DB::table('returns')->where('status', 'pending')->count(),
            'approved_returns' => DB::table('returns')->where('status', 'approved')->count(),
            'rejected_returns' => DB::table('returns')->where('status', 'rejected')->count(),
            'completed_returns' => DB::table('returns')->where('status', 'completed')->count(),
            'total_refunded' => (float) DB::table('returns')->where('status', 'completed')->sum('refund_amount'),
        ];

        $warranties = DB::table('warranties')
            ->orderByDesc('start_date')
            ->limit(30)
            ->get();

        $transactions = DB::table('transactions')
            ->orderByDesc('transaction_date')
            ->limit(30)
            ->get(['id', 'invoice_number', 'customer_name', 'customer_phone', 'customer_id', 'total']);

        return Inertia::render('Returns/Index', [
            'returns' => $returns,
            'stats' => $stats,
            'warranties' => $warranties,
            'transactions' => $transactions,
            'filters' => [
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_id' => ['required', 'exists:transactions,id'],
            'refund_method' => ['required', 'in:cash,transfer,piutang,store_credit'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            DB::transaction(function () use ($validated, $request) {
                $trx = DB::table('transactions')->where('id', $validated['transaction_id'])->first();
                $items = DB::table('transaction_items')->where('transaction_id', $trx->id)->get();
                $userId = $request->user()?->id;

                $returnNumber = 'RTN'.now()->format('Ymd').sprintf('%04d', DB::table('returns')->count() + 1);
                $returnId = DB::table('returns')->insertGetId([
                    'return_number' => $returnNumber,
                    'return_date' => now(),
                    'reference_type' => 'transaction',
                    'reference_id' => $trx->id,
                    'reference_number' => $trx->invoice_number,
                    'customer_name' => $trx->customer_name ?: 'Umum',
                    'customer_phone' => $trx->customer_phone,
                    'customer_id' => $trx->customer_id,
                    'subtotal' => $trx->total,
                    'discount_amount' => 0,
                    'total_return' => $trx->total,
                    'refund_method' => $validated['refund_method'],
                    'refund_amount' => $trx->total,
                    'status' => 'completed',
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($items as $item) {
                    DB::table('return_items')->insert([
                        'return_id' => $returnId,
                        'item_type' => $item->item_type,
                        'item_id' => $item->item_id,
                        'item_code' => $item->item_code,
                        'item_name' => $item->item_name,
                        'original_quantity' => $item->quantity,
                        'return_quantity' => $item->quantity,
                        'original_price' => $item->price,
                        'hpp' => $item->hpp,
                        'subtotal' => $item->subtotal,
                        'item_condition' => 'good',
                        'return_reason' => 'lainnya',
                    ]);

                    if ($item->item_type === 'item') {
                        $this->inventoryService->adjustStock(
                            itemId: $item->item_id,
                            movementType: 'in',
                            quantity: $item->quantity,
                            referenceType: 'return',
                            referenceId: $returnId,
                            notes: "Retur {$returnNumber} ({$trx->invoice_number})",
                            userId: $userId
                        );
                    }
                }
            });

            return back()->with('success', 'Retur transaksi berhasil diproses & stok dikembalikan.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function create(): Response
    {
        $transactions = DB::table('transactions')
            ->orderByDesc('transaction_date')
            ->limit(50)
            ->get(['id', 'invoice_number', 'customer_name', 'total', 'transaction_date']);

        return Inertia::render('Returns/Create', [
            'transactions' => $transactions,
        ]);
    }

    public function warranties(): Response
    {
        $warranties = DB::table('warranties')
            ->orderByDesc('start_date')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Returns/Warranties', [
            'warranties' => $warranties,
        ]);
    }

    public function inventoryMovements(): Response
    {
        $movements = DB::table('stock_movements')
            ->join('items', 'stock_movements.item_id', '=', 'items.id')
            ->where('stock_movements.reference_type', 'return')
            ->orderByDesc('stock_movements.created_at')
            ->select('stock_movements.*', 'items.code as item_code', 'items.name as item_name', 'items.unit')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Returns/Movements', [
            'movements' => $movements,
        ]);
    }
}
