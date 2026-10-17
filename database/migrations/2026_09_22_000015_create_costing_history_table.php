<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `costing_history` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('costing_history')) {
            Schema::create('costing_history', function (Blueprint $table) {
                $table->increments('id');
                $table->string('cost_type', 50)->nullable();
                $table->decimal('per_unit_cost', 14, 2)->default(0);
                $table->decimal('total_discount', 14, 2)->default(0);
                $table->date('costing_date')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('item_id')->nullable();
                $table->decimal('output_qty', 14, 2)->default(1);
                $table->decimal('total_cost', 14, 2)->default(0);
                $table->integer('department_id')->default(0);
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('costing_history', function (Blueprint $table) {
            if (!Schema::hasColumn('costing_history', 'cost_type')) { $table->string('cost_type', 50)->nullable(); }
            if (!Schema::hasColumn('costing_history', 'per_unit_cost')) { $table->decimal('per_unit_cost', 14, 2)->default(0); }
            if (!Schema::hasColumn('costing_history', 'total_discount')) { $table->decimal('total_discount', 14, 2)->default(0); }
            if (!Schema::hasColumn('costing_history', 'costing_date')) { $table->date('costing_date')->nullable(); }
            if (!Schema::hasColumn('costing_history', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('costing_history', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('costing_history', 'output_qty')) { $table->decimal('output_qty', 14, 2)->default(1); }
            if (!Schema::hasColumn('costing_history', 'total_cost')) { $table->decimal('total_cost', 14, 2)->default(0); }
            if (!Schema::hasColumn('costing_history', 'department_id')) { $table->integer('department_id')->default(0); }
            if (!Schema::hasColumn('costing_history', 'created_at')) { $table->timestamp('created_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
