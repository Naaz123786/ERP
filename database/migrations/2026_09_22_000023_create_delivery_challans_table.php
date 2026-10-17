<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `delivery_challans` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('delivery_challans')) {
            Schema::create('delivery_challans', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('challan_no', 50)->nullable();
                $table->date('invoice_date')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 14, 2)->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->string('phone_no', 255)->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->text('terms_conditions')->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('delivery_challans', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_challans', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'challan_no')) { $table->string('challan_no', 50)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'invoice_date')) { $table->date('invoice_date')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'due_date')) { $table->date('due_date')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'subtotal')) { $table->decimal('subtotal', 14, 2)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'phone_no')) { $table->string('phone_no', 255)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'terms_conditions')) { $table->text('terms_conditions')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('delivery_challans', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
