<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pages: flat URLs (/{slug}), no parent relationship yet.
 *
 * Editable content lives in content_versions. This table only holds the
 * stable identity, the version pointers and denormalised publication data
 * used for routing and listings. Version pointers restrict deletion so an
 * active draft, published or scheduled version can never be pruned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('draft_version_id')->nullable()->constrained('content_versions')->restrictOnDelete();
            $table->foreignId('published_version_id')->nullable()->constrained('content_versions')->restrictOnDelete();
            $table->foreignId('scheduled_version_id')->nullable()->constrained('content_versions')->restrictOnDelete();
            $table->string('draft_status', 20)->default('draft');
            $table->string('draft_slug')->nullable()->index();
            $table->string('published_slug')->nullable()->unique();
            $table->string('published_visibility', 20)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('first_published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
