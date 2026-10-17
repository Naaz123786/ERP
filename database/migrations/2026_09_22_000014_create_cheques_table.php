<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `cheques` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('cheques')) {
            Schema::create('cheques', function (Blueprint $table) {
                $table->increments('id');
                $table->string('status', 30)->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('cheque_type', 255)->nullable();
                $table->string('cheque_number', 255)->nullable();
                $table->string('bank_name', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->date('cheque_date')->nullable();
                $table->text('description')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('cheques', function (Blueprint $table) {
            if (!Schema::hasColumn('cheques', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('cheques', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('cheques', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('cheques', 'cheque_type')) { $table->string('cheque_type', 255)->nullable(); }
            if (!Schema::hasColumn('cheques', 'cheque_number')) { $table->string('cheque_number', 255)->nullable(); }
            if (!Schema::hasColumn('cheques', 'bank_name')) { $table->string('bank_name', 255)->nullable(); }
            if (!Schema::hasColumn('cheques', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('cheques', 'cheque_date')) { $table->date('cheque_date')->nullable(); }
            if (!Schema::hasColumn('cheques', 'description')) { $table->text('description')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
