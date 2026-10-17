<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `page_locks` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('page_locks')) {
            Schema::create('page_locks', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('page_key', 60)->nullable();
                $table->string('password_hash', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('page_locks', function (Blueprint $table) {
            if (!Schema::hasColumn('page_locks', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('page_locks', 'page_key')) { $table->string('page_key', 60)->nullable(); }
            if (!Schema::hasColumn('page_locks', 'password_hash')) { $table->string('password_hash', 255)->nullable(); }
            if (!Schema::hasColumn('page_locks', 'created_at')) { $table->timestamp('created_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
