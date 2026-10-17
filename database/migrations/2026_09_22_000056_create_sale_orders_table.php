<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `sale_orders` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('sale_orders')) {
            Schema::create('sale_orders', function (Blueprint $table) {
                $table->increments('id');
                $table->string('status', 50)->default('open');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('order_no', 255)->nullable();
                $table->date('order_date')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->string('phone_no', 255)->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->text('terms_conditions')->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('sale_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_orders', 'status')) { $table->string('status', 50)->default('open'); }
            if (!Schema::hasColumn('sale_orders', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'order_no')) { $table->string('order_no', 255)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'order_date')) { $table->date('order_date')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'due_date')) { $table->date('due_date')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'phone_no')) { $table->string('phone_no', 255)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'terms_conditions')) { $table->text('terms_conditions')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('sale_orders', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
