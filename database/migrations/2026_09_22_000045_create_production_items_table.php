<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `production_items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('production_items')) {
            Schema::create('production_items', function (Blueprint $table) {
                $table->increments('id');
                $table->decimal('damage_qty', 14, 2)->default(0);
                $table->integer('production_id')->nullable();
                $table->integer('item_id')->nullable();
                $table->string('item_name', 255)->nullable();
                $table->decimal('qty', 14, 2)->nullable();
                $table->string('unit', 255)->nullable();
                $table->string('rate', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->decimal('damage_amount', 14, 2)->nullable();
                $table->decimal('discount', 14, 2)->default(0);
                $table->string('tax_rate', 50)->default('None');
                $table->decimal('tax_amount', 14, 2)->default(0);

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('production_items', function (Blueprint $table) {
            if (!Schema::hasColumn('production_items', 'damage_qty')) { $table->decimal('damage_qty', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_items', 'production_id')) { $table->integer('production_id')->nullable(); }
            if (!Schema::hasColumn('production_items', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('production_items', 'item_name')) { $table->string('item_name', 255)->nullable(); }
            if (!Schema::hasColumn('production_items', 'qty')) { $table->decimal('qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_items', 'unit')) { $table->string('unit', 255)->nullable(); }
            if (!Schema::hasColumn('production_items', 'rate')) { $table->string('rate', 255)->nullable(); }
            if (!Schema::hasColumn('production_items', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_items', 'damage_amount')) { $table->decimal('damage_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_items', 'discount')) { $table->decimal('discount', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_items', 'tax_rate')) { $table->string('tax_rate', 50)->default('None'); }
            if (!Schema::hasColumn('production_items', 'tax_amount')) { $table->decimal('tax_amount', 14, 2)->default(0); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
