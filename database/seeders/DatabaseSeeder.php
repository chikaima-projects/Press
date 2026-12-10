<?php

namespace Database\Seeders;

use App\Filament\Pages\SetUp;
use App\Models\ErrorPage;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Templates\StarterHomepage;
use Illuminate\Database\Seeder;

/**
 * Class DatabaseSeeder.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (config('site-defaults', []) as $group => $settings) {
            foreach ($settings as $key => $meta) {
                Setting::firstOrCreate(
                    ['key' => $key],
                    [
                        'value' => $meta['type'] === 'boolean'
                            ? ($meta['value'] ? 'true' : 'false')
                            : (string) $meta['value'],
                        'type' => $meta['type'],
                        'group' => $group,
                    ]
                );
            }
        }

        // Seeding an install that already has a website must not send its
        // administrators back through first-run setup. The untouched starter
        // homepage (below) does not count: every new site has it.
        if (app(StarterHomepage::class)->siteHasOtherContent()) {
            // Through the model: setting values are stored encrypted.
            Setting::query()->where('key', SetUp::SETTING)->first()?->update(['value' => 'true']);
        }

        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        // Starter accounts share the password "password" so a fresh download
        // can be explored immediately. In production they must choose a new
        // password before doing anything else (RequirePasswordChange).
        $adminUser = $this->starterAccount('demo@press.chikaima.com', 'Admin User');
        $adminUser->markEmailAsVerified();
        $adminUser->syncRoles([$adminRole]);

        $this->starterAccount('user1@press.chikaima.com', 'User One')->syncRoles([$userRole]);
        $this->starterAccount('user2@press.chikaima.com', 'User Two')->syncRoles([$userRole]);

        if ((bool) config('billing.enabled')) {
            $this->call(BillingSeeder::class);
        }

        // A new site starts with a real, editable homepage (Website › Pages › Home).
        app(StarterHomepage::class)->installIfNew($adminUser);

        // The error pages (404, 403 ...), with default text to edit.
        ErrorPage::ensureAll();
    }

    private function starterAccount(string $email, string $name): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['must_change_password' => true])->save();
        }

        return $user;
    }
}
