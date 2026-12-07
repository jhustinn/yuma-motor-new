# Schema & Migrasi Database (MySQL -> PostgreSQL)

Dokumen ini merangkum struktur migrasi database PostgreSQL dan cara memigrasikan data dari instalasi CodeIgniter 3 (`bengkel_finance` di MySQL).

---

## 1. Daftar File Migrasi Laravel

Semua schema berada di `database/migrations/`:

1. `0001_01_01_000000_create_users_table.php` — Tabel `users` (dengan `username`, `role`, `is_active`, `last_login`), `password_reset_tokens`, dan `sessions`.
2. `0001_01_01_000001_create_cache_table.php` — Tabel cache Laravel.
3. `0001_01_01_000002_create_jobs_table.php` — Tabel queue jobs Laravel.
4. `2026_11_28_161708_create_personal_access_tokens_table.php` — Tabel token Laravel Sanctum.
5. `2026_11_28_162000_create_master_data_tables.php` — Master data (`categories`, `brands`, `suppliers`, `customers`, `items`, `services`, `settings`, `activity_logs`, dll.).
6. `2026_11_28_162100_create_transactions_and_service_orders_tables.php` — Transaksi POS (`transactions`, `transaction_items`) dan Work Order (`service_orders`, `service_order_items`).
7. `2026_11_28_162200_create_inventory_and_purchase_order_tables.php` — Inventori & pengadaan (`stock_movements`, `purchase_orders`, `purchase_order_items`).
8. `2026_11_28_162300_create_returns_warranties_and_finance_tables.php` — Retur, garansi, piutang, arus kas, dan anggaran (`returns`, `warranties`, `piutang`, `cashflows`, `budgets`, dll.).

---

## 2. Menjalankan Migrasi Schema

Pastikan database `yuma_motor` sudah dibuat di PostgreSQL, lalu jalankan:

```bash
php artisan migrate --force
```

---

## 3. Migrasi Data dari MySQL Legacy (`yuma:migrate-mysql`)

Command [MigrateFromMysql.php](../app/Console/Commands/MigrateFromMysql.php) memindahkan seluruh data dari database MySQL `bengkel_finance` ke PostgreSQL `yuma_motor`.

### Cara Menjalankan

```bash
php artisan yuma:migrate-mysql --truncate
```

### Hal yang Ditangani Otomatis oleh Command

- **Truncate aman:** Membersihkan tabel target terlebih dahulu sebelum import ulang jika opsi `--truncate` diberikan.
- **Konversi tanggal invalid:** Nilai MySQL `0000-00-00` / `0000-00-00 00:00:00` otomatis dikonversi menjadi `NULL` agar valid di PostgreSQL.
- **Reset PostgreSQL Sequence:** Setelah data masuk beserta `id` aslinya, seluruh sequence (`setval`) di-reset ke `MAX(id)` agar insert baru berikutnya tidak mengalami bentrok primary key.
