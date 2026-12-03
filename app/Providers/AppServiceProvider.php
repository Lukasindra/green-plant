<?php

namespace App\Providers;

use App\Support\AuditAdmin;
use App\Support\SkemaCache;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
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
        // Nama bulan/hari mengikuti locale aplikasi (translatedFormat).
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        Paginator::defaultView('pagination.admin');
        Paginator::defaultSimpleView('pagination.admin');
        Event::listen(MigrationsEnded::class, fn () => SkemaCache::bersihkan());
        Event::listen(Login::class, fn (Login $event) => AuditAdmin::sesi($event->user, 'login'));
        Event::listen(Logout::class, fn (Logout $event) => AuditAdmin::sesi($event->user, 'logout'));
        foreach (array_keys(AuditAdmin::MODEL) as $model) {
            $model::observe(AuditAdmin::class);
        }
    }
}
