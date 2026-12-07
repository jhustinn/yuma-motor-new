<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AiAnalyticsController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceOrderController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Transaksi
    Route::get('/pos', [TransactionController::class, 'pos'])->name('pos');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

    Route::get('/service-orders', [ServiceOrderController::class, 'index'])->name('service-orders.index');
    Route::get('/service-orders/create', [ServiceOrderController::class, 'create'])->name('service-orders.create');
    Route::post('/service-orders', [ServiceOrderController::class, 'store'])->name('service-orders.store');
    Route::get('/service-orders/{serviceOrder}', [ServiceOrderController::class, 'show'])->name('service-orders.show');
    Route::patch('/service-orders/{serviceOrder}/status', [ServiceOrderController::class, 'updateStatus'])->name('service-orders.update-status');

    // Inventori
    Route::resource('items', ItemController::class)->except(['show', 'create', 'edit']);
    Route::resource('services', ServiceController::class)->except(['show', 'create', 'edit']);
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    Route::get('/inventory/purchase', [InventoryController::class, 'purchase'])->name('inventory.purchase');
    Route::get('/inventory/adjustment', [InventoryController::class, 'adjustment'])->name('inventory.adjustment');
    Route::get('/inventory/opname', [InventoryController::class, 'opname'])->name('inventory.opname');
    Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

    // Purchase Order
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
    Route::get('/purchase-orders/reorder-alerts', [PurchaseOrderController::class, 'reorderAlerts'])->name('purchase-orders.reorder-alerts');
    Route::get('/purchase-orders/suppliers', [PurchaseOrderController::class, 'suppliers'])->name('purchase-orders.suppliers');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
    Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');

    // Retur & Garansi
    Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/create', [ReturnController::class, 'create'])->name('returns.create');
    Route::get('/returns/warranties', [ReturnController::class, 'warranties'])->name('returns.warranties');
    Route::get('/returns/inventory-movements', [ReturnController::class, 'inventoryMovements'])->name('returns.inventory-movements');
    Route::post('/returns', [ReturnController::class, 'store'])->name('returns.store');

    // Keuangan
    Route::resource('customers', CustomerController::class)->except(['show', 'create', 'edit']);
    Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::post('/receivables/{piutang}/payment', [ReceivableController::class, 'recordPayment'])->name('receivables.payment');
    Route::get('/cashflow', [CashflowController::class, 'index'])->name('cashflow.index');
    Route::post('/cashflow/mutate', [CashflowController::class, 'mutate'])->name('cashflow.mutate');
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'storeBudget'])->name('budgets.store-budget');
    Route::post('/budgets/expense', [BudgetController::class, 'storeExpense'])->name('budgets.store-expense');
    Route::post('/budgets/copy-previous', [BudgetController::class, 'copyPrevious'])->name('budgets.copy-previous');

    // AI Analytics
    Route::get('/ai-analytics', [AiAnalyticsController::class, 'index'])->name('ai-analytics.index');
    Route::get('/ai-analytics/prediction', [AiAnalyticsController::class, 'prediction'])->name('ai-analytics.prediction');
    Route::get('/ai-analytics/chat', [AiAnalyticsController::class, 'chat'])->name('ai-analytics.chat');
    Route::post('/ai-analytics/ask', [AiAnalyticsController::class, 'ask'])->name('ai-analytics.ask');

    // Laporan & Export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/export', [ExportController::class, 'index'])->name('export.index');
    Route::get('/export/items-csv', [ExportController::class, 'itemsCsv'])->name('export.items-csv');
    Route::get('/export/items-template', [ExportController::class, 'itemsTemplate'])->name('export.items-template');
    Route::post('/export/import-items', [ExportController::class, 'importItems'])->middleware('role:admin')->name('export.import-items');
    Route::get('/export/services-csv', [ExportController::class, 'servicesCsv'])->name('export.services-csv');
    Route::get('/export/services-template', [ExportController::class, 'servicesTemplate'])->name('export.services-template');
    Route::post('/export/import-services', [ExportController::class, 'importServices'])->middleware('role:admin')->name('export.import-services');
    Route::get('/export/stock-csv', [ExportController::class, 'stockCsv'])->name('export.stock-csv');
    Route::get('/export/transactions', [ExportController::class, 'transactionsJson'])->name('export.transactions-json');
    Route::get('/export/service-orders', [ExportController::class, 'serviceOrdersJson'])->name('export.service-orders-json');
    Route::get('/export/stock', [ExportController::class, 'stockJson'])->name('export.stock-json');
    Route::get('/export/budget', [ExportController::class, 'budgetJson'])->name('export.budget-json');
    Route::get('/export/full-backup', [ExportController::class, 'fullBackup'])->middleware('role:admin')->name('export.full-backup');

    // Admin Only - Pengaturan (RBAC identik CI3)
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/settings/system', [SettingController::class, 'system'])->name('settings.system');
        Route::post('/settings/system', [SettingController::class, 'updateSystem'])->name('settings.system.update');
        Route::get('/settings/credit', [SettingController::class, 'credit'])->name('settings.credit');
        Route::post('/settings/credit', [SettingController::class, 'updateCredit'])->name('settings.credit.update');

        Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);
        Route::resource('brands', BrandController::class)->except(['show', 'create', 'edit']);
        Route::resource('suppliers', SupplierController::class)->except(['show', 'create', 'edit']);

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});

require __DIR__.'/auth.php';
