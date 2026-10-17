<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `expenses` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('category_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('expense_no', 255)->nullable();
                $table->date('expense_date')->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->boolean('is_gst')->nullable();
                $table->decimal('subtotal', 14, 2)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('expenses', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('expenses', 'category_id')) { $table->integer('category_id')->nullable(); }
            if (!Schema::hasColumn('expenses', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('expenses', 'expense_no')) { $table->string('expense_no', 255)->nullable(); }
            if (!Schema::hasColumn('expenses', 'expense_date')) { $table->date('expense_date')->nullable(); }
            if (!Schema::hasColumn('expenses', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('expenses', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('expenses', 'is_gst')) { $table->boolean('is_gst')->nullable(); }
            if (!Schema::hasColumn('expenses', 'subtotal')) { $table->decimal('subtotal', 14, 2)->nullable(); }
            if (!Schema::hasColumn('expenses', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('expenses', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('expenses', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('expenses', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('expenses', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('expenses', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('expenses', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
