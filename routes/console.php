<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

Artisan::command('clinic:version', function () {
    $this->info('MedCore Clinic Management System — Laravel 11 + Vue 3 + Bootstrap 5 + PostgreSQL (Strict MVC)');
});
