<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with default YumaMotor baseline data.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@yumamotor.local',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Kasir Bengkel',
                'email' => 'kasir@yumamotor.local',
                'password' => Hash::make('kasir123'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        foreach (['operasional', 'restok', 'laba'] as $posType) {
            DB::table('pos_balances')->updateOrInsert(
                ['pos_type' => $posType],
                ['balance' => 0, 'updated_at' => now()]
            );
        }

        $creditSettings = [
            ['default_due_days', '30', 'Jatuh tempo default (hari)'],
            ['minimum_down_payment_percentage', '0', 'Persentase DP minimal (0-100)'],
            ['enable_late_penalty', '0', 'Aktifkan denda keterlambatan (0=tidak, 1=ya)'],
            ['late_penalty_percentage', '0', 'Persentase denda per hari (%)'],
            ['enable_credit_limit_check', '1', 'Cek limit kredit customer (0=tidak, 1=ya)'],
        ];

        foreach ($creditSettings as [$key, $value, $description]) {
            DB::table('credit_settings')->updateOrInsert(
                ['setting_key' => $key],
                ['setting_value' => $value, 'description' => $description, 'updated_at' => now()]
            );
        }

        $systemSettings = [
            ['company_name', 'Yuma Motor', 'text', 'general', 'Nama bengkel/perusahaan'],
            ['company_address', 'Jl. Contoh No. 123, Jakarta', 'text', 'general', 'Alamat lengkap bengkel'],
            ['company_phone', '021-12345678', 'text', 'general', 'Nomor telepon bengkel'],
            ['company_email', 'info@yumamotor.com', 'text', 'general', 'Email bengkel'],
            ['timezone', 'Asia/Jakarta', 'text', 'general', 'Timezone sistem'],
            ['currency', 'IDR', 'text', 'general', 'Mata uang'],
            ['currency_symbol', 'Rp', 'text', 'general', 'Simbol mata uang'],
            ['invoice_prefix', 'INV', 'text', 'invoice', 'Prefix nomor invoice'],
            ['wo_prefix', 'WO', 'text', 'service', 'Prefix nomor work order'],
            ['po_prefix', 'PO', 'text', 'purchase', 'Prefix nomor purchase order'],
            ['gr_prefix', 'GR', 'text', 'purchase', 'Prefix nomor goods receipt'],
            ['return_prefix', 'RTN', 'text', 'return', 'Prefix nomor retur'],
        ];

        foreach ($systemSettings as [$key, $value, $type, $category, $description]) {
            DB::table('system_settings')->updateOrInsert(
                ['setting_key' => $key],
                [
                    'setting_value' => $value,
                    'setting_type' => $type,
                    'category' => $category,
                    'description' => $description,
                    'updated_at' => now(),
                ]
            );
        }
    }
}
