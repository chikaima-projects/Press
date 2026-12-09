<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog posts plus categories and tags.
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
        Schema::create('posts', function (Blueprint $table) {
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

        foreach (['categories', 'tags'] as $taxonomy) {
            Schema::create($taxonomy, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->json('seo')->nullable();
                $table->timestamps();
            });
        }

        // Pivots mirror the *published* version only, so taxonomy listings
        // can never expose unpublished drafts.
        Schema::create('category_post', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'post_id']);
            $table->index('post_id');
        });

        Schema::create('post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('category_post');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('posts');
    }
};
