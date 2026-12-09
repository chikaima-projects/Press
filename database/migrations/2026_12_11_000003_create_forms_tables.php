<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Website forms (contact, enquiry, newsletter) and what visitors send.
 *
 * A submission keeps a snapshot of the fields it was sent with, so editing
 * or deleting the form later never changes what was received. No IP
 * address is stored. Adds the manage_forms permission for Administrators.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('kind', 20)->default('contact');
            $table->json('fields');
            $table->unsignedInteger('version')->default(1);
            $table->string('submit_label', 40)->nullable();
            $table->string('success_message', 500)->nullable();
            $table->json('notify_emails')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('use_captcha')->default(false);
            $table->unsignedSmallInteger('retention_days')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
            $table->string('form_name', 120);
            $table->unsignedInteger('form_version');
            $table->json('fields');
            $table->longText('data'); // JSON, as text so it can be searched on every database
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_text', 500)->nullable();
            $table->string('page_url', 2048)->nullable();
            $table->char('fingerprint', 64)->index();
            $table->string('notification_status', 20)->default('none');
            $table->string('notification_error', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['form_id', 'created_at']);
        });

        $tables = config('permission.table_names');
        $now = now();

        DB::table($tables['permissions'])->insertOrIgnore([
            'name' => 'manage_forms', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_forms')->where('guard_name', 'web')->value('id');
        $roleId = DB::table($tables['roles'])->where('name', 'administrator')->where('guard_name', 'web')->value('id');

        if ($roleId !== null) {
            DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');

        $tables = config('permission.table_names');
        $permissionId = DB::table($tables['permissions'])->where('name', 'manage_forms')->value('id');

        if ($permissionId !== null) {
            DB::table($tables['role_has_permissions'])->where('permission_id', $permissionId)->delete();
            DB::table($tables['permissions'])->where('id', $permissionId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
