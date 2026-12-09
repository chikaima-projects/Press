<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which retained content versions use which media. The media foreign key
 * restricts deletion, so media still referenced by any retained version
 * cannot be deleted even outside the application layer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->foreignId('content_version_id')->constrained('content_versions')->cascadeOnDelete();
            $table->string('field');

            $table->index('media_id');
            $table->index('content_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_references');
    }
};
