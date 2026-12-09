<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paystack alongside Stripe.
 *
 * Subscriptions keep their gateway in metadata.provider ('stripe',
 * 'paystack', 'free' or 'local'); stripe_subscription_id and
 * stripe_customer_id hold that gateway's subscription and customer codes,
 * as they already do for free plans.
 *
 * - plan_prices: the Paystack plan each price maps to. The signature
 *   (amount, currency, interval) says when a new Paystack plan is needed.
 * - users: the member's Paystack customer code.
 * - webhook_logs: which gateway sent the event, so retries go to the right
 *   processor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_prices', function (Blueprint $table) {
            $table->string('paystack_plan_code')->nullable()->unique();
            $table->string('paystack_plan_signature')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('paystack_customer_code')->nullable()->index();
        });

        Schema::table('webhook_logs', function (Blueprint $table) {
            $table->string('provider', 20)->default('stripe')->index();
        });
    }

    public function down(): void
    {
        Schema::table('webhook_logs', function (Blueprint $table) {
            $table->dropIndex(['provider']);
            $table->dropColumn('provider');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['paystack_customer_code']);
            $table->dropColumn('paystack_customer_code');
        });

        Schema::table('plan_prices', function (Blueprint $table) {
            $table->dropUnique(['paystack_plan_code']);
            $table->dropColumn(['paystack_plan_code', 'paystack_plan_signature']);
        });
    }
};
