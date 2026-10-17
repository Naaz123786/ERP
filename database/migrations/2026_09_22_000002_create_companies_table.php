<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `companies` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->increments('id');
                $table->string('company_name', 255)->nullable();
                $table->string('business_type', 255)->nullable();
                $table->string('phone_number', 255)->nullable();
                $table->string('email', 255)->nullable();
                $table->string('gstin', 255)->nullable();
                $table->string('state', 255)->nullable();
                $table->text('address')->nullable();
                $table->string('signatory_name', 255)->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->string('bank_name', 255)->nullable();
                $table->string('bank_account_no', 255)->nullable();
                $table->string('bank_ifsc', 255)->nullable();
                $table->string('bank_branch', 255)->nullable();
                $table->string('upi_id', 255)->nullable();
                $table->string('invoice_prefix', 255)->nullable();
                $table->text('invoice_note')->nullable();
                $table->string('theme', 50)->nullable()->default('light');
                $table->integer('user_id')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'company_name')) { $table->string('company_name', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'business_type')) { $table->string('business_type', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'phone_number')) { $table->string('phone_number', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'email')) { $table->string('email', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'gstin')) { $table->string('gstin', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'state')) { $table->string('state', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'address')) { $table->text('address')->nullable(); }
            if (!Schema::hasColumn('companies', 'signatory_name')) { $table->string('signatory_name', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'logo_path')) { $table->string('logo_path', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'bank_name')) { $table->string('bank_name', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'bank_account_no')) { $table->string('bank_account_no', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'bank_ifsc')) { $table->string('bank_ifsc', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'bank_branch')) { $table->string('bank_branch', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'upi_id')) { $table->string('upi_id', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'invoice_prefix')) { $table->string('invoice_prefix', 255)->nullable(); }
            if (!Schema::hasColumn('companies', 'invoice_note')) { $table->text('invoice_note')->nullable(); }
            if (!Schema::hasColumn('companies', 'theme')) { $table->string('theme', 50)->nullable()->default('light'); }
            if (!Schema::hasColumn('companies', 'user_id')) { $table->integer('user_id')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
