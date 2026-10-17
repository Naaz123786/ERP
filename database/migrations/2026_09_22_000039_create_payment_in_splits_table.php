<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `payment_in_splits` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payment_in_splits')) {
            Schema::create('payment_in_splits', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('payment_in_id')->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->string('reference_no', 255)->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('payment_in_splits', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_in_splits', 'payment_in_id')) { $table->integer('payment_in_id')->nullable(); }
            if (!Schema::hasColumn('payment_in_splits', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('payment_in_splits', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('payment_in_splits', 'reference_no')) { $table->string('reference_no', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
