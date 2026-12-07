<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Export/Index', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function itemsCsv(): StreamedResponse
    {
        return $this->streamCsv(
            'items_export_'.now()->format('Y-m-d_His').'.csv',
            ['code', 'name', 'category', 'unit', 'harga_beli', 'ongkir', 'risiko', 'hpp', 'harga_ecer', 'harga_bengkel', 'stock', 'min_stock'],
            Item::with('category:id,name')->orderBy('name')->get()->map(fn ($i) => [
                $i->code, $i->name, $i->category?->name ?? '', $i->unit,
                $i->harga_beli, $i->ongkir, $i->risiko, $i->hpp,
                $i->harga_ecer, $i->harga_bengkel, $i->stock, $i->min_stock,
            ])->all()
        );
    }

    public function itemsTemplate(): StreamedResponse
    {
        return $this->streamCsv(
            'template_import_barang.csv',
            ['code', 'name', 'unit', 'harga_beli', 'ongkir', 'risiko', 'harga_ecer', 'harga_bengkel', 'stock', 'min_stock'],
            [
                ['OLI-001', 'Oli MPX2 0.8L', 'botol', 38000, 1000, 2, 50000, 45000, 20, 5],
            ]
        );
    }

    public function importItems(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);
        $rows = array_map('str_getcsv', file($request->file('file')->getRealPath()));
        $header = array_map('trim', array_shift($rows) ?: []);
        $imported = 0;

        foreach ($rows as $row) {
            if (count($row) < 2) {
                continue;
            }
            $data = array_combine($header, array_pad($row, count($header), null));
            if (empty($data['code']) || empty($data['name'])) {
                continue;
            }
            $beli = (float) ($data['harga_beli'] ?? 0);
            $ongkir = (float) ($data['ongkir'] ?? 0);
            $risiko = (float) ($data['risiko'] ?? 0);
            $hpp = $beli + $ongkir + ($beli * $risiko / 100);

            Item::updateOrCreate(
                ['code' => trim($data['code'])],
                [
                    'name' => trim($data['name']),
                    'unit' => trim($data['unit'] ?? 'pcs'),
                    'harga_beli' => $beli,
                    'ongkir' => $ongkir,
                    'risiko' => $risiko,
                    'hpp' => $hpp,
                    'harga_ecer' => (float) ($data['harga_ecer'] ?? 0),
                    'harga_bengkel' => (float) ($data['harga_bengkel'] ?? 0),
                    'stock' => (int) ($data['stock'] ?? 0),
                    'min_stock' => (int) ($data['min_stock'] ?? 0),
                ]
            );
            $imported++;
        }

        return back()->with('success', "Berhasil import {$imported} data barang.");
    }

    public function servicesCsv(): StreamedResponse
    {
        return $this->streamCsv(
            'services_export_'.now()->format('Y-m-d_His').'.csv',
            ['code', 'name', 'hpp_per_jam', 'harga_jual', 'estimated_duration', 'warranty_days'],
            Service::orderBy('name')->get()->map(fn ($s) => [
                $s->code, $s->name, $s->hpp_per_jam, $s->harga_jual, $s->estimated_duration, $s->warranty_days,
            ])->all()
        );
    }

    public function servicesTemplate(): StreamedResponse
    {
        return $this->streamCsv(
            'template_import_jasa.csv',
            ['code', 'name', 'hpp_per_jam', 'harga_jual', 'estimated_duration', 'warranty_days'],
            [
                ['SRV-001', 'Servis Ringan Matic', 25000, 65000, 45, 7],
            ]
        );
    }

    public function importServices(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);
        $rows = array_map('str_getcsv', file($request->file('file')->getRealPath()));
        $header = array_map('trim', array_shift($rows) ?: []);
        $imported = 0;

        foreach ($rows as $row) {
            if (count($row) < 2) {
                continue;
            }
            $data = array_combine($header, array_pad($row, count($header), null));
            if (empty($data['code']) || empty($data['name'])) {
                continue;
            }
            Service::updateOrCreate(
                ['code' => trim($data['code'])],
                [
                    'name' => trim($data['name']),
                    'hpp_per_jam' => (float) ($data['hpp_per_jam'] ?? 0),
                    'harga_jual' => (float) ($data['harga_jual'] ?? 0),
                    'estimated_duration' => (int) ($data['estimated_duration'] ?? 60),
                    'warranty_days' => (int) ($data['warranty_days'] ?? 0),
                ]
            );
            $imported++;
        }

        return back()->with('success', "Berhasil import {$imported} data jasa.");
    }

    public function stockCsv(Request $request): StreamedResponse
    {
        $categoryId = $request->integer('category_id');
        $items = Item::with('category:id,name')
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('name')
            ->get();

        return $this->streamCsv(
            'stock_report_'.now()->format('Y-m-d_His').'.csv',
            ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Min Stok', 'HPP', 'Nilai Stok (HPP)'],
            $items->map(fn ($i) => [
                $i->code, $i->name, $i->category?->name ?? '-', $i->unit,
                $i->stock, $i->min_stock, $i->hpp, $i->stock * $i->hpp,
            ])->all()
        );
    }

    public function transactionsJson(Request $request): StreamedResponse
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $data = Transaction::with('items')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->orderByDesc('transaction_date')
            ->get();

        return $this->streamJson('transactions_'.now()->format('Y-m-d_His').'.json', $data);
    }

    public function serviceOrdersJson(Request $request): StreamedResponse
    {
        $dateFrom = $request->string('date_from')->toString();
        $dateTo = $request->string('date_to')->toString();

        $data = ServiceOrder::with('items')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->orderByDesc('order_date')
            ->get();

        return $this->streamJson('service_orders_'.now()->format('Y-m-d_His').'.json', $data);
    }

    public function stockJson(Request $request): StreamedResponse
    {
        $categoryId = $request->integer('category_id');
        $items = Item::with('category:id,name')
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('name')
            ->get();

        return $this->streamJson('stock_'.now()->format('Y-m-d_His').'.json', $items);
    }

    public function budgetJson(Request $request): StreamedResponse
    {
        $month = $request->integer('month');
        $year = $request->integer('year');

        $budgets = DB::table('budgets')
            ->when($month > 0, fn ($q) => $q->where('month', $month))
            ->when($year > 0, fn ($q) => $q->where('year', $year))
            ->get();

        $expenses = DB::table('expenses')
            ->when($month > 0, fn ($q) => $q->whereMonth('expense_date', $month))
            ->when($year > 0, fn ($q) => $q->whereYear('expense_date', $year))
            ->get();

        return $this->streamJson('budget_'.now()->format('Y-m-d_His').'.json', [
            'budgets' => $budgets,
            'expenses' => $expenses,
        ]);
    }

    public function fullBackup(): StreamedResponse
    {
        $tables = ['categories', 'brands', 'suppliers', 'items', 'services', 'customers', 'transactions', 'transaction_items', 'service_orders', 'service_order_items', 'piutang', 'pos_balances', 'budgets', 'expenses'];
        $backup = ['exported_at' => now()->toIso8601String(), 'tables' => []];
        foreach ($tables as $t) {
            $backup['tables'][$t] = DB::table($t)->get();
        }

        return $this->streamJson('yumamotor_full_backup_'.now()->format('Y-m-d_His').'.json', $backup);
    }

    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function streamJson(string $filename, mixed $data): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }
}
