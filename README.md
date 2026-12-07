# YumaMotor — Sistem Manajemen Bengkel & POS (Laravel 12 + Inertia Vue 3 + PostgreSQL)

Aplikasi manajemen bengkel motor, Point of Sale (POS), Service Order, Inventori, Purchase Order, Retur & Garansi, Keuangan/Cashflow, Anggaran, Laporan, dan AI Analytics yang dimigrasi dari CodeIgniter 3 + MySQL ke **Laravel 12 + Inertia.js + Vue 3 + Tailwind CSS + PostgreSQL** dengan tema **`spotv3`** (Light & Dark Mode).

---

## Tech Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`, Laravel Sanctum `^4.0`, Tightenco Ziggy `^2.0`
- **Frontend:** Inertia.js (`@inertiajs/vue3`), Vue 3, Tailwind CSS (`darkMode: 'class'`), Vite
- **Database:** PostgreSQL (`yuma_motor`)
- **UI Theme:** `spotv3` (`#0f172a` dark slate sidebar, `#435ebe` primary accent, collapsible sidebar, table-only scrolling, reusable `SelectInput.vue`)

---

## Prasyarat

- PHP `>= 8.2` dengan ekstensi `pdo_pgsql`, `pgsql` (dan `pdo_mysql` jika menjalankan migrasi data dari MySQL lama)
- Composer
- Node.js `>= 18` & NPM
- PostgreSQL `>= 14`

---

## Instalasi & Setup

1. **Clone repositori**
   ```bash
   git clone https://github.com/jhustinn/yuma-motor-new.git
   cd yuma-motor-new
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi PostgreSQL di `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=yuma_motor
   DB_USERNAME=postgres
   DB_PASSWORD=
   ```

4. **Jalankan Migrasi Database**
   ```bash
   php artisan migrate --force
   ```

5. **Build Asset & Jalankan Server**
   ```bash
   npm run build
   php artisan serve --host=127.0.0.1 --port=8090
   ```
   Akses aplikasi melalui `http://127.0.0.1:8090`.

   Untuk mode development (hot reload):
   ```bash
   npm run dev
   ```

---

## Migrasi Data dari Legacy CodeIgniter 3 (MySQL)

Jika Anda memigrasikan data dari database MySQL legacy (`bengkel_finance`), jalankan command Artisan berikut:

```bash
php artisan yuma:migrate-mysql --truncate
```

Detail lengkap mengenai schema PostgreSQL, konversi data, dan upgrade otomatis hash Bcrypt `$2a$` ke `$2y$` tersedia di [docs/DATABASE_MIGRATION.md](docs/DATABASE_MIGRATION.md).

---

## Modul Utama

| Modul | Route Utama | Keterangan |
| :--- | :--- | :--- |
| **Dashboard** | `/dashboard` | KPI, perbandingan periode, grafik tren penjualan & kategori, aging piutang, stok menipis |
| **POS & Transaksi** | `/transactions`, `/transactions/pos` | Kasir POS dual-pricing (Ecer & Bengkel), riwayat gabungan POS + Service Order |
| **Service Order** | `/service-orders` | Work Order bengkel, status pengerjaan, estimasi & pembayaran |
| **Master Data** | `/items`, `/services`, `/customers`, `/categories`, `/brands`, `/suppliers` | Barang (Fast/Medium/Slow moving & margin), Jasa, Pelanggan, Kategori, Brand, Supplier |
| **Inventori** | `/inventory`, `/inventory/movements`, `/inventory/operation` | Ringkasan stok, mutasi stok, stok masuk/keluar/opname |
| **Purchase Order** | `/purchase-orders`, `/purchase-orders/reorder-alerts` | Pemesanan supplier, progress penerimaan, reorder alert |
| **Retur & Garansi** | `/returns`, `/returns/warranties` | Retur penjualan/pembelian & klaim garansi |
| **Keuangan & Piutang** | `/cashflow`, `/receivables`, `/budgets` | Arus kas (POS Tunai/QRIS/Transfer), Bayar Gaji, Transfer Laba, Piutang & Anggaran |
| **Laporan & Export** | `/reports`, `/export` | Hub laporan, export/import CSV, export JSON, backup penuh (Admin) |
| **AI Analytics** | `/ai-analytics` | Analitik & prediksi berbasis data transaksi |
| **Pengaturan (Admin)** | `/users`, `/settings/system`, `/settings/credit`, `/activity-logs` | Manajemen user, konfigurasi sistem, limit kredit, log aktivitas |

---

## Dokumentasi Lanjutan

- [Arsitektur & Standar UI/UX (`docs/ARCHITECTURE.md`)](docs/ARCHITECTURE.md)
- [Schema & Migrasi Database (`docs/DATABASE_MIGRATION.md`)](docs/DATABASE_MIGRATION.md)
