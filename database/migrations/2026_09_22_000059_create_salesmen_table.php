<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `salesmen` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('salesmen')) {
            Schema::create('salesmen', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->string('name', 100)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('pin_code', 10)->nullable();
                $table->string('status', 50)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('salesmen', function (Blueprint $table) {
            if (!Schema::hasColumn('salesmen', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('salesmen', 'name')) { $table->string('name', 100)->nullable(); }
            if (!Schema::hasColumn('salesmen', 'phone')) { $table->string('phone', 20)->nullable(); }
            if (!Schema::hasColumn('salesmen', 'pin_code')) { $table->string('pin_code', 10)->nullable(); }
            if (!Schema::hasColumn('salesmen', 'status')) { $table->string('status', 50)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
