<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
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
        // Automatically create all PostgreSQL tables and seed demo rows on first localhost run
        if ($this->app->runningInConsole()) {
            return;
        }
        $lockFile = storage_path('framework/clinic_initialized.lock');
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
