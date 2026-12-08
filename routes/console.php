<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('yuma:sync-journals', function () {
    $count = app(\App\Services\AccountingService::class)->syncHistoricalJournals();
    $this->info("Synced {$count} auto-journals.");
})->purpose('Sync historical POS, Service Order, Piutang, and Expense records to accounting journals');
