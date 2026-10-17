<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `trial_reminder_logs` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('trial_reminder_logs')) {
            Schema::create('trial_reminder_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->string('reminder_day', 255)->nullable();
                $table->string('phone_number', 255)->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('trial_reminder_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('trial_reminder_logs', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('trial_reminder_logs', 'reminder_day')) { $table->string('reminder_day', 255)->nullable(); }
            if (!Schema::hasColumn('trial_reminder_logs', 'phone_number')) { $table->string('phone_number', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
