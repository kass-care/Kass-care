<?php

namespace App\Providers;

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
        // After every migration, keep the Supabase public API locked out of new tables.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsEnded::class, function () {
            try {
                \App\Console\Commands\LockDatabase::lock();
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
