<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable snapshots of page and post content. Rows are never updated;
 * every saved draft, restoration and publication refers to one of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_versions', function (Blueprint $table) {
            $table->id();
            $table->string('versionable_type', 50);
            $table->unsignedBigInteger('versionable_id');
            $table->unsignedInteger('version_number');
            $table->unsignedSmallInteger('schema_version');
            $table->json('content');
            $table->string('change_description')->nullable();
            $table->foreignId('restored_from_id')->nullable()->constrained('content_versions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['versionable_type', 'versionable_id', 'version_number'], 'content_versions_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_versions');
    }
};
