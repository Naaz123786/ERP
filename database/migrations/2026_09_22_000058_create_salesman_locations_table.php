<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `salesman_locations` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('salesman_locations')) {
            Schema::create('salesman_locations', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('salesman_id')->nullable();
                $table->string('salesman_name', 100)->nullable();
                $table->decimal('lat', 10, 8)->nullable();
                $table->decimal('lng', 11, 8)->nullable();
                $table->string('status', 30)->nullable();
                $table->timestamp('tracked_at')->nullable();
                $table->string('date_only', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('salesman_locations', function (Blueprint $table) {
            if (!Schema::hasColumn('salesman_locations', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'salesman_id')) { $table->integer('salesman_id')->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'salesman_name')) { $table->string('salesman_name', 100)->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'lat')) { $table->decimal('lat', 10, 8)->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'lng')) { $table->decimal('lng', 11, 8)->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'tracked_at')) { $table->timestamp('tracked_at')->nullable(); }
            if (!Schema::hasColumn('salesman_locations', 'date_only')) { $table->string('date_only', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
