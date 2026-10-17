<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `auto_pay_mandates` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('auto_pay_mandates')) {
            Schema::create('auto_pay_mandates', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->string('portal_type', 255)->nullable();
                $table->string('billing_period', 255)->nullable();
                $table->integer('razorpay_subscription_id')->nullable();
                $table->integer('razorpay_plan_id')->nullable();
                $table->string('status', 30)->nullable();
                $table->timestamp('last_charged_at')->nullable();
                $table->timestamp('updated_at')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('auto_pay_mandates', function (Blueprint $table) {
            if (!Schema::hasColumn('auto_pay_mandates', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'portal_type')) { $table->string('portal_type', 255)->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'billing_period')) { $table->string('billing_period', 255)->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'razorpay_subscription_id')) { $table->integer('razorpay_subscription_id')->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'razorpay_plan_id')) { $table->integer('razorpay_plan_id')->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'status')) { $table->string('status', 30)->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'last_charged_at')) { $table->timestamp('last_charged_at')->nullable(); }
            if (!Schema::hasColumn('auto_pay_mandates', 'updated_at')) { $table->timestamp('updated_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
