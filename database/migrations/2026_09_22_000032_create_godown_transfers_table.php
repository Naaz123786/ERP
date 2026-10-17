<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `godown_transfers` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('godown_transfers')) {
            Schema::create('godown_transfers', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('transfer_no', 50)->nullable();
                $table->date('transfer_date')->nullable();
                $table->string('from_godown', 100)->nullable();
                $table->string('to_godown', 100)->nullable();
                $table->integer('item_id')->nullable();
                $table->string('item_name', 150)->nullable();
                $table->decimal('qty', 10, 2)->nullable();
                $table->string('unit', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('godown_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('godown_transfers', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'transfer_no')) { $table->string('transfer_no', 50)->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'transfer_date')) { $table->date('transfer_date')->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'from_godown')) { $table->string('from_godown', 100)->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'to_godown')) { $table->string('to_godown', 100)->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'item_name')) { $table->string('item_name', 150)->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'qty')) { $table->decimal('qty', 10, 2)->nullable(); }
            if (!Schema::hasColumn('godown_transfers', 'unit')) { $table->string('unit', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
