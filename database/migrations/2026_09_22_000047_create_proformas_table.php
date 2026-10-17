<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `proformas` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('proformas')) {
            Schema::create('proformas', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('ref_no', 255)->nullable();
                $table->date('invoice_date')->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->decimal('subtotal', 14, 2)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->text('terms_conditions')->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->string('status', 20)->default('open');
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('proformas', function (Blueprint $table) {
            if (!Schema::hasColumn('proformas', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('proformas', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('proformas', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('proformas', 'ref_no')) { $table->string('ref_no', 255)->nullable(); }
            if (!Schema::hasColumn('proformas', 'invoice_date')) { $table->date('invoice_date')->nullable(); }
            if (!Schema::hasColumn('proformas', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('proformas', 'subtotal')) { $table->decimal('subtotal', 14, 2)->nullable(); }
            if (!Schema::hasColumn('proformas', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('proformas', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('proformas', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('proformas', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('proformas', 'terms_conditions')) { $table->text('terms_conditions')->nullable(); }
            if (!Schema::hasColumn('proformas', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('proformas', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('proformas', 'document_path')) { $table->string('document_path', 255)->nullable(); }
            if (!Schema::hasColumn('proformas', 'status')) { $table->string('status', 20)->default('open'); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
