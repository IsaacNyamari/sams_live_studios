<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed roles, the administrator account and the studio's real content.
     * Every seeder is idempotent, so this is safe to run again on a server:
     *
     *   php artisan migrate --seed --force
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SiteContentSeeder::class,
            GallerySeeder::class,
        ]);

        $this->seedAdministrator();
    }

    /**
     * Production: the admin comes from SEED_ADMIN_* env variables and is
     * skipped when they are not set, so no known password is ever seeded.
     * Elsewhere: falls back to test@example.com / "password" for local use.
     */
    private function seedAdministrator(): void
    {
        $email = config('site.seed_admin.email');
        $password = config('site.seed_admin.password');

        if (blank($email) || blank($password)) {
            if (app()->isProduction()) {
                $this->command?->warn('No admin user seeded: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD, then run db:seed again.');

                return;
            }

            [$email, $password] = ['test@example.com', 'password'];
        }

        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => config('site.seed_admin.name') ?: 'Administrator',
                'password' => $password,
                'email_verified_at' => now(),
            ])->save();
        }

        $user->assignRole('admin');
    }
}
