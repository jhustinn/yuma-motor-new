<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CustomersApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\ItemsApiController;
use App\Http\Controllers\Api\NotificationsApiController;
use App\Http\Controllers\Api\ReceivablesApiController;
use App\Http\Controllers\Api\ServiceOrdersApiController;
use App\Http\Controllers\Api\ServicesApiController;
use App\Http\Controllers\Api\TransactionsApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Mobile Auth
Route::post('/auth/login', [AuthApiController::class, 'login'])->name('api.auth.login');

// Protected Mobile API Endpoints (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());

    // Auth & Token Lifecycle
    Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('api.auth.logout');
    Route::get('/auth/profile', [AuthApiController::class, 'profile'])->name('api.auth.profile');
    Route::post('/auth/refresh', [AuthApiController::class, 'refresh'])->name('api.auth.refresh');

    // Dashboard
    Route::get('/dashboard', [DashboardApiController::class, 'index'])->name('api.dashboard.index');
    Route::get('/dashboard/sales-chart', [DashboardApiController::class, 'salesChart'])->name('api.dashboard.sales-chart');
    Route::get('/dashboard/quick-stats', [DashboardApiController::class, 'quickStats'])->name('api.dashboard.quick-stats');

    // Items / Barang
    Route::get('/items', [ItemsApiController::class, 'index'])->name('api.items.index');
    Route::get('/items/search', [ItemsApiController::class, 'search'])->name('api.items.search');
    Route::get('/items/categories', [ItemsApiController::class, 'categories'])->name('api.items.categories');
    Route::get('/items/low-stock', [ItemsApiController::class, 'lowStock'])->name('api.items.low-stock');
    Route::post('/items/create', [ItemsApiController::class, 'store'])->name('api.items.create');
    Route::post('/items', [ItemsApiController::class, 'store'])->name('api.items.store');
    Route::get('/items/{id}', [ItemsApiController::class, 'detail'])->whereNumber('id')->name('api.items.detail');
    Route::match(['put', 'post'], '/items/{id}/update', [ItemsApiController::class, 'update'])->whereNumber('id')->name('api.items.ci-update');
    Route::put('/items/{id}', [ItemsApiController::class, 'update'])->whereNumber('id')->name('api.items.update');
    Route::match(['delete', 'post'], '/items/{id}/delete', [ItemsApiController::class, 'destroy'])->whereNumber('id')->name('api.items.ci-delete');
    Route::delete('/items/{id}', [ItemsApiController::class, 'destroy'])->whereNumber('id')->name('api.items.delete');

    // Services / Jasa
    Route::get('/services', [ServicesApiController::class, 'index'])->name('api.services.index');
    Route::get('/services/search', [ServicesApiController::class, 'search'])->name('api.services.search');
    Route::post('/services/create', [ServicesApiController::class, 'store'])->name('api.services.create');
    Route::post('/services', [ServicesApiController::class, 'store'])->name('api.services.store');
    Route::get('/services/{id}', [ServicesApiController::class, 'detail'])->whereNumber('id')->name('api.services.detail');
    Route::match(['put', 'post'], '/services/{id}/update', [ServicesApiController::class, 'update'])->whereNumber('id')->name('api.services.ci-update');
    Route::put('/services/{id}', [ServicesApiController::class, 'update'])->whereNumber('id')->name('api.services.update');
    Route::match(['delete', 'post'], '/services/{id}/delete', [ServicesApiController::class, 'destroy'])->whereNumber('id')->name('api.services.ci-delete');
    Route::delete('/services/{id}', [ServicesApiController::class, 'destroy'])->whereNumber('id')->name('api.services.delete');

    // Transactions (POS)
    Route::get('/transactions', [TransactionsApiController::class, 'index'])->name('api.transactions.index');
    Route::get('/transactions/today', [TransactionsApiController::class, 'today'])->name('api.transactions.today');
    Route::post('/transactions/create', [TransactionsApiController::class, 'store'])->name('api.transactions.create');
    Route::post('/transactions', [TransactionsApiController::class, 'store'])->name('api.transactions.store');
    Route::get('/transactions/{id}', [TransactionsApiController::class, 'detail'])->whereNumber('id')->name('api.transactions.detail');

    // Service Orders (Work Order)
    Route::get('/service-orders', [ServiceOrdersApiController::class, 'index'])->name('api.service-orders.index');
    Route::get('/service-orders/active', [ServiceOrdersApiController::class, 'active'])->name('api.service-orders.active');
    Route::post('/service-orders/create', [ServiceOrdersApiController::class, 'store'])->name('api.service-orders.create');
    Route::post('/service-orders', [ServiceOrdersApiController::class, 'store'])->name('api.service-orders.store');
    Route::get('/service-orders/{id}', [ServiceOrdersApiController::class, 'detail'])->whereNumber('id')->name('api.service-orders.detail');
    Route::match(['put', 'post'], '/service-orders/{id}/status', [ServiceOrdersApiController::class, 'updateStatus'])->whereNumber('id')->name('api.service-orders.status');

    // Receivables (Piutang)
    Route::get('/receivables', [ReceivablesApiController::class, 'index'])->name('api.receivables.index');
    Route::get('/receivables/summary', [ReceivablesApiController::class, 'summary'])->name('api.receivables.summary');
    Route::get('/receivables/overdue', [ReceivablesApiController::class, 'overdue'])->name('api.receivables.overdue');
    Route::get('/receivables/customer/{customerId}', [ReceivablesApiController::class, 'byCustomer'])->whereNumber('customerId')->name('api.receivables.by-customer');
    Route::get('/receivables/{id}', [ReceivablesApiController::class, 'detail'])->whereNumber('id')->name('api.receivables.detail');
    Route::post('/receivables/{id}/payment', [ReceivablesApiController::class, 'recordPayment'])->whereNumber('id')->name('api.receivables.payment');
    Route::get('/receivables/{id}/payments', [ReceivablesApiController::class, 'paymentHistory'])->whereNumber('id')->name('api.receivables.payments');

    // Customers
    Route::get('/customers', [CustomersApiController::class, 'index'])->name('api.customers.index');
    Route::get('/customers/search', [CustomersApiController::class, 'search'])->name('api.customers.search');
    Route::get('/customers/{id}', [CustomersApiController::class, 'detail'])->whereNumber('id')->name('api.customers.detail');

    // Notifications (Mobile Realtime Feed)
    Route::get('/notifications', [NotificationsApiController::class, 'index'])->name('api.notifications.index');
    Route::post('/notifications/read-all', [NotificationsApiController::class, 'markAllRead'])->name('api.notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationsApiController::class, 'markRead'])->whereNumber('id')->name('api.notifications.read');
});
