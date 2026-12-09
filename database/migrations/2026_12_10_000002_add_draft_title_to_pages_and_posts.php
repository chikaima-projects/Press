<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Title of the current draft, mirrored from its version like draft_slug,
 * so the admin can search and sort pages and posts by title.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'posts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('draft_title', 200)->nullable()->after('draft_slug')->index();
            });

            DB::table($table)->whereNotNull('draft_version_id')->orderBy('id')->each(function (object $row) use ($table) {
                $content = DB::table('content_versions')->where('id', $row->draft_version_id)->value('content');
                $title = json_decode((string) $content, true)['title'] ?? null;

                DB::table($table)->where('id', $row->id)->update(['draft_title' => is_string($title) ? mb_substr($title, 0, 200) : null]);
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'posts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropIndex(['draft_title']);
                $table->dropColumn('draft_title');
            });
        }
    }
};
