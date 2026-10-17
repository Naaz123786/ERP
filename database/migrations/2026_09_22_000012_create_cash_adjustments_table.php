<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `cash_adjustments` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('cash_adjustments')) {
            Schema::create('cash_adjustments', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('user_id')->nullable();
                $table->string('adjustment_type', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->date('adjustment_date')->nullable();
                $table->text('description')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('cash_adjustments', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_adjustments', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('cash_adjustments', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('cash_adjustments', 'adjustment_type')) { $table->string('adjustment_type', 255)->nullable(); }
            if (!Schema::hasColumn('cash_adjustments', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('cash_adjustments', 'adjustment_date')) { $table->date('adjustment_date')->nullable(); }
            if (!Schema::hasColumn('cash_adjustments', 'description')) { $table->text('description')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
