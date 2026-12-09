<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Newsletter sign-ups from newsletter forms (brief §16.5). One row per email
 * address; the status says whether they are waiting to confirm, subscribed
 * or unsubscribed. Managed with the manage_forms permission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('name', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
            $table->string('consent_text', 500)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
