#!/usr/bin/env bash
set -e
echo "============================================================"
echo "  MedCore Clinic Management System — Automatic Localhost Setup"
echo "============================================================"

if [ ! -f ".env" ]; then
    echo "[1/6] Creating .env from .env.example..."
    cp .env.example .env
fi

if [ ! -d "vendor" ]; then
    echo "[2/6] Installing Laravel PHP dependencies..."
    composer install --no-interaction
fi

echo "[3/6] Generating application key..."
php artisan key:generate --force

echo "[4/6] Creating PostgreSQL tables and seeding initial data..."
php artisan migrate --seed --force

if [ ! -d "node_modules" ]; then
    echo "[5/6] Installing Vue.js 3 & Bootstrap 5 dependencies..."
    npm install
fi

echo "[6/6] Building Vue + Bootstrap assets & starting server at http://127.0.0.1:8000 ..."
npm run build
php artisan serve --host=127.0.0.1 --port=8000
