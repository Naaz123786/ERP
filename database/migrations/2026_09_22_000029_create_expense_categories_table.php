<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `expense_categories` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('category_name', 255)->nullable();
                $table->string('category_type', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('expense_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('expense_categories', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('expense_categories', 'category_name')) { $table->string('category_name', 255)->nullable(); }
            if (!Schema::hasColumn('expense_categories', 'category_type')) { $table->string('category_type', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
