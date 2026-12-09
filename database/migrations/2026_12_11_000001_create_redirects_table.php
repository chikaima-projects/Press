<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Redirects from old or retired URLs (brief §14.6). Created by hand in the
 * admin, or automatically when a published page or post changes its slug.
 * Administrators manage them (manage_redirects).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('source_path', 500)->unique();
            $table->string('destination', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_enabled')->default(true);
            $table->boolean('automatic')->default(false);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $tables = config('permission.table_names');
        $now = now();

        DB::table($tables['permissions'])->insertOrIgnore([
            'name' => 'manage_redirects', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_redirects')->where('guard_name', 'web')->value('id');
        $roleId = DB::table($tables['roles'])->where('name', 'administrator')->where('guard_name', 'web')->value('id');

        if ($roleId !== null) {
            DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');

        $tables = config('permission.table_names');
        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_redirects')->value('id');

        if ($permissionId !== null) {
            DB::table($tables['role_has_permissions'])->where('permission_id', $permissionId)->delete();
            DB::table($tables['permissions'])->where('id', $permissionId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
