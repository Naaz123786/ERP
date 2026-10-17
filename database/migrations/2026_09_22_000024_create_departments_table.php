<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `departments` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('department_name', 255)->nullable();
                $table->string('dept_type', 30)->default('regular');
                $table->decimal('purchase_price', 14, 2)->default(0);
                $table->decimal('costing_amount', 14, 2)->default(0);
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('departments', function (Blueprint $table) {
            if (!Schema::hasColumn('departments', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('departments', 'department_name')) { $table->string('department_name', 255)->nullable(); }
            if (!Schema::hasColumn('departments', 'dept_type')) { $table->string('dept_type', 30)->default('regular'); }
            if (!Schema::hasColumn('departments', 'purchase_price')) { $table->decimal('purchase_price', 14, 2)->default(0); }
            if (!Schema::hasColumn('departments', 'costing_amount')) { $table->decimal('costing_amount', 14, 2)->default(0); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
