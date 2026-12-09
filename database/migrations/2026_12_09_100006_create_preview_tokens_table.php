<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shareable, version-specific preview links. Only a SHA-256 hash of the
 * token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preview_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_version_id')->constrained('content_versions')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preview_tokens');
    }
};
