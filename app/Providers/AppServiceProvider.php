<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->forceHttpsStorageUrls();
    }

    /**
     * Storage URLs are built from APP_URL, not the request. If APP_URL is still
     * http:// in production, pages served over https get blocked mixed content.
     */
    protected function forceHttpsStorageUrls(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $url = (string) config('filesystems.disks.public.url');

        if (str_starts_with($url, 'http://')) {
            config(['filesystems.disks.public.url' => 'https://'.substr($url, strlen('http://'))]);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
