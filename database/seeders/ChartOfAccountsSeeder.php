<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // 1. ASET (Normal: Debit)
            ['code' => '1-1101', 'name' => 'Kas Tunai', 'type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Kas tunai laci kasir'],
            ['code' => '1-1102', 'name' => 'Bank / Transfer / QRIS', 'type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Saldo rekening bank & pembayaran non-tunai'],
            ['code' => '1-1201', 'name' => 'Piutang Usaha', 'type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Tagihan kredit pelanggan & bengkel'],
            ['code' => '1-1301', 'name' => 'Persediaan Barang / Sparepart', 'type' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Nilai persediaan barang berdasarkan HPP'],
            ['code' => '1-2101', 'name' => 'Peralatan & Mesin Bengkel', 'type' => 'asset', 'normal_balance' => 'debit', 'is_system' => false, 'description' => 'Aset tetap peralatan bengkel'],

            // 2. KEWAJIBAN (Normal: Credit)
            ['code' => '2-1101', 'name' => 'Utang Usaha / Supplier', 'type' => 'liability', 'normal_balance' => 'credit', 'is_system' => true, 'description' => 'Kewajiban pembelian ke supplier'],
            ['code' => '2-1201', 'name' => 'Utang Gaji & Operasional', 'type' => 'liability', 'normal_balance' => 'credit', 'is_system' => false, 'description' => 'Kewajiban biaya yang masih harus dibayar'],

            // 3. MODAL (Normal: Credit)
            ['code' => '3-1001', 'name' => 'Modal Pemilik', 'type' => 'equity', 'normal_balance' => 'credit', 'is_system' => true, 'description' => 'Modal awal & setoran pemilik'],
            ['code' => '3-2001', 'name' => 'Laba Ditahan', 'type' => 'equity', 'normal_balance' => 'credit', 'is_system' => true, 'description' => 'Akumulasi laba ditahan'],
            ['code' => '3-3001', 'name' => 'Prive Pemilik', 'type' => 'equity', 'normal_balance' => 'debit', 'is_system' => false, 'description' => 'Pengambilan pribadi pemilik'],

            // 4. PENDAPATAN (Normal: Credit)
            ['code' => '4-1001', 'name' => 'Pendapatan Penjualan Barang', 'type' => 'revenue', 'normal_balance' => 'credit', 'is_system' => true, 'description' => 'Omzet penjualan sparepart & barang'],
            ['code' => '4-1002', 'name' => 'Pendapatan Jasa Servis', 'type' => 'revenue', 'normal_balance' => 'credit', 'is_system' => true, 'description' => 'Omzet jasa mekanik & servis'],
            ['code' => '4-2001', 'name' => 'Potongan / Diskon Penjualan', 'type' => 'revenue', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Kontra pendapatan atas diskon transaksi'],

            // 5. HPP (Normal: Debit)
            ['code' => '5-1001', 'name' => 'Harga Pokok Penjualan (HPP)', 'type' => 'cogs', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'HPP barang terjual'],

            // 6. BEBAN (Normal: Debit)
            ['code' => '6-1001', 'name' => 'Beban Operasional & Pengeluaran', 'type' => 'expense', 'normal_balance' => 'debit', 'is_system' => true, 'description' => 'Pengeluaran operasional rutin bengkel'],
            ['code' => '6-1002', 'name' => 'Beban Gaji Mekanik & Karyawan', 'type' => 'expense', 'normal_balance' => 'debit', 'is_system' => false, 'description' => 'Biaya tenaga kerja mekanik & staf'],
            ['code' => '6-1003', 'name' => 'Beban Listrik, Air & Sewa', 'type' => 'expense', 'normal_balance' => 'debit', 'is_system' => false, 'description' => 'Utilitas & sewa tempat bengkel'],
        ];

        foreach ($accounts as $acc) {
            ChartOfAccount::updateOrCreate(
                ['code' => $acc['code']],
                array_merge($acc, ['is_active' => true])
            );
        }
    }
}
