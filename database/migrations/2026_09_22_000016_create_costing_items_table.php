<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `costing_items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('costing_items')) {
            Schema::create('costing_items', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('item_id')->nullable();
                $table->decimal('qty', 14, 2)->default(0);
                $table->integer('costing_history_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->string('item_name', 150)->nullable();
                $table->string('unit', 255)->nullable();
                $table->decimal('discount', 14, 2)->default(0);
                $table->string('rate', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('costing_items', function (Blueprint $table) {
            if (!Schema::hasColumn('costing_items', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('costing_items', 'qty')) { $table->decimal('qty', 14, 2)->default(0); }
            if (!Schema::hasColumn('costing_items', 'costing_history_id')) { $table->integer('costing_history_id')->nullable(); }
            if (!Schema::hasColumn('costing_items', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('costing_items', 'item_name')) { $table->string('item_name', 150)->nullable(); }
            if (!Schema::hasColumn('costing_items', 'unit')) { $table->string('unit', 255)->nullable(); }
            if (!Schema::hasColumn('costing_items', 'discount')) { $table->decimal('discount', 14, 2)->default(0); }
            if (!Schema::hasColumn('costing_items', 'rate')) { $table->string('rate', 255)->nullable(); }
            if (!Schema::hasColumn('costing_items', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
