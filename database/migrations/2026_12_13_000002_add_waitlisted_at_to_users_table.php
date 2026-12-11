<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waiting list: a sign-up made while registration needs approval keeps
 * waitlisted_at until an administrator approves it. Existing accounts are
 * not on the list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('waitlisted_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['waitlisted_at']);
            $table->dropColumn('waitlisted_at');
        });
    }
};
