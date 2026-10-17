<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `tally_vouchers` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('tally_vouchers')) {
            Schema::create('tally_vouchers', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('voucher_type', 50)->nullable();
                $table->string('voucher_no', 50)->nullable();
                $table->date('voucher_date')->nullable();
                $table->string('debit_ledger', 150)->nullable();
                $table->string('credit_ledger', 150)->nullable();
                $table->decimal('amount', 12, 2)->nullable();
                $table->text('narration')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('tally_vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('tally_vouchers', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'voucher_type')) { $table->string('voucher_type', 50)->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'voucher_no')) { $table->string('voucher_no', 50)->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'voucher_date')) { $table->date('voucher_date')->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'debit_ledger')) { $table->string('debit_ledger', 150)->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'credit_ledger')) { $table->string('credit_ledger', 150)->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'amount')) { $table->decimal('amount', 12, 2)->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'narration')) { $table->text('narration')->nullable(); }
            if (!Schema::hasColumn('tally_vouchers', 'created_at')) { $table->timestamp('created_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
