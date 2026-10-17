<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `loan_accounts` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('loan_accounts')) {
            Schema::create('loan_accounts', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('account_name', 255)->nullable();
                $table->string('lender_bank', 255)->nullable();
                $table->string('account_number', 255)->nullable();
                $table->text('description')->nullable();
                $table->decimal('current_balance', 14, 2)->nullable();
                $table->string('balance_as_of', 255)->nullable();
                $table->string('loan_received_in', 255)->nullable();
                $table->string('interest_rate', 255)->nullable();
                $table->decimal('term_duration_months', 6, 2)->nullable();
                $table->string('processing_fee', 255)->nullable();
                $table->string('processing_fee_paid_from', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('loan_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('loan_accounts', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'account_name')) { $table->string('account_name', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'lender_bank')) { $table->string('lender_bank', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'account_number')) { $table->string('account_number', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'current_balance')) { $table->decimal('current_balance', 14, 2)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'balance_as_of')) { $table->string('balance_as_of', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'loan_received_in')) { $table->string('loan_received_in', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'interest_rate')) { $table->string('interest_rate', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'term_duration_months')) { $table->decimal('term_duration_months', 6, 2)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'processing_fee')) { $table->string('processing_fee', 255)->nullable(); }
            if (!Schema::hasColumn('loan_accounts', 'processing_fee_paid_from')) { $table->string('processing_fee_paid_from', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
