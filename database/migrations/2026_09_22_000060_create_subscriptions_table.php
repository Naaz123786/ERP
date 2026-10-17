<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `subscriptions` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->string('portal_type', 255)->nullable();
                $table->string('device_type', 255)->nullable();
                $table->string('billing_period', 255)->nullable();
                $table->decimal('amount_paid', 14, 2)->nullable();
                $table->integer('razorpay_order_id')->nullable();
                $table->integer('razorpay_payment_id')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->integer('upgrade_razorpay_payment_id')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('subscriptions', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'portal_type')) { $table->string('portal_type', 255)->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'device_type')) { $table->string('device_type', 255)->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'billing_period')) { $table->string('billing_period', 255)->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'amount_paid')) { $table->decimal('amount_paid', 14, 2)->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'razorpay_order_id')) { $table->integer('razorpay_order_id')->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'razorpay_payment_id')) { $table->integer('razorpay_payment_id')->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'starts_at')) { $table->timestamp('starts_at')->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'expires_at')) { $table->timestamp('expires_at')->nullable(); }
            if (!Schema::hasColumn('subscriptions', 'upgrade_razorpay_payment_id')) { $table->integer('upgrade_razorpay_payment_id')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
