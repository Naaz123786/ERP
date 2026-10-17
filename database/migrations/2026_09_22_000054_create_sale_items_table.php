<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `sale_items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('sale_items')) {
            Schema::create('sale_items', function (Blueprint $table) {
                $table->increments('id');
                $table->string('tax_rate', 50)->default('NONE');
                $table->string('hsn_code', 20)->nullable();
                $table->decimal('discount_percent', 10, 2)->default(0);
                $table->string('price_tax_type', 50)->default('Without Tax');
                $table->integer('sale_id')->nullable();
                $table->integer('item_id')->nullable();
                $table->string('item_name', 255)->nullable();
                $table->decimal('qty', 14, 2)->nullable();
                $table->string('unit', 255)->nullable();
                $table->string('price_per_unit', 255)->nullable();
                $table->decimal('discount_amount', 14, 2)->nullable();
                $table->decimal('tax_amount', 14, 2)->nullable();
                $table->decimal('row_amount', 14, 2)->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('sale_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_items', 'tax_rate')) { $table->string('tax_rate', 50)->default('NONE'); }
            if (!Schema::hasColumn('sale_items', 'hsn_code')) { $table->string('hsn_code', 20)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'discount_percent')) { $table->decimal('discount_percent', 10, 2)->default(0); }
            if (!Schema::hasColumn('sale_items', 'price_tax_type')) { $table->string('price_tax_type', 50)->default('Without Tax'); }
            if (!Schema::hasColumn('sale_items', 'sale_id')) { $table->integer('sale_id')->nullable(); }
            if (!Schema::hasColumn('sale_items', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('sale_items', 'item_name')) { $table->string('item_name', 255)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'qty')) { $table->decimal('qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'unit')) { $table->string('unit', 255)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'price_per_unit')) { $table->string('price_per_unit', 255)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'discount_amount')) { $table->decimal('discount_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'tax_amount')) { $table->decimal('tax_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sale_items', 'row_amount')) { $table->decimal('row_amount', 14, 2)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
