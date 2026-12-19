#!/bin/sh
# Starts the demo: a fresh SQLite database, the sample farms and (when
# DEMO_DATA=true) the demo accounts, then the web server. The satellite palm
# scan needs a minute or two, so it runs after the server is up; the map
# fills in once it is done.
set -e
cd /app

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"
# Render's generated value is base64 without Laravel's "base64:" prefix.
if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    export APP_KEY="base64:$APP_KEY"
fi

touch "$DB_DATABASE"
php artisan migrate --force --no-interaction
php artisan db:seed --class=SampleFarmSeeder --force --no-interaction
if [ "$DEMO_DATA" = "true" ]; then
    php artisan db:seed --class=DemoSeeder --force --no-interaction
fi
php artisan storage:link --no-interaction || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

(
    php artisan palms:scan --no-interaction \
        && if [ "$DEMO_DATA" = "true" ]; then php artisan db:seed --class=DemoSeeder --force --no-interaction; fi
) &

# Laravel's router for PHP's own server reads public/ from the working folder.
cd public
exec php -d display_errors=stderr -S 0.0.0.0:"$PORT" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
