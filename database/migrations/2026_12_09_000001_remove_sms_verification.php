<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Removes the data left behind by the SMS phone-verification feature.
 *
 * users.phone and users.phone_verified_at are intentionally kept: existing
 * accounts may still sign in with their phone number and password.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('phone_codes');

        DB::table('settings')
            ->where('key', 'like', 'sms.%')
            ->orWhereIn('key', [
                'features.enable_phone_verification',
                'features.sms_sending',
                'features.phone_email_at_registration',
            ])
            ->delete();

        DB::table(config('permission.table_names.permissions', 'permissions'))
            ->whereIn('name', ['view_sms', 'view_sms_role'])
            ->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * The deleted settings held third-party credentials and cannot be restored.
     * Only the empty phone_codes table structure is recreated.
     */
    public function down(): void
    {
        if (Schema::hasTable('phone_codes')) {
            return;
        }

        Schema::create('phone_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('code')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }
};
