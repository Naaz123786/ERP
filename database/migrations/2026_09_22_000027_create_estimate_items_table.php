<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `estimate_items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('estimate_items')) {
            Schema::create('estimate_items', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('estimate_id')->nullable();
                $table->integer('item_id')->nullable();
                $table->string('item_name', 255)->nullable();
                $table->decimal('qty', 14, 2)->nullable();
                $table->string('unit', 255)->nullable();
                $table->string('price_per_unit', 255)->nullable();
                $table->string('price_tax_type', 255)->nullable();
                $table->string('discount_percent', 255)->nullable();
                $table->decimal('discount_amount', 14, 2)->nullable();
                $table->string('tax_rate', 255)->nullable();
                $table->decimal('tax_amount', 14, 2)->nullable();
                $table->decimal('row_amount', 14, 2)->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('estimate_items', function (Blueprint $table) {
            if (!Schema::hasColumn('estimate_items', 'estimate_id')) { $table->integer('estimate_id')->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'item_name')) { $table->string('item_name', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'qty')) { $table->decimal('qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'unit')) { $table->string('unit', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'price_per_unit')) { $table->string('price_per_unit', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'price_tax_type')) { $table->string('price_tax_type', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'discount_percent')) { $table->string('discount_percent', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'discount_amount')) { $table->decimal('discount_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'tax_rate')) { $table->string('tax_rate', 255)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'tax_amount')) { $table->decimal('tax_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimate_items', 'row_amount')) { $table->decimal('row_amount', 14, 2)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
