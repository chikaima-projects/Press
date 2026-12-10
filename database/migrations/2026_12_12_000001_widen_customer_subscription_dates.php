<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL's TIMESTAMP stops in January 2038, but a free plan's period is set
 * to end a century from now, so subscribing to one failed on MySQL. DATETIME
 * has room for it; existing values are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_subscriptions', function (Blueprint $table) {
            $table->dateTime('current_period_start')->change();
            $table->dateTime('current_period_end')->change();
            $table->dateTime('trial_ends_at')->nullable()->change();
            $table->dateTime('canceled_at')->nullable()->change();
            $table->dateTime('ended_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_subscriptions', function (Blueprint $table) {
            $table->timestamp('current_period_start')->change();
            $table->timestamp('current_period_end')->change();
            $table->timestamp('trial_ends_at')->nullable()->change();
            $table->timestamp('canceled_at')->nullable()->change();
            $table->timestamp('ended_at')->nullable()->change();
        });
    }
};
