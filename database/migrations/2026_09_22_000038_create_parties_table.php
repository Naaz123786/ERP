<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `parties` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('parties')) {
            Schema::create('parties', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->string('party_name', 255)->nullable();
                $table->string('phone_number', 255)->nullable();
                $table->string('gstin', 255)->nullable();
                $table->string('gst_type', 255)->nullable();
                $table->string('state', 255)->nullable();
                $table->string('email', 255)->nullable();
                $table->text('billing_address')->nullable();
                $table->text('shipping_address')->nullable();
                $table->string('billing_pincode', 255)->nullable();
                $table->string('billing_city', 255)->nullable();
                $table->decimal('opening_balance', 14, 2)->nullable();
                $table->date('opening_balance_date')->nullable();
                $table->string('credit_limit_type', 255)->nullable();
                $table->decimal('credit_limit', 14, 2)->nullable();
                $table->string('additional_field_1', 255)->nullable();
                $table->string('additional_field_2', 255)->nullable();
                $table->string('additional_field_3', 255)->nullable();
                $table->string('additional_field_4', 255)->nullable();
                $table->string('additional_field_4_format', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('parties', function (Blueprint $table) {
            if (!Schema::hasColumn('parties', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('parties', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('parties', 'party_name')) { $table->string('party_name', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'phone_number')) { $table->string('phone_number', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'gstin')) { $table->string('gstin', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'gst_type')) { $table->string('gst_type', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'state')) { $table->string('state', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'email')) { $table->string('email', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'billing_address')) { $table->text('billing_address')->nullable(); }
            if (!Schema::hasColumn('parties', 'shipping_address')) { $table->text('shipping_address')->nullable(); }
            if (!Schema::hasColumn('parties', 'billing_pincode')) { $table->string('billing_pincode', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'billing_city')) { $table->string('billing_city', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'opening_balance')) { $table->decimal('opening_balance', 14, 2)->nullable(); }
            if (!Schema::hasColumn('parties', 'opening_balance_date')) { $table->date('opening_balance_date')->nullable(); }
            if (!Schema::hasColumn('parties', 'credit_limit_type')) { $table->string('credit_limit_type', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'credit_limit')) { $table->decimal('credit_limit', 14, 2)->nullable(); }
            if (!Schema::hasColumn('parties', 'additional_field_1')) { $table->string('additional_field_1', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'additional_field_2')) { $table->string('additional_field_2', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'additional_field_3')) { $table->string('additional_field_3', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'additional_field_4')) { $table->string('additional_field_4', 255)->nullable(); }
            if (!Schema::hasColumn('parties', 'additional_field_4_format')) { $table->string('additional_field_4_format', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
