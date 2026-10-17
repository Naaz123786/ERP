<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `estimates` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('estimates')) {
            Schema::create('estimates', function (Blueprint $table) {
                $table->increments('id');
                $table->timestamp('deleted_at')->nullable();
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('ref_no', 255)->nullable();
                $table->date('estimate_date')->nullable();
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
                $table->string('status', 30)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('estimates', function (Blueprint $table) {
            if (!Schema::hasColumn('estimates', 'deleted_at')) { $table->timestamp('deleted_at')->nullable(); }
            if (!Schema::hasColumn('estimates', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('estimates', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('estimates', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('estimates', 'ref_no')) { $table->string('ref_no', 255)->nullable(); }
            if (!Schema::hasColumn('estimates', 'estimate_date')) { $table->date('estimate_date')->nullable(); }
            if (!Schema::hasColumn('estimates', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('estimates', 'subtotal')) { $table->decimal('subtotal', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimates', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimates', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimates', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimates', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('estimates', 'terms_conditions')) { $table->text('terms_conditions')->nullable(); }
            if (!Schema::hasColumn('estimates', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('estimates', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('estimates', 'document_path')) { $table->string('document_path', 255)->nullable(); }
            if (!Schema::hasColumn('estimates', 'status')) { $table->string('status', 30)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
