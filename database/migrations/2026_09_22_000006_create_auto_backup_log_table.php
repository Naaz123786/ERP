<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `auto_backup_log` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('auto_backup_log')) {
            Schema::create('auto_backup_log', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_size', 255)->nullable();
                $table->string('status', 30)->nullable();
                $table->string('error_message', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('auto_backup_log', function (Blueprint $table) {
            if (!Schema::hasColumn('auto_backup_log', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('auto_backup_log', 'file_path')) { $table->string('file_path', 255)->nullable(); }
            if (!Schema::hasColumn('auto_backup_log', 'file_size')) { $table->string('file_size', 255)->nullable(); }
            if (!Schema::hasColumn('auto_backup_log', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('auto_backup_log', 'error_message')) { $table->string('error_message', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
