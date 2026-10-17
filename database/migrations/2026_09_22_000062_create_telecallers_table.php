<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `telecallers` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('telecallers')) {
            Schema::create('telecallers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('username', 100)->nullable();
                $table->string('name', 150)->nullable();
                $table->string('mobile_number', 20)->nullable();
                $table->string('password', 255)->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('telecallers', function (Blueprint $table) {
            if (!Schema::hasColumn('telecallers', 'username')) { $table->string('username', 100)->nullable(); }
            if (!Schema::hasColumn('telecallers', 'name')) { $table->string('name', 150)->nullable(); }
            if (!Schema::hasColumn('telecallers', 'mobile_number')) { $table->string('mobile_number', 20)->nullable(); }
            if (!Schema::hasColumn('telecallers', 'password')) { $table->string('password', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
