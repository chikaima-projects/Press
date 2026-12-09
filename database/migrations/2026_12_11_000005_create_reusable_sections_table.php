<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reusable sections (brief §8): blocks made once and shown on many pages
 * through the Reusable section block. Their versions live in
 * content_versions (type "reusable_section"), so media references,
 * revision history and restore work as for pages. Adds the
 * manage_sections permission for Administrators.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reusable_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->foreignId('draft_version_id')->nullable()->constrained('content_versions')->nullOnDelete();
            $table->foreignId('published_version_id')->nullable()->constrained('content_versions')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('lock_version')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $tables = config('permission.table_names');
        $now = now();

        DB::table($tables['permissions'])->insertOrIgnore([
            'name' => 'manage_sections', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_sections')->where('guard_name', 'web')->value('id');
        $roleId = DB::table($tables['roles'])->where('name', 'administrator')->where('guard_name', 'web')->value('id');

        if ($roleId !== null) {
            DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('content_versions')->where('versionable_type', 'reusable_section')->delete();
        Schema::dropIfExists('reusable_sections');

        $tables = config('permission.table_names');
        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_sections')->value('id');

        if ($permissionId !== null) {
            DB::table($tables['role_has_permissions'])->where('permission_id', $permissionId)->delete();
            DB::table($tables['permissions'])->where('id', $permissionId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
