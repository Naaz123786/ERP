<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `credit_notes` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('return_no', 50)->nullable();
                $table->string('invoice_number', 255)->nullable();
                $table->date('invoice_date')->nullable();
                $table->date('return_date')->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->string('phone_no', 255)->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('credit_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_notes', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'return_no')) { $table->string('return_no', 50)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'invoice_number')) { $table->string('invoice_number', 255)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'invoice_date')) { $table->date('invoice_date')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'return_date')) { $table->date('return_date')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'phone_no')) { $table->string('phone_no', 255)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('credit_notes', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
