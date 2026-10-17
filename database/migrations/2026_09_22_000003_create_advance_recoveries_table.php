<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `advance_recoveries` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('advance_recoveries')) {
            Schema::create('advance_recoveries', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('advance_id')->nullable();
                $table->integer('salary_payment_id')->nullable();
                $table->integer('employee_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->string('salary_month', 255)->nullable();
                $table->string('amount_recovered', 255)->nullable();
                $table->date('recovery_date')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('advance_recoveries', function (Blueprint $table) {
            if (!Schema::hasColumn('advance_recoveries', 'advance_id')) { $table->integer('advance_id')->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'salary_payment_id')) { $table->integer('salary_payment_id')->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'employee_id')) { $table->integer('employee_id')->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'salary_month')) { $table->string('salary_month', 255)->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'amount_recovered')) { $table->string('amount_recovered', 255)->nullable(); }
            if (!Schema::hasColumn('advance_recoveries', 'recovery_date')) { $table->date('recovery_date')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
