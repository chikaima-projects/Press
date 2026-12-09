<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deletes stored credentials for the Paddle and Paystack gateways, which only
 * ever existed as settings fields. Stripe is the only supported gateway.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'like', 'payments.paddle.%')
            ->orWhere('key', 'like', 'payments.paystack.%')
            ->delete();
    }

    /**
     * The deleted settings held third-party credentials and cannot be restored.
     */
    public function down(): void
    {
        //
    }
};
