<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The text of the website's error pages (404, 403 ...), one row per
 * status. Rows are made with their default text the first time the
 * site is set up and can be edited, but never deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('status')->unique();
            $table->string('heading', 120);
            $table->string('message', 500);
            $table->string('button_label', 60)->nullable();
            $table->string('button_url', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_pages');
    }
};
