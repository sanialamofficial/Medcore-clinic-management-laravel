<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'MedCore Specialist Clinic'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://127.0.0.1:8000'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Dhaka'),
    'locale' => 'en',
    'currency_symbol' => env('CLINIC_CURRENCY_SYMBOL', 'Tk'),
    'currency_code' => env('CLINIC_CURRENCY_CODE', 'BDT'),
];
