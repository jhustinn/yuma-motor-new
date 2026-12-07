<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MigrateFromMysql extends Command
{
    protected $signature = 'yuma:migrate-mysql
        {--host=127.0.0.1 : MySQL host}
        {--port=3306 : MySQL port}
        {--database=bengkel_finance : MySQL database name}
        {--username=root : MySQL username}
        {--password= : MySQL password}
        {--truncate : Truncate PostgreSQL target tables before importing}';

    protected $description = 'Migrate existing data from legacy CI3 MySQL (bengkel_finance) to PostgreSQL (yuma_motor)';

    /**
     * Ordered by foreign key dependencies.
     *
     * @var array<string, array{booleans?: list<string>, json?: list<string>}>
     */
    private array $tables = [
        'users' => ['booleans' => ['is_active']],
        'categories' => [],
        'brands' => ['booleans' => ['is_active']],
        'suppliers' => ['booleans' => ['is_active']],
        'items' => [],
        'supplier_items' => ['booleans' => ['is_preferred']],
        'services' => [],
        'mechanic_costs' => [],
        'customers' => ['booleans' => ['is_active']],
        'credit_settings' => [],
        'system_settings' => [],
        'activity_logs' => ['json' => ['old_data', 'new_data']],
        'transactions' => ['json' => ['transaction_data']],
        'transaction_items' => [],
        'service_orders' => ['json' => ['order_data']],
        'service_order_items' => [],
        'piutang' => [],
        'piutang_payments' => [],
        'stock_movements' => [],
        'purchase_orders' => [],
        'purchase_order_items' => [],
        'goods_receipts' => [],
        'goods_receipt_items' => [],
        'item_batches' => [],
        'reorder_alerts' => ['booleans' => ['is_active']],
        'returns' => ['booleans' => ['approval_required'], 'json' => ['return_data']],
        'return_items' => [],
        'damaged_stock' => [],
        'warranty_config' => ['booleans' => ['is_active']],
        'warranties' => [],
        'warranty_items' => ['booleans' => ['is_covered']],
        'warranty_claims' => [],
        'warranty_claim_items' => [],
        'pos_balances' => [],
        'pos_transactions' => [],
        'budget_categories' => ['booleans' => ['is_active']],
        'budgets' => [],
        'expenses' => [],
    ];

    public function handle(): int
    {
        Config::set('database.connections.legacy_mysql', [
            'driver' => 'mysql',
            'host' => $this->option('host'),
            'port' => $this->option('port'),
            'database' => $this->option('database'),
            'username' => $this->option('username'),
            'password' => $this->option('password') ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => false,
        ]);

        try {
            $mysql = DB::connection('legacy_mysql');
            $mysql->getPdo();
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke MySQL: '.$e->getMessage());

            return self::FAILURE;
        }

        $pg = DB::connection('pgsql');
        $this->info('Terhubung ke MySQL ('.$this->option('database').') dan PostgreSQL.');

        if ($this->option('truncate')) {
            $this->warn('Mengosongkan tabel target PostgreSQL...');
            foreach (array_reverse(array_keys($this->tables)) as $table) {
                if (Schema::connection('pgsql')->hasTable($table)) {
                    $pg->statement('TRUNCATE TABLE "'.$table.'" RESTART IDENTITY CASCADE');
                }
            }
        }

        $pg->beginTransaction();

        try {
            foreach ($this->tables as $table => $meta) {
                if (! $this->mysqlTableExists($mysql, $table) || ! Schema::connection('pgsql')->hasTable($table)) {
                    $this->line("  - Skip {$table} (tabel tidak ditemukan)");
                    continue;
                }

                $pgColumns = Schema::connection('pgsql')->getColumnListing($table);
                $booleans = $meta['booleans'] ?? [];
                $jsonCols = $meta['json'] ?? [];
                $count = 0;

                $mysql->table($table)->orderBy('id')->chunk(500, function ($rows) use ($pg, $table, $pgColumns, $booleans, $jsonCols, &$count): void {
                    $batch = [];
                    foreach ($rows as $row) {
                        $data = (array) $row;
                        $filtered = [];

                        foreach ($pgColumns as $col) {
                            if (! array_key_exists($col, $data)) {
                                continue;
                            }

                            $val = $data[$col];
                            if ($val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
                                $val = null;
                            } elseif (in_array($col, $booleans, true)) {
                                $val = (bool) $val;
                            } elseif (in_array($col, $jsonCols, true) && $val !== null) {
                                $decoded = json_decode((string) $val, true);
                                $val = json_last_error() === JSON_ERROR_NONE ? json_encode($decoded) : null;
                            }

                            $filtered[$col] = $val;
                        }

                        if (! empty($filtered)) {
                            $batch[] = $filtered;
                        }
                    }

                    if (! empty($batch)) {
                        $pg->table($table)->insertOrIgnore($batch);
                        $count += count($batch);
                    }
                });

                $this->resetSequence($pg, $table);
                $this->info("  ✓ {$table}: {$count} baris dimigrasi");
            }

            $pg->commit();
            $this->info('Migrasi data MySQL → PostgreSQL selesai.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $pg->rollBack();
            $this->error('Migrasi dibatalkan karena error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function mysqlTableExists($mysql, string $table): bool
    {
        $dbName = $this->option('database');
        $result = $mysql->select(
            'SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = ? AND table_name = ?',
            [$dbName, $table]
        );

        return ((int) ($result[0]->cnt ?? 0)) > 0;
    }

    private function resetSequence($pg, string $table): void
    {
        $pg->statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), true)");
    }
}
