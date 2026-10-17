<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `employees` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('employee_name', 255)->nullable();
                $table->string('phone_number', 255)->nullable();
                $table->string('designation', 255)->nullable();
                $table->string('salary_type', 255)->nullable();
                $table->decimal('salary_divide_days', 6, 2)->nullable();
                $table->decimal('monthly_salary', 14, 2)->nullable();
                $table->string('daily_wage', 255)->nullable();
                $table->date('joining_date')->nullable();
                $table->string('status', 30)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('employees', 'employee_name')) { $table->string('employee_name', 255)->nullable(); }
            if (!Schema::hasColumn('employees', 'phone_number')) { $table->string('phone_number', 255)->nullable(); }
            if (!Schema::hasColumn('employees', 'designation')) { $table->string('designation', 255)->nullable(); }
            if (!Schema::hasColumn('employees', 'salary_type')) { $table->string('salary_type', 255)->nullable(); }
            if (!Schema::hasColumn('employees', 'salary_divide_days')) { $table->decimal('salary_divide_days', 6, 2)->nullable(); }
            if (!Schema::hasColumn('employees', 'monthly_salary')) { $table->decimal('monthly_salary', 14, 2)->nullable(); }
            if (!Schema::hasColumn('employees', 'daily_wage')) { $table->string('daily_wage', 255)->nullable(); }
            if (!Schema::hasColumn('employees', 'joining_date')) { $table->date('joining_date')->nullable(); }
            if (!Schema::hasColumn('employees', 'status')) { $table->string('status', 30)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
