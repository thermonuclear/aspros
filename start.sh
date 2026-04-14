#!/bin/bash
echo "Starting Aspros project..."

docker compose up -d --build

echo "Installing dependencies..."
docker compose exec php composer install --no-interaction

echo "Generating application key..."
docker compose exec php php artisan key:generate --no-interaction

echo "Running migrations..."
docker compose exec php php artisan migrate --force

echo ""
echo "================================"
echo " Project is ready!"
echo " App:        http://localhost:8080"
echo " phpMyAdmin: http://localhost:8081"
echo "================================"
echo ""
