<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `recurring_schedules` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('recurring_schedules')) {
            Schema::create('recurring_schedules', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('party_name', 150)->nullable();
                $table->string('billing_cycle', 50)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->date('next_invoice_date')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('recurring_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('recurring_schedules', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('recurring_schedules', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('recurring_schedules', 'party_name')) { $table->string('party_name', 150)->nullable(); }
            if (!Schema::hasColumn('recurring_schedules', 'billing_cycle')) { $table->string('billing_cycle', 50)->nullable(); }
            if (!Schema::hasColumn('recurring_schedules', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('recurring_schedules', 'next_invoice_date')) { $table->date('next_invoice_date')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
