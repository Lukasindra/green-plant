<?php

namespace App\Providers;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        if (
            ! $this->app->runningUnitTests()
            && ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://'))
        ) {
            URL::forceScheme('https');
        }

        // Nama bulan/hari mengikuti locale aplikasi (translatedFormat).
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        Paginator::defaultView('pagination.admin');
        Paginator::defaultSimpleView('pagination.admin');
    }
}
