<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `attendance` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('attendance')) {
            Schema::create('attendance', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('employee_id')->nullable();
                $table->date('attendance_date')->nullable();
                $table->string('status', 30)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('attendance', function (Blueprint $table) {
            if (!Schema::hasColumn('attendance', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('attendance', 'employee_id')) { $table->integer('employee_id')->nullable(); }
            if (!Schema::hasColumn('attendance', 'attendance_date')) { $table->date('attendance_date')->nullable(); }
            if (!Schema::hasColumn('attendance', 'status')) { $table->string('status', 30)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
