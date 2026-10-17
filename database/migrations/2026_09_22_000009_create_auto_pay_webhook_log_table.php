<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `auto_pay_webhook_log` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('auto_pay_webhook_log')) {
            Schema::create('auto_pay_webhook_log', function (Blueprint $table) {
                $table->increments('id');
                $table->string('event_type', 255)->nullable();
                $table->text('payload')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('auto_pay_webhook_log', function (Blueprint $table) {
            if (!Schema::hasColumn('auto_pay_webhook_log', 'event_type')) { $table->string('event_type', 255)->nullable(); }
            if (!Schema::hasColumn('auto_pay_webhook_log', 'payload')) { $table->text('payload')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
