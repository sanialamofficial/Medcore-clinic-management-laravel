@echo off
echo ============================================================
echo   MedCore Clinic Management System - Automatic Localhost Setup
echo ============================================================

if not exist ".env" (
    echo [1/6] Creating .env from .env.example...
    copy .env.example .env >nul
)

if not exist "database\database.sqlite" (
    type nul > database\database.sqlite
)

if not exist "vendor\autoload.php" (
    echo [2/6] Installing Laravel 12 PHP dependencies...
    call composer install --no-dev --no-interaction
    if errorlevel 1 (
        echo ERROR: Composer install failed.
        pause
        exit /b 1
    )
)

echo [3/6] Generating application key...
call php artisan key:generate --force

echo [4/6] Creating database tables and seeding initial data...
call php artisan migrate --seed --force

if not exist "node_modules" (
    echo [5/6] Installing Vue.js 3 and Bootstrap 5 dependencies...
    call npm install
)

echo [6/6] Building Vue and Bootstrap assets and launching localhost...
call npm run build
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
