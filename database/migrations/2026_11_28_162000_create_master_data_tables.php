<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->string('logo_url', 255)->nullable();
            $table->string('website', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('contact', 50)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('payment_terms', 100)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('unit', 20);
            $table->decimal('harga_beli', 12, 2);
            $table->decimal('ongkir', 12, 2)->default(0);
            $table->decimal('risiko', 5, 2)->default(0);
            $table->decimal('hpp', 12, 2);
            $table->decimal('harga_ecer', 12, 2);
            $table->decimal('harga_bengkel', 12, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->integer('warranty_months')->default(0);
            $table->date('last_sale_date')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('supplier_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('supplier_sku', 100)->nullable();
            $table->decimal('purchase_price', 15, 2);
            $table->integer('minimum_order_qty')->default(1);
            $table->integer('lead_time_days')->default(0);
            $table->boolean('is_preferred')->default(false);
            $table->date('last_purchase_date')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'item_id']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->decimal('hpp_per_jam', 12, 2);
            $table->decimal('harga_jual', 12, 2);
            $table->integer('estimated_duration')->default(60);
            $table->integer('warranty_days')->default(0);
            $table->integer('warranty_km')->nullable();
            $table->timestamps();
        });

        Schema::create('mechanic_costs', function (Blueprint $table) {
            $table->id();
            $table->integer('month');
            $table->integer('year');
            $table->decimal('total_biaya', 12, 2);
            $table->decimal('jam_produktif', 8, 2);
            $table->decimal('hpp_per_jam', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['month', 'year']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('phone', 20)->nullable()->index();
            $table->string('customer_type', 20)->default('biasa')->index(); // biasa | bengkel
            $table->text('address')->nullable();
            $table->string('vehicle_info', 200)->nullable();
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->decimal('total_piutang', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('credit_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 50)->unique();
            $table->string('setting_value', 255);
            $table->text('description')->nullable();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->string('setting_type', 20)->default('text'); // text | number | boolean | json | file
            $table->string('category', 50)->default('general')->index();
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 100)->nullable();
            $table->string('action', 50)->index();
            $table->string('module', 50)->index();
            $table->text('description');
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->jsonb('old_data')->nullable();
            $table->jsonb('new_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('credit_settings');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('mechanic_costs');
        Schema::dropIfExists('services');
        Schema::dropIfExists('supplier_items');
        Schema::dropIfExists('items');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
