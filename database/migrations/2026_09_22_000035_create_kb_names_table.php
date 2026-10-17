<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `kb_names` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('kb_names')) {
            Schema::create('kb_names', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('name', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('kb_names', function (Blueprint $table) {
            if (!Schema::hasColumn('kb_names', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('kb_names', 'name')) { $table->string('name', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
