<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `kb_items` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('kb_items')) {
            Schema::create('kb_items', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('item_id')->nullable();
                $table->integer('name_id')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('kb_items', function (Blueprint $table) {
            if (!Schema::hasColumn('kb_items', 'item_id')) { $table->integer('item_id')->nullable(); }
            if (!Schema::hasColumn('kb_items', 'name_id')) { $table->integer('name_id')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
