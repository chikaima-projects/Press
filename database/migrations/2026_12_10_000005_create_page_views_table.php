<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * First-party, cookieless website analytics. No IP address or user agent is
 * stored: visitors are a hash of (daily salt, IP, user agent) that changes
 * every day, so visits cannot be linked across days or to a person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->char('visitor', 64);
            $table->string('referrer_host', 255)->nullable();
            $table->string('device', 16);
            $table->timestamp('created_at')->index();

            $table->index(['visitor', 'created_at']);
            $table->index(['path', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
