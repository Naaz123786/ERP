<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `wa_outbox` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('wa_outbox')) {
            Schema::create('wa_outbox', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('phone', 255)->nullable();
                $table->text('message')->nullable();
                $table->string('status', 30)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('wa_outbox', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_outbox', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('wa_outbox', 'phone')) { $table->string('phone', 255)->nullable(); }
            if (!Schema::hasColumn('wa_outbox', 'message')) { $table->text('message')->nullable(); }
            if (!Schema::hasColumn('wa_outbox', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('wa_outbox', 'sent_at')) { $table->timestamp('sent_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
