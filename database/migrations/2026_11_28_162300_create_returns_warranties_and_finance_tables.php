<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 50)->unique();
            $table->dateTime('return_date')->index();
            $table->string('reference_type', 30); // transaction | service_order
            $table->unsignedBigInteger('reference_id');
            $table->string('reference_number', 50);
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_return', 12, 2);
            $table->string('refund_method', 30); // cash | transfer | piutang | store_credit
            $table->decimal('refund_amount', 12, 2);
            $table->string('status', 20)->default('pending')->index(); // pending | approved | completed | rejected | void
            $table->boolean('approval_required')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->jsonb('return_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->cascadeOnDelete();
            $table->string('item_type', 20); // item | service | part
            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name', 200)->nullable();
            $table->integer('original_quantity');
            $table->integer('return_quantity');
            $table->decimal('original_price', 12, 2);
            $table->decimal('hpp', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->string('item_condition', 20)->default('good'); // good | damaged
            $table->string('return_reason', 30); // rusak | salah_beli | tidak_sesuai | lainnya
            $table->text('return_notes')->nullable();

            $table->index(['item_type', 'item_id']);
        });

        Schema::create('damaged_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->integer('quantity');
            $table->foreignId('return_id')->nullable()->constrained('returns')->nullOnDelete();
            $table->unsignedBigInteger('warranty_claim_id')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending | disposed | repaired | returned_to_supplier
            $table->timestamps();
        });

        Schema::create('warranty_config', function (Blueprint $table) {
            $table->id();
            $table->string('config_type', 20); // default | category | item
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->integer('warranty_period_days');
            $table->integer('warranty_period_km')->nullable();
            $table->string('applies_to', 20)->default('both'); // parts | service | both
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['config_type', 'reference_id']);
        });

        Schema::create('warranties', function (Blueprint $table) {
            $table->id();
            $table->string('warranty_number', 50)->unique();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnDelete();
            $table->string('wo_number', 50);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->nullable();
            $table->string('vehicle_plate', 20)->nullable();
            $table->date('start_date');
            $table->date('end_date')->index();
            $table->integer('warranty_days');
            $table->integer('warranty_km')->nullable();
            $table->string('status', 20)->default('active')->index(); // active | expired | claimed | void
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warranty_id')->constrained('warranties')->cascadeOnDelete();
            $table->string('item_type', 20)->default('part'); // part | service
            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name', 200)->nullable();
            $table->integer('quantity');
            $table->integer('warranty_period_days');
            $table->integer('warranty_period_km')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_covered')->default(true);
            $table->text('notes')->nullable();

            $table->index(['item_type', 'item_id']);
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 50)->unique();
            $table->dateTime('claim_date')->index();
            $table->foreignId('warranty_id')->constrained('warranties')->cascadeOnDelete();
            $table->foreignId('warranty_item_id')->nullable()->constrained('warranty_items')->nullOnDelete();
            $table->foreignId('service_order_id')->constrained('service_orders');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->nullable();
            $table->text('problem_description');
            $table->date('problem_date')->nullable();
            $table->integer('current_km')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->foreignId('inspection_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('inspection_date')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | in_progress | completed | rejected
            $table->string('action_taken', 30)->nullable(); // replace_part | repair | service_redo | reject
            $table->text('rejection_reason')->nullable();
            $table->decimal('parts_cost', 12, 2)->default(0);
            $table->decimal('service_cost', 12, 2)->default(0);
            $table->decimal('additional_charge', 12, 2)->default(0);
            $table->decimal('total_warranty_cost', 12, 2)->default(0);
            $table->text('resolution_notes')->nullable();
            $table->dateTime('completed_date')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('new_wo_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_claim_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('warranty_claims')->cascadeOnDelete();
            $table->string('item_type', 20); // part | service
            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name', 200)->nullable();
            $table->integer('quantity');
            $table->decimal('hpp', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->text('notes')->nullable();
        });

        Schema::create('pos_balances', function (Blueprint $table) {
            $table->id();
            $table->string('pos_type', 20)->unique(); // operasional | restok | laba
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('pos_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('pos_type', 20); // operasional | restok | laba
            $table->string('transaction_type', 20); // credit | debit
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('description', 255)->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('budget_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->integer('month');
            $table->integer('year');
            $table->foreignId('category_id')->constrained('budget_categories')->cascadeOnDelete();
            $table->decimal('budget_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['month', 'year', 'category_id']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date')->index();
            $table->foreignId('category_id')->constrained('budget_categories')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('description', 255);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('budget_categories');
        Schema::dropIfExists('pos_transactions');
        Schema::dropIfExists('pos_balances');
        Schema::dropIfExists('warranty_claim_items');
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('warranty_items');
        Schema::dropIfExists('warranties');
        Schema::dropIfExists('warranty_config');
        Schema::dropIfExists('damaged_stock');
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
    }
};
