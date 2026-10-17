<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `purchases` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('purchases')) {
            Schema::create('purchases', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('bill_number', 255)->nullable();
                $table->date('bill_date')->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->decimal('paid_amount', 14, 2)->nullable();
                $table->string('phone_no', 255)->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->decimal('subtotal', 14, 2)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('purchases', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('purchases', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('purchases', 'bill_number')) { $table->string('bill_number', 255)->nullable(); }
            if (!Schema::hasColumn('purchases', 'bill_date')) { $table->date('bill_date')->nullable(); }
            if (!Schema::hasColumn('purchases', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'paid_amount')) { $table->decimal('paid_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'phone_no')) { $table->string('phone_no', 255)->nullable(); }
            if (!Schema::hasColumn('purchases', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('purchases', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('purchases', 'subtotal')) { $table->decimal('subtotal', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('purchases', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('purchases', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('purchases', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
