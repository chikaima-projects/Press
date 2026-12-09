<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the CMS permissions and the Administrator, Editor and Author roles.
 *
 * The existing "admin" role remains the super administrator (it passes every
 * gate check). Existing role assignments and permissions are not changed.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'view_any_page', 'create_page', 'update_page', 'delete_page', 'restore_page', 'review_page', 'publish_page',
        'view_any_post', 'create_post', 'update_post', 'update_any_post', 'delete_post', 'restore_post', 'review_post', 'publish_post',
        'view_any_media', 'create_media', 'update_media', 'delete_media',
        'manage_taxonomy',
        'view_audit_log',
    ];

    private const ROLES = [
        'administrator' => '*',
        'editor' => [
            'view_any_page', 'create_page', 'update_page', 'delete_page', 'restore_page', 'review_page', 'publish_page',
            'view_any_post', 'create_post', 'update_post', 'update_any_post', 'delete_post', 'restore_post', 'review_post', 'publish_post',
            'view_any_media', 'create_media', 'update_media', 'delete_media',
            'manage_taxonomy',
        ],
        'author' => [
            'view_any_post', 'create_post', 'update_post',
            'view_any_media', 'create_media',
        ],
    ];

    public function up(): void
    {
        $tables = config('permission.table_names');
        $guard = 'web';
        $now = now();

        foreach (self::PERMISSIONS as $name) {
            DB::table($tables['permissions'])->insertOrIgnore([
                'name' => $name, 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table($tables['permissions'])
            ->where('guard_name', $guard)
            ->whereIn('name', self::PERMISSIONS)
            ->pluck('id', 'name');

        foreach (self::ROLES as $role => $permissions) {
            DB::table($tables['roles'])->insertOrIgnore([
                'name' => $role, 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now,
            ]);

            $roleId = DB::table($tables['roles'])->where('name', $role)->where('guard_name', $guard)->value('id');
            $names = $permissions === '*' ? self::PERMISSIONS : $permissions;

            foreach ($names as $name) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore([
                    'permission_id' => $permissionIds[$name],
                    'role_id' => $roleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Roles are only removed when no user holds them, so rolling back never
     * strips access from a real account silently.
     */
    public function down(): void
    {
        $tables = config('permission.table_names');

        foreach (array_keys(self::ROLES) as $role) {
            $roleId = DB::table($tables['roles'])->where('name', $role)->where('guard_name', 'web')->value('id');

            if ($roleId && ! DB::table($tables['model_has_roles'])->where('role_id', $roleId)->exists()) {
                DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
                DB::table($tables['roles'])->where('id', $roleId)->delete();
            }
        }

        DB::table($tables['permissions'])->whereIn('name', self::PERMISSIONS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
