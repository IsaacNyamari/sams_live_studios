<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:grant-role {email} {role=admin}', function (string $email, string $role) {
    $this->callSilently('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error("No user with email {$email}.");

        return 1;
    }

    $user->assignRole($role);
    $this->info("Granted '{$role}' to {$email}.");

    return 0;
})->purpose('Grant a CMS role (admin or editor) to a user');

// Purge long-trashed media and orphaned files nightly.
Schedule::command('media:prune')->dailyAt('03:15')->withoutOverlapping();

// Pick up bookings moved or deleted directly in Google Calendar.
Schedule::command('bookings:pull-google')->everyFiveMinutes()->withoutOverlapping();
