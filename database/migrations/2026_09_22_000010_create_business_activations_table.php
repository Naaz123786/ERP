<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `business_activations` — reconstructed from the legacy PHP code.
 * Guarded: safe to run against the EXISTING production database
 * (creates the table only if missing, and only adds columns that are missing).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('business_activations')) {
            Schema::create('business_activations', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->string('business_type', 255)->nullable();
                $table->integer('razorpay_order_id')->nullable();
                $table->integer('razorpay_payment_id')->nullable();
                $table->timestamp('activated_at')->nullable();

                $table->timestamp('created_at')->nullable()->useCurrent();
            });
            return;
        }

        Schema::table('business_activations', function (Blueprint $table) {
            if (!Schema::hasColumn('business_activations', 'user_id')) { $table->integer('user_id')->nullable(); }
            if (!Schema::hasColumn('business_activations', 'business_type')) { $table->string('business_type', 255)->nullable(); }
            if (!Schema::hasColumn('business_activations', 'razorpay_order_id')) { $table->integer('razorpay_order_id')->nullable(); }
            if (!Schema::hasColumn('business_activations', 'razorpay_payment_id')) { $table->integer('razorpay_payment_id')->nullable(); }
            if (!Schema::hasColumn('business_activations', 'activated_at')) { $table->timestamp('activated_at')->nullable(); }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: this app adopts an existing database.
    }
};
