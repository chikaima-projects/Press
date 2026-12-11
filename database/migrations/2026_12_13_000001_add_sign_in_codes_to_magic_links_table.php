<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email sign-in: each link also carries a short code to type in, and a
 * pending sign-up (no user yet) keeps the email and name until the code
 * or link is used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magic_links', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('email')->nullable()->index()->after('user_id');
            $table->string('name')->nullable()->after('email');
            $table->string('otp')->nullable()->after('code');
            $table->unsignedTinyInteger('attempts')->default(0)->after('otp');
        });
    }

    public function down(): void
    {
        Schema::table('magic_links', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropColumn(['email', 'name', 'otp', 'attempts']);
        });
    }
};
