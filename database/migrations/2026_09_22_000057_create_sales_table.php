<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `sales` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table) {
                $table->increments('id');
                $table->decimal('warranty_years', 4, 2)->default(0);
                $table->decimal('guarantee_years', 4, 2)->default(0);
                $table->integer('user_id')->nullable();
                $table->integer('company_id')->nullable();
                $table->integer('party_id')->nullable();
                $table->string('invoice_number', 255)->nullable();
                $table->date('invoice_date')->nullable();
                $table->string('payment_type', 255)->nullable();
                $table->decimal('total_amount', 14, 2)->nullable();
                $table->decimal('paid_amount', 14, 2)->nullable();
                $table->decimal('discount_total', 14, 2)->nullable();
                $table->decimal('tax_total', 14, 2)->nullable();
                $table->decimal('round_off', 14, 2)->nullable();
                $table->string('phone_no', 255)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('document_path', 255)->nullable();
                $table->string('billing_name', 255)->nullable();
                $table->text('billing_address')->nullable();
                $table->text('description')->nullable();
                $table->text('terms_conditions')->nullable();
                $table->string('state_of_supply', 255)->nullable();
                $table->string('irn', 255)->nullable();
                $table->string('eway_bill_no', 255)->nullable();
                $table->text('signed_qr_code')->nullable();
                $table->string('ack_no', 255)->nullable();
                $table->string('ack_date', 50)->nullable();
                $table->string('e_invoice_status', 255)->nullable();
                $table->index('company_id');
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'warranty_years')) { $table->decimal('warranty_years', 4, 2)->default(0); }
            if (!Schema::hasColumn('sales', 'guarantee_years')) { $table->decimal('guarantee_years', 4, 2)->default(0); }
            if (!Schema::hasColumn('sales', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('sales', 'company_id')) { $table->integer('company_id')->nullable(); }
            if (!Schema::hasColumn('sales', 'party_id')) { $table->integer('party_id')->nullable(); }
            if (!Schema::hasColumn('sales', 'invoice_number')) { $table->string('invoice_number', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'invoice_date')) { $table->date('invoice_date')->nullable(); }
            if (!Schema::hasColumn('sales', 'payment_type')) { $table->string('payment_type', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'total_amount')) { $table->decimal('total_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sales', 'paid_amount')) { $table->decimal('paid_amount', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sales', 'discount_total')) { $table->decimal('discount_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sales', 'tax_total')) { $table->decimal('tax_total', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sales', 'round_off')) { $table->decimal('round_off', 14, 2)->nullable(); }
            if (!Schema::hasColumn('sales', 'phone_no')) { $table->string('phone_no', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'image_path')) { $table->string('image_path', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'document_path')) { $table->string('document_path', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'billing_name')) { $table->string('billing_name', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'billing_address')) { $table->text('billing_address')->nullable(); }
            if (!Schema::hasColumn('sales', 'description')) { $table->text('description')->nullable(); }
            if (!Schema::hasColumn('sales', 'terms_conditions')) { $table->text('terms_conditions')->nullable(); }
            if (!Schema::hasColumn('sales', 'state_of_supply')) { $table->string('state_of_supply', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'irn')) { $table->string('irn', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'eway_bill_no')) { $table->string('eway_bill_no', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'signed_qr_code')) { $table->text('signed_qr_code')->nullable(); }
            if (!Schema::hasColumn('sales', 'ack_no')) { $table->string('ack_no', 255)->nullable(); }
            if (!Schema::hasColumn('sales', 'ack_date')) { $table->string('ack_date', 50)->nullable(); }
            if (!Schema::hasColumn('sales', 'e_invoice_status')) { $table->string('e_invoice_status', 255)->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
