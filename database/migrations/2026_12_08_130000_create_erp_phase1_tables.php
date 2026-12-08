<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Mapping COA on budget_categories
        Schema::table('budget_categories', function (Blueprint $table) {
            $table->foreignId('coa_account_id')
                ->nullable()
                ->after('description')
                ->constrained('chart_of_accounts')
                ->nullOnDelete();
        });

        // 2. Cashier Shifts (Buka/Tutup Kasir & Rekonsiliasi Kas)
        Schema::create('cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('opened_at')->index();
            $table->timestamp('closed_at')->nullable()->index();
            $table->decimal('opening_cash', 15, 2)->default(0);
            $table->decimal('expected_cash', 15, 2)->default(0);
            $table->decimal('expected_transfer', 15, 2)->default(0);
            $table->decimal('actual_cash', 15, 2)->nullable();
            $table->decimal('cash_difference', 15, 2)->default(0);
            $table->string('status', 20)->default('open')->index(); // open | closed
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Supplier Payables (Utang Usaha / Accounts Payable)
        Schema::create('supplier_payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->string('invoice_number', 60)->index();
            $table->date('payable_date')->index();
            $table->date('due_date')->index();
            $table->decimal('total_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2);
            $table->string('status', 20)->default('belum_lunas')->index(); // belum_lunas | lunas | overdue
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_payable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_payable_id')->constrained('supplier_payables')->cascadeOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('payment_amount', 15, 2);
            $table->string('payment_method', 20)->default('transfer'); // cash | transfer
            $table->decimal('remaining_after_payment', 15, 2);
            $table->text('notes')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // 4. Mechanics & Service Order Enhancements (Mekanik, Komisi, Odometer KM, Next Service)
        Schema::create('mechanics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 25)->nullable();
            $table->string('specialty', 100)->nullable();
            $table->decimal('commission_rate', 5, 2)->default(0); // % dari jasa servis
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('service_orders', function (Blueprint $table) {
            $table->foreignId('mechanic_id')
                ->nullable()
                ->after('user_id')
                ->constrained('mechanics')
                ->nullOnDelete();
            $table->unsignedInteger('odometer_km')->nullable()->after('vehicle_type');
            $table->date('next_service_date')->nullable()->after('due_date')->index();
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mechanic_id');
            $table->dropColumn(['odometer_km', 'next_service_date']);
        });
        Schema::dropIfExists('mechanics');
        Schema::dropIfExists('supplier_payable_payments');
        Schema::dropIfExists('supplier_payables');
        Schema::dropIfExists('cashier_shifts');
        Schema::table('budget_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coa_account_id');
        });
    }
};
