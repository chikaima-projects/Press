<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pages and posts locked to subscription plans: only members with an active
 * subscription to one of the linked plans can open them. Edited from the
 * content editor and from the plan form; applies straight away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_plan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('content_type', 20);
            $table->unsignedBigInteger('content_id');
            $table->timestamps();

            $table->unique(['content_type', 'content_id', 'plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_plan');
    }
};
