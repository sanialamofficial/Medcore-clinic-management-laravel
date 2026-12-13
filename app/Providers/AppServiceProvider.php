<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        if ($this->app->runningInConsole()) {
            return;
        }

        $lockFile = env('VERCEL')
            ? '/tmp/clinic_initialized.lock'
            : storage_path('framework/clinic_initialized.lock');

        if (file_exists($lockFile)) {
            return;
        }

        try {
            if (!Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true]);
                Artisan::call('db:seed', ['--force' => true]);
            }
            @file_put_contents($lockFile, now()->toIso8601String());
        } catch (Throwable $e) {
            // Silently skip if database connection is not configured yet
        }
    }
}
