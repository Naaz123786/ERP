<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `production_entries` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('production_entries')) {
            Schema::create('production_entries', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('party_id')->nullable();
                $table->string('status', 50)->default('open');
                $table->integer('company_id')->nullable();
                $table->integer('department_id')->nullable();
                $table->string('production_no', 255)->nullable();
                $table->date('production_date')->nullable();
                $table->decimal('total_qty', 14, 2)->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->decimal('total_damage_qty', 14, 2)->nullable();
                $table->decimal('total_damage_amount', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->decimal('discount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('round_off', 14, 2)->default(0);
                $table->decimal('received', 14, 2)->default(0);
                $table->decimal('balance', 14, 2)->default(0);
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('production_entries', function (Blueprint $table) {
            if (!Schema::hasColumn('production_entries', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('production_entries', 'status')) { $table->string('status', 50)->default('open'); }
            if (!Schema::hasColumn('production_entries', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('production_entries', 'department_id')) { $table->integer('department_id')->nullable(); }
            if (!Schema::hasColumn('production_entries', 'production_no')) { $table->string('production_no', 255)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'production_date')) { $table->date('production_date')->nullable(); }
            if (!Schema::hasColumn('production_entries', 'total_qty')) { $table->decimal('total_qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'total_damage_qty')) { $table->decimal('total_damage_qty', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'total_damage_amount')) { $table->decimal('total_damage_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('production_entries', 'discount')) { $table->decimal('discount', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_entries', 'tax_amount')) { $table->decimal('tax_amount', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_entries', 'round_off')) { $table->decimal('round_off', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_entries', 'received')) { $table->decimal('received', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_entries', 'balance')) { $table->decimal('balance', 14, 2)->default(0); }
            if (!Schema::hasColumn('production_entries', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('production_entries', 'document_path')) { $table->string('document_path', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
