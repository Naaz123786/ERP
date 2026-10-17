<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `php_sessions` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('php_sessions')) {
            Schema::create('php_sessions', function (Blueprint $table) {
                $table->increments('id');
                $table->string('session_id', 128)->nullable();
                $table->longText('session_data')->default('');
                $table->integer('last_activity')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('php_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('php_sessions', 'session_id')) { $table->string('session_id', 128)->nullable(); }
            if (!Schema::hasColumn('php_sessions', 'session_data')) { $table->longText('session_data')->default(''); }
            if (!Schema::hasColumn('php_sessions', 'last_activity')) { $table->integer('last_activity')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
