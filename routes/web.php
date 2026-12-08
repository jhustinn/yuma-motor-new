<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AiAnalyticsController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\CashierShiftController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MechanicController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayableController;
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

    // Notifikasi Realtime
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/test', [NotificationController::class, 'sendTest'])->name('notifications.test');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Transaksi
    Route::get('/pos', [TransactionController::class, 'pos'])->name('pos');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

    Route::get('/service-orders', [ServiceOrderController::class, 'index'])->name('service-orders.index');
    Route::get('/service-orders/create', [ServiceOrderController::class, 'create'])->name('service-orders.create');
    Route::get('/service-orders/vehicle-history', [ServiceOrderController::class, 'vehicleHistory'])->name('service-orders.vehicle-history');
    Route::post('/service-orders', [ServiceOrderController::class, 'store'])->name('service-orders.store');
    Route::get('/service-orders/{serviceOrder}', [ServiceOrderController::class, 'show'])->name('service-orders.show');
    Route::patch('/service-orders/{serviceOrder}/status', [ServiceOrderController::class, 'updateStatus'])->name('service-orders.update-status');

    // Shift Kasir & Mekanik
    Route::get('/cashier-shifts', [CashierShiftController::class, 'index'])->name('cashier-shifts.index');
    Route::post('/cashier-shifts/open', [CashierShiftController::class, 'open'])->name('cashier-shifts.open');
    Route::post('/cashier-shifts/{shift}/close', [CashierShiftController::class, 'close'])->name('cashier-shifts.close');
    Route::get('/mechanics', [MechanicController::class, 'index'])->name('mechanics.index');
    Route::post('/mechanics', [MechanicController::class, 'store'])->name('mechanics.store');
    Route::put('/mechanics/{mechanic}', [MechanicController::class, 'update'])->name('mechanics.update');
    Route::delete('/mechanics/{mechanic}', [MechanicController::class, 'destroy'])->name('mechanics.destroy');

    // Inventori
    Route::get('/items/next-code', [ItemController::class, 'nextCode'])->name('items.next-code');
    Route::post('/items/quick-add', [ItemController::class, 'quickAdd'])->name('items.quick-add');
    Route::resource('items', ItemController::class)->except(['show']);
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
    Route::post('/purchase-orders/create-from-alerts', [PurchaseOrderController::class, 'createFromAlerts'])->name('purchase-orders.create-from-alerts');
    Route::get('/purchase-orders/reorder-alerts', [PurchaseOrderController::class, 'reorderAlerts'])->name('purchase-orders.reorder-alerts');
    Route::get('/purchase-orders/suppliers', [PurchaseOrderController::class, 'suppliers'])->name('purchase-orders.suppliers');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::get('/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
    Route::put('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
    Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
    Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    Route::get('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receiveForm'])->name('purchase-orders.receive-form');
    Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
    Route::get('/purchase-orders/{purchaseOrder}/print', [PurchaseOrderController::class, 'printPo'])->name('purchase-orders.print');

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

    // Utang Supplier (AP)
    Route::get('/payables', [PayableController::class, 'index'])->name('payables.index');
    Route::post('/payables', [PayableController::class, 'store'])->name('payables.store');
    Route::post('/payables/{payable}/payment', [PayableController::class, 'recordPayment'])->name('payables.payment');

    // Akuntansi (COA, Jurnal Umum, Buku Besar, Laba Rugi & Neraca)
    Route::get('/accounting/coa', [AccountingController::class, 'coa'])->name('accounting.coa');
    Route::post('/accounting/coa', [AccountingController::class, 'storeCoa'])->name('accounting.coa.store');
    Route::put('/accounting/coa/{account}', [AccountingController::class, 'updateCoa'])->name('accounting.coa.update');
    Route::delete('/accounting/coa/{account}', [AccountingController::class, 'destroyCoa'])->name('accounting.coa.destroy');
    Route::post('/accounting/opening-balance', [AccountingController::class, 'storeOpeningBalance'])->name('accounting.opening-balance.store');
    Route::post('/accounting/budget-mapping', [AccountingController::class, 'updateBudgetMapping'])->name('accounting.budget-mapping.update');
    Route::get('/accounting/journals', [AccountingController::class, 'journals'])->name('accounting.journals');
    Route::post('/accounting/journals', [AccountingController::class, 'storeJournal'])->name('accounting.journals.store');
    Route::post('/accounting/journals/sync', [AccountingController::class, 'syncJournals'])->name('accounting.journals.sync');
    Route::post('/accounting/journals/{journal}/void', [AccountingController::class, 'voidJournal'])->name('accounting.journals.void');
    Route::get('/accounting/ledger', [AccountingController::class, 'ledger'])->name('accounting.ledger');
    Route::get('/accounting/reports', [AccountingController::class, 'reports'])->name('accounting.reports');

    // AI Analytics
    Route::get('/ai-analytics', [AiAnalyticsController::class, 'index'])->name('ai-analytics.index');
    Route::get('/ai-analytics/prediction', [AiAnalyticsController::class, 'prediction'])->name('ai-analytics.prediction');
    Route::get('/ai-analytics/chat', [AiAnalyticsController::class, 'chat'])->name('ai-analytics.chat');
    Route::post('/ai-analytics/ask', [AiAnalyticsController::class, 'ask'])->name('ai-analytics.ask');

    // Laporan & Export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/category', [ReportController::class, 'category'])->name('reports.category');
    Route::get('/reports/cashflow', [ReportController::class, 'cashflow'])->name('reports.cashflow');
    Route::get('/reports/service-order', [ReportController::class, 'serviceOrder'])->name('reports.service-order');
    Route::get('/reports/budget', [ReportController::class, 'budget'])->name('reports.budget');
    Route::get('/reports/receivables-aging', [ReportController::class, 'receivablesAging'])->name('reports.receivables-aging');
    Route::get('/reports/receivables-customer', [ReportController::class, 'receivablesCustomer'])->name('reports.receivables-customer');
    Route::get('/reports/receivables-payments', [ReportController::class, 'receivablesPayments'])->name('reports.receivables-payments');
    Route::get('/reports/export-receivables', [ReportController::class, 'exportReceivables'])->name('reports.export-receivables');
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
        Route::get('/settings/api-tokens', [ApiTokenController::class, 'index'])->name('settings.api-tokens');
        Route::post('/settings/api-tokens', [ApiTokenController::class, 'store'])->name('settings.api-tokens.store');
        Route::delete('/settings/api-tokens/prune-expired', [ApiTokenController::class, 'pruneExpired'])->name('settings.api-tokens.prune');
        Route::delete('/settings/api-tokens/{tokenId}', [ApiTokenController::class, 'destroy'])->name('settings.api-tokens.destroy');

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
