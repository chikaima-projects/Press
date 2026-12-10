<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Comments on blog posts, a per-post switch to allow them, and the
 * moderate_comments permission (given to Administrators and Editors).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            // Replies go one level deep: a reply's parent is always a top-level comment.
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('author_name', 80);
            $table->string('author_email', 255)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('fingerprint', 64)->nullable()->index();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['post_id', 'status', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('comments_enabled')->default(true)->after('is_featured');
        });

        $tables = config('permission.table_names');
        $now = now();

        DB::table($tables['permissions'])->insertOrIgnore([
            'name' => 'moderate_comments', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $permission = DB::table($tables['permissions'])->where('name', 'moderate_comments')->where('guard_name', 'web')->value('id');

        foreach (['administrator', 'editor'] as $name) {
            $role = DB::table($tables['roles'])->where('name', $name)->where('guard_name', 'web')->value('id');

            if ($permission && $role) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permission, 'role_id' => $role]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('comments_enabled');
        });

        DB::table(config('permission.table_names')['permissions'])->where('name', 'moderate_comments')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
