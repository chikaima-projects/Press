<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * The website design (theme, header, footer and menus) is one versioned
 * document, so all of it is drafted, previewed and published together.
 *
 * - design_versions: immutable snapshots of the whole design.
 * - site_designs: a single row pointing at the draft and the live version.
 * - theme_presets: themes administrators saved for reuse.
 *
 * Adds the manage_design permission and grants it to the Administrator role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version_number')->unique();
            $table->json('data');
            $table->string('change_type', 32);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('restored_from_id')->nullable()->constrained('design_versions')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('site_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_version_id')->nullable()->constrained('design_versions')->restrictOnDelete();
            $table->foreignId('published_version_id')->nullable()->constrained('design_versions')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });

        Schema::create('theme_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->json('theme');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $tables = config('permission.table_names');
        $now = now();

        DB::table($tables['permissions'])->insertOrIgnore([
            'name' => 'manage_design', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $permission = DB::table($tables['permissions'])->where('name', 'manage_design')->where('guard_name', 'web')->value('id');
        $role = DB::table($tables['roles'])->where('name', 'administrator')->where('guard_name', 'web')->value('id');

        if ($permission && $role) {
            DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permission, 'role_id' => $role]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('site_designs');
        Schema::dropIfExists('design_versions');
        Schema::dropIfExists('theme_presets');

        DB::table(config('permission.table_names')['permissions'])->where('name', 'manage_design')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
