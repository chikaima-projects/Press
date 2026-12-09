<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Public site search: one row per live, public page or post, written when
 * content is published (App\Services\Search\SearchIndex). Holding only
 * public text, it can be searched without access checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_documents', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 20);
            $table->unsignedBigInteger('content_id');
            $table->string('slug');
            $table->string('title', 500);
            $table->text('excerpt')->nullable();
            $table->text('terms')->nullable();
            $table->longText('body')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['content_type', 'content_id']);
        });

        // Index what is already published.
        Artisan::call('cms:search-index');
    }

    public function down(): void
    {
        Schema::dropIfExists('search_documents');
    }
};
