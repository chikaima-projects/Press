<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site's own changed files the person chose to keep through an update
 * (null: keep every one, as the command line does).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_updates', function (Blueprint $table) {
            $table->json('kept_files')->nullable()->after('to_version');
        });
    }

    public function down(): void
    {
        Schema::table('system_updates', function (Blueprint $table) {
            $table->dropColumn('kept_files');
        });
    }
};
