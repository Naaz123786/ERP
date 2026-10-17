<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `employee_advances` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('employee_advances')) {
            Schema::create('employee_advances', function (Blueprint $table) {
                $table->increments('id');
                $table->decimal('recovered_amount', 14, 2)->nullable();
                $table->string('status', 30)->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('employee_id')->nullable();
                $table->date('advance_date')->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->string('reason', 255)->nullable();
                $table->text('notes')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('employee_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_advances', 'recovered_amount')) { $table->decimal('recovered_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'employee_id')) { $table->integer('employee_id')->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'advance_date')) { $table->date('advance_date')->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'reason')) { $table->string('reason', 255)->nullable(); }
            if (!Schema::hasColumn('employee_advances', 'notes')) { $table->text('notes')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
