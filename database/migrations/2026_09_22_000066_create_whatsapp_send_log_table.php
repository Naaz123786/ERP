<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `whatsapp_send_log` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_send_log')) {
            Schema::create('whatsapp_send_log', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('party_name', 255)->nullable();
                $table->string('phone_number', 255)->nullable();
                $table->string('message_type', 255)->nullable();
                $table->integer('sale_id')->nullable();
                $table->string('invoice_number', 255)->nullable();
                $table->decimal('amount', 14, 2)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('whatsapp_send_log', function (Blueprint $table) {
            if (!Schema::hasColumn('whatsapp_send_log', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'party_name')) { $table->string('party_name', 255)->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'phone_number')) { $table->string('phone_number', 255)->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'message_type')) { $table->string('message_type', 255)->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'sale_id')) { $table->integer('sale_id')->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'invoice_number')) { $table->string('invoice_number', 255)->nullable(); }
            if (!Schema::hasColumn('whatsapp_send_log', 'amount')) { $table->decimal('amount', 14, 2)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
