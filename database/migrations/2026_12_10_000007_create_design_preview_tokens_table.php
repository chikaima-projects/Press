<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shareable preview links for one website design version. Only the SHA-256
 * hash of each token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_preview_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_version_id')->constrained('design_versions')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_preview_tokens');
    }
};
