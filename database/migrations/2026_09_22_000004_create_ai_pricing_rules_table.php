<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `ai_pricing_rules` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('ai_pricing_rules')) {
            Schema::create('ai_pricing_rules', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('rule_name', 100)->nullable();
                $table->decimal('min_qty', 14, 2)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('ai_pricing_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_pricing_rules', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('ai_pricing_rules', 'rule_name')) { $table->string('rule_name', 100)->nullable(); }
            if (!Schema::hasColumn('ai_pricing_rules', 'min_qty')) { $table->decimal('min_qty', 14, 2)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
