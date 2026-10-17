<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `auto_backup_settings` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('auto_backup_settings')) {
            Schema::create('auto_backup_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('enabled', 255)->nullable();
                $table->string('frequency', 255)->nullable();
                $table->timestamp('last_run_at')->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('auto_backup_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('auto_backup_settings', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('auto_backup_settings', 'enabled')) { $table->string('enabled', 255)->nullable(); }
            if (!Schema::hasColumn('auto_backup_settings', 'frequency')) { $table->string('frequency', 255)->nullable(); }
            if (!Schema::hasColumn('auto_backup_settings', 'last_run_at')) { $table->timestamp('last_run_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
