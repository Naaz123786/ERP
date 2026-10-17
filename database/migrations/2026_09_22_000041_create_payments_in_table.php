<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `payments_in` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payments_in')) {
            Schema::create('payments_in', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('receipt_no', 255)->nullable();
                $table->date('payment_date')->nullable();
                $table->decimal('total_received', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('payments_in', function (Blueprint $table) {
            if (!Schema::hasColumn('payments_in', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('payments_in', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('payments_in', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('payments_in', 'receipt_no')) { $table->string('receipt_no', 255)->nullable(); }
            if (!Schema::hasColumn('payments_in', 'payment_date')) { $table->date('payment_date')->nullable(); }
            if (!Schema::hasColumn('payments_in', 'total_received')) { $table->decimal('total_received', 14, 2)->nullable(); }
            if (!Schema::hasColumn('payments_in', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('payments_in', 'image_path')) { $table->string('image_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
