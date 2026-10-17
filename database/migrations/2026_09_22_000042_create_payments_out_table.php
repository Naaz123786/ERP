<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `payments_out` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payments_out')) {
            Schema::create('payments_out', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('receipt_no', 255)->nullable();
                $table->date('payment_date')->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->text('description')->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('payments_out', function (Blueprint $table) {
            if (!Schema::hasColumn('payments_out', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('payments_out', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('payments_out', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('payments_out', 'receipt_no')) { $table->string('receipt_no', 255)->nullable(); }
            if (!Schema::hasColumn('payments_out', 'payment_date')) { $table->date('payment_date')->nullable(); }
            if (!Schema::hasColumn('payments_out', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('payments_out', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('payments_out', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('payments_out', 'image_path')) { $table->string('image_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
