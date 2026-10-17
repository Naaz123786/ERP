<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `business_goals` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('business_goals')) {
            Schema::create('business_goals', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('month_year', 7)->nullable();
                $table->string('sales_target', 255)->nullable();
                $table->string('collection_target', 255)->nullable();
                $table->string('expense_budget', 255)->nullable();
                $table->string('new_parties_target', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('business_goals', function (Blueprint $table) {
            if (!Schema::hasColumn('business_goals', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('business_goals', 'month_year')) { $table->string('month_year', 7)->nullable(); }
            if (!Schema::hasColumn('business_goals', 'sales_target')) { $table->string('sales_target', 255)->nullable(); }
            if (!Schema::hasColumn('business_goals', 'collection_target')) { $table->string('collection_target', 255)->nullable(); }
            if (!Schema::hasColumn('business_goals', 'expense_budget')) { $table->string('expense_budget', 255)->nullable(); }
            if (!Schema::hasColumn('business_goals', 'new_parties_target')) { $table->string('new_parties_target', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
