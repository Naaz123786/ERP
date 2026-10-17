<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `salary_payments` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('employee_id')->nullable();
                $table->date('payment_date')->nullable();
                $table->string('salary_month', 255)->nullable();
                $table->decimal('amount_paid', 14, 2)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->text('notes')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('salary_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('salary_payments', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'employee_id')) { $table->integer('employee_id')->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'payment_date')) { $table->date('payment_date')->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'salary_month')) { $table->string('salary_month', 255)->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'amount_paid')) { $table->decimal('amount_paid', 14, 2)->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('salary_payments', 'notes')) { $table->text('notes')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
