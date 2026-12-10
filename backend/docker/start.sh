#!/bin/sh
set -e

php artisan config:clear
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force

# One-off puzzle loaders. Delete these three lines after the first successful
# deploy so a puzzle you delete later doesn't come back on the next deploy.
php artisan db:seed --class=NewPuzzlesSeeder --force
php artisan db:seed --class=WagesAndEmploymentActSeeder --force

php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
