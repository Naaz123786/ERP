<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `crypto_audit_blocks` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('crypto_audit_blocks')) {
            Schema::create('crypto_audit_blocks', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('entity_type', 50)->default('SALE_INVOICE');
                $table->integer('entity_id')->nullable();
                $table->string('invoice_no', 100)->nullable();
                $table->dateTime('transaction_date')->nullable();
                $table->decimal('total_amount', 15, 2)->nullable();
                $table->string('prev_hash', 64)->nullable();
                $table->string('block_hash', 64)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('crypto_audit_blocks', function (Blueprint $table) {
            if (!Schema::hasColumn('crypto_audit_blocks', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'entity_type')) { $table->string('entity_type', 50)->default('SALE_INVOICE'); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'entity_id')) { $table->integer('entity_id')->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'invoice_no')) { $table->string('invoice_no', 100)->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'transaction_date')) { $table->dateTime('transaction_date')->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'total_amount')) { $table->decimal('total_amount', 15, 2)->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'prev_hash')) { $table->string('prev_hash', 64)->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'block_hash')) { $table->string('block_hash', 64)->nullable(); }
            if (!Schema::hasColumn('crypto_audit_blocks', 'created_at')) { $table->timestamp('created_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
