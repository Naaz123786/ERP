<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `payment_types` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payment_types')) {
            Schema::create('payment_types', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('type_name', 255)->nullable();
                $table->string('account_holder_name', 255)->nullable();
                $table->string('account_number', 255)->nullable();
                $table->string('ifsc_code', 255)->nullable();
                $table->integer('upi_id')->nullable();
                $table->boolean('is_primary')->nullable();
                $table->decimal('opening_balance', 14, 2)->nullable();
                $table->date('opening_balance_date')->nullable();
                $table->boolean('print_qr_on_invoice')->nullable();
                $table->boolean('print_bank_details')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('payment_types', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_types', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('payment_types', 'type_name')) { $table->string('type_name', 255)->nullable(); }
            if (!Schema::hasColumn('payment_types', 'account_holder_name')) { $table->string('account_holder_name', 255)->nullable(); }
            if (!Schema::hasColumn('payment_types', 'account_number')) { $table->string('account_number', 255)->nullable(); }
            if (!Schema::hasColumn('payment_types', 'ifsc_code')) { $table->string('ifsc_code', 255)->nullable(); }
            if (!Schema::hasColumn('payment_types', 'upi_id')) { $table->integer('upi_id')->nullable(); }
            if (!Schema::hasColumn('payment_types', 'is_primary')) { $table->boolean('is_primary')->nullable(); }
            if (!Schema::hasColumn('payment_types', 'opening_balance')) { $table->decimal('opening_balance', 14, 2)->nullable(); }
            if (!Schema::hasColumn('payment_types', 'opening_balance_date')) { $table->date('opening_balance_date')->nullable(); }
            if (!Schema::hasColumn('payment_types', 'print_qr_on_invoice')) { $table->boolean('print_qr_on_invoice')->nullable(); }
            if (!Schema::hasColumn('payment_types', 'print_bank_details')) { $table->boolean('print_bank_details')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
