<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->dateTime('transaction_date')->index();
            $table->string('customer_name', 100)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_type', 20)->default('biasa'); // biasa | bengkel
            $table->string('vehicle_info', 100)->nullable();
            $table->decimal('subtotal_items', 12, 2)->default(0);
            $table->decimal('subtotal_services', 12, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->string('discount_type', 20)->default('none')->index(); // none | rupiah | percent
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('payment_amount', 12, 2);
            $table->decimal('payment_change', 12, 2)->default(0);
            $table->string('payment_method', 20)->default('cash'); // cash | transfer
            $table->string('payment_status', 20)->default('lunas')->index(); // lunas | kredit
            $table->decimal('down_payment', 12, 2)->default(0);
            $table->date('due_date')->nullable()->index();
            $table->jsonb('transaction_data')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('item_type', 20); // item | service
            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name', 200)->nullable();
            $table->integer('quantity');
            $table->decimal('hpp', 12, 2);
            $table->decimal('price', 12, 2);
            $table->decimal('subtotal', 12, 2);

            $table->index(['item_type', 'item_id']);
        });

        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('wo_number', 50)->unique();
            $table->dateTime('order_date')->index();
            $table->string('customer_name', 100)->index();
            $table->string('customer_phone', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_type', 20)->default('biasa'); // biasa | bengkel
            $table->string('vehicle_plate', 20)->index();
            $table->string('vehicle_type', 100)->nullable();
            $table->text('keluhan')->nullable();
            $table->decimal('subtotal_services', 12, 2)->default(0);
            $table->decimal('subtotal_parts', 12, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->string('discount_type', 20)->default('none')->index(); // none | rupiah | percent
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('payment_amount', 12, 2);
            $table->decimal('payment_change', 12, 2)->default(0);
            $table->string('payment_method', 20)->default('cash'); // cash | transfer
            $table->string('payment_status', 20)->default('lunas')->index(); // lunas | kredit
            $table->decimal('down_payment', 12, 2)->default(0);
            $table->date('due_date')->nullable()->index();
            $table->string('status', 20)->default('pending')->index(); // pending | in_progress | completed | cancelled
            $table->jsonb('order_data')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnDelete();
            $table->string('item_type', 20); // service | part
            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name', 200)->nullable();
            $table->integer('quantity');
            $table->decimal('hpp', 12, 2);
            $table->decimal('price', 12, 2);
            $table->decimal('subtotal', 12, 2);

            $table->index(['item_type', 'item_id']);
        });

        Schema::create('piutang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('reference_type', 30); // transaction | service_order
            $table->unsignedBigInteger('reference_id');
            $table->string('invoice_number', 50);
            $table->date('transaction_date');
            $table->date('due_date')->index();
            $table->decimal('total_amount', 12, 2);
            $table->decimal('down_payment', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->string('status', 20)->default('belum_lunas')->index(); // belum_lunas | lunas | overdue
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('piutang_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('piutang_id')->constrained('piutang')->cascadeOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('payment_amount', 12, 2);
            $table->string('payment_method', 20)->default('cash'); // cash | transfer
            $table->decimal('remaining_after_payment', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piutang_payments');
        Schema::dropIfExists('piutang');
        Schema::dropIfExists('service_order_items');
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
    }
};
