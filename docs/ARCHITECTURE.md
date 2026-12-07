# Arsitektur & Standar UI/UX YumaMotor Laravel

Dokumen ini menjelaskan struktur kode, lapisan service, RBAC, serta standar UI/UX (`spotv3`) yang diterapkan pada `YumaMotor-Laravel`.

---

## 1. Struktur Direktori Penting

```text
app/
├── Console/Commands/
│   └── MigrateFromMysql.php       # Migrasi data MySQL legacy -> PostgreSQL
├── Http/
│   ├── Controllers/               # Controller Inertia per modul
│   ├── Middleware/
│   │   ├── EnsureUserHasRole.php  # Middleware RBAC (`role:admin`, dll.)
│   │   └── HandleInertiaRequests.php
│   └── Requests/Auth/
│       └── LoginRequest.php       # Login via username + auto-upgrade hash Bcrypt $2a$
├── Models/                        # Eloquent models
└── Services/
    ├── CashflowService.php        # Pencatatan arus kas & saldo POS
    ├── HppCalculatorService.php   # Perhitungan HPP & margin
    └── InventoryService.php       # Mutasi & penyesuaian stok
resources/js/
├── Components/
│   ├── Breadcrumb.vue
│   ├── SelectInput.vue            # Komponen dropdown reusable (Teleport + search)
│   ├── Sidebar.vue                # Sidebar spotv3 + RBAC menu
│   └── UserMenu.vue               # Menu user + toggle Light/Dark mode
├── Layouts/
│   ├── AuthenticatedLayout.vue    # Layout utama h-screen overflow-hidden
│   └── GuestLayout.vue
├── Pages/                         # Halaman Inertia Vue 3 per modul
└── composables/
    └── useTheme.js                # State tema Light/Dark (.dark class)
```

---

## 2. Autentikasi & RBAC

- **Login Username:** Autentikasi menggunakan kolom `username` (bukan email) pada [LoginRequest.php](../app/Http/Requests/Auth/LoginRequest.php).
- **Status Aktif:** User dengan `is_active = false` ditolak saat login.
- **Upgrade Hash Legacy:** Password hash Bcrypt versi lama (`$2a$10$`) dari CI3 diverifikasi via `password_verify()` dan otomatis di-upgrade ke format `$2y$` Laravel saat login berhasil.
- **Role-Based Access Control (RBAC):**
  - Middleware alias `role` terdaftar di `bootstrap/app.php` menggunakan [EnsureUserHasRole.php](../app/Http/Middleware/EnsureUserHasRole.php).
  - Menu **Pengaturan** (`/users`, `/settings/*`, `/activity-logs`) dan fitur **Full Backup** di `/export` dibatasi khusus untuk user dengan `role === 'admin'`.

---

## 3. Standar UI/UX (`spotv3`)

- **Palet Warna:**
  - Sidebar: `#0f172a` (dark slate) dengan mode collapse, tooltip, dan flyout submenu.
  - Aksen utama: `#435ebe` (hover `#364fa8`).
  - Canvas: `bg-gray-50 dark:bg-gray-950`, kartu `bg-white dark:bg-gray-900`.
- **Table-Only Scrolling:**
  - `AuthenticatedLayout.vue` menggunakan `h-screen overflow-hidden` agar halaman luar tidak ikut scroll.
  - Kontainer tabel menggunakan `flex-1 min-h-0 overflow-auto` dengan header `sticky top-0` sehingga hanya isi tabel yang melakukan scroll.
- **Komponen `SelectInput.vue`:**
  - Seluruh elemen `<select>` bawaan browser telah digantikan dengan [SelectInput.vue](../resources/js/Components/SelectInput.vue).
  - Mendukung `Teleport` ke `body` (tidak terpotong `overflow-hidden`), auto-flip posisi atas/bawah, navigasi keyboard, serta pencarian otomatis ketika jumlah opsi lebih dari 7.
