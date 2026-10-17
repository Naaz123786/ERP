<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('items')) {
            Schema::create('items', function (Blueprint $table) {
                $table->increments('id');
                $table->decimal('costing_discount', 14, 2)->default(0);
                $table->decimal('costing_amount', 14, 2)->default(0);
                $table->integer('company_id')->nullable();
                $table->string('item_name', 255)->nullable();
                $table->string('item_code', 50)->nullable();
                $table->string('item_type', 255)->nullable();
                $table->string('unit', 255)->nullable();
                $table->decimal('sale_price', 14, 2)->nullable();
                $table->string('tax_rate', 255)->nullable();
                $table->text('description')->nullable();
                $table->string('hsn_code', 50)->nullable();
                $table->string('category', 100)->nullable();
                $table->string('sale_price_tax_type', 50)->default('Without Tax');
                $table->string('purchase_price_tax_type', 50)->default('Without Tax');
                $table->string('discount_type', 50)->default('Percentage');
                $table->decimal('wholesale_price', 14, 2)->nullable();
                $table->decimal('at_price', 14, 2)->default(0);
                $table->date('as_of_date')->nullable();
                $table->decimal('min_stock', 14, 2)->default(0);
                $table->string('location', 100)->nullable();
                $table->string('discount_on_sale', 255)->nullable();
                $table->decimal('purchase_price', 14, 2)->nullable();
                $table->decimal('opening_qty', 14, 2)->nullable();
                $table->integer('department_id')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'costing_discount')) { $table->decimal('costing_discount', 14, 2)->default(0); }
            if (!Schema::hasColumn('items', 'costing_amount')) { $table->decimal('costing_amount', 14, 2)->default(0); }
            if (!Schema::hasColumn('items', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('items', 'item_name')) { $table->string('item_name', 255)->nullable(); }
            if (!Schema::hasColumn('items', 'item_code')) { $table->string('item_code', 50)->nullable(); }
            if (!Schema::hasColumn('items', 'item_type')) { $table->string('item_type', 255)->nullable(); }
            if (!Schema::hasColumn('items', 'unit')) { $table->string('unit', 255)->nullable(); }
            if (!Schema::hasColumn('items', 'sale_price')) { $table->decimal('sale_price', 14, 2)->nullable(); }
            if (!Schema::hasColumn('items', 'tax_rate')) { $table->string('tax_rate', 255)->nullable(); }
            if (!Schema::hasColumn('items', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('items', 'hsn_code')) { $table->string('hsn_code', 50)->nullable(); }
            if (!Schema::hasColumn('items', 'category')) { $table->string('category', 100)->nullable(); }
            if (!Schema::hasColumn('items', 'sale_price_tax_type')) { $table->string('sale_price_tax_type', 50)->default('Without Tax'); }
            if (!Schema::hasColumn('items', 'purchase_price_tax_type')) { $table->string('purchase_price_tax_type', 50)->default('Without Tax'); }
            if (!Schema::hasColumn('items', 'discount_type')) { $table->string('discount_type', 50)->default('Percentage'); }
            if (!Schema::hasColumn('items', 'wholesale_price')) { $table->decimal('wholesale_price', 14, 2)->nullable(); }
            if (!Schema::hasColumn('items', 'at_price')) { $table->decimal('at_price', 14, 2)->default(0); }
            if (!Schema::hasColumn('items', 'as_of_date')) { $table->date('as_of_date')->nullable(); }
            if (!Schema::hasColumn('items', 'min_stock')) { $table->decimal('min_stock', 14, 2)->default(0); }
            if (!Schema::hasColumn('items', 'location')) { $table->string('location', 100)->nullable(); }
            if (!Schema::hasColumn('items', 'discount_on_sale')) { $table->string('discount_on_sale', 255)->nullable(); }
            if (!Schema::hasColumn('items', 'purchase_price')) { $table->decimal('purchase_price', 14, 2)->nullable(); }
            if (!Schema::hasColumn('items', 'opening_qty')) { $table->decimal('opening_qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('items', 'department_id')) { $table->integer('department_id')->nullable(); }
            if (!Schema::hasColumn('items', 'image_path')) { $table->string('image_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
