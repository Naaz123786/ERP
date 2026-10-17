<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `users` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->timestamp('trial_activated_at')->nullable();
                $table->integer('trial_razorpay_payment_id')->nullable();
                $table->string('password', 255)->nullable();
                $table->integer('trial_razorpay_order_id')->nullable();
                $table->integer('pending_business_razorpay_order_id')->nullable();
                $table->string('theme_preference', 10)->default('system');
                $table->string('acquisition_source', 100)->nullable();
                $table->string('referral_upi_id', 100)->nullable();
                $table->string('referral_code', 150)->nullable();
                $table->integer('telecaller_id')->nullable();
                $table->integer('referred_by_user_id')->nullable();
                $table->string('username', 255)->nullable();
                $table->string('email', 255)->nullable();
                $table->string('mobile_number', 255)->nullable();
                $table->string('security_question', 255)->nullable();
                $table->string('security_answer', 255)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->string('pincode', 20)->nullable();
                $table->string('country', 100)->nullable();
                $table->boolean('is_premium')->default(0);

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'trial_activated_at')) { $table->timestamp('trial_activated_at')->nullable(); }
            if (!Schema::hasColumn('users', 'trial_razorpay_payment_id')) { $table->integer('trial_razorpay_payment_id')->nullable(); }
            if (!Schema::hasColumn('users', 'password')) { $table->string('password', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'trial_razorpay_order_id')) { $table->integer('trial_razorpay_order_id')->nullable(); }
            if (!Schema::hasColumn('users', 'pending_business_razorpay_order_id')) { $table->integer('pending_business_razorpay_order_id')->nullable(); }
            if (!Schema::hasColumn('users', 'theme_preference')) { $table->string('theme_preference', 10)->default('system'); }
            if (!Schema::hasColumn('users', 'acquisition_source')) { $table->string('acquisition_source', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'referral_upi_id')) { $table->string('referral_upi_id', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'referral_code')) { $table->string('referral_code', 150)->nullable(); }
            if (!Schema::hasColumn('users', 'telecaller_id')) { $table->integer('telecaller_id')->nullable(); }
            if (!Schema::hasColumn('users', 'referred_by_user_id')) { $table->integer('referred_by_user_id')->nullable(); }
            if (!Schema::hasColumn('users', 'username')) { $table->string('username', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'email')) { $table->string('email', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'mobile_number')) { $table->string('mobile_number', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'security_question')) { $table->string('security_question', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'security_answer')) { $table->string('security_answer', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'address')) { $table->string('address', 255)->nullable(); }
            if (!Schema::hasColumn('users', 'city')) { $table->string('city', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'state')) { $table->string('state', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'pincode')) { $table->string('pincode', 20)->nullable(); }
            if (!Schema::hasColumn('users', 'country')) { $table->string('country', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'is_premium')) { $table->boolean('is_premium')->default(0); }
            if (!Schema::hasColumn('users', 'created_at')) { $table->timestamp('created_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
