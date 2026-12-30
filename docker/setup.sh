#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

echo "ZashPOS setup job"
echo "This job never seeds demo data, never resets the database, and never regenerates APP_KEY."

php artisan --version --no-interaction

installed="$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo App\Services\Helper::installed() ? "yes" : "no";
')"

if [[ "${installed}" == "yes" ]]; then
    echo "ZashPOS is already installed."
    if [[ "${ZASHPOS_RUN_MIGRATIONS:-false}" == "true" ]]; then
        echo "Running documented upgrade migrations (migrate --force). No migrate:fresh, no seeders."
        php artisan migrate --force --no-interaction
        php artisan modules:migrate ZashDine --no-interaction || true
        php artisan modules:migrate ZashPay --no-interaction || true
        echo "Upgrade migrations finished."
        exit 0
    fi
    echo "No install performed. To apply later schema updates, rerun this job with ZASHPOS_RUN_MIGRATIONS=true after reviewing docs/deployment/NORTHFLANK.md."
    exit 0
fi

if [[ "${ZASHPOS_RUN_SETUP:-false}" != "true" ]]; then
    echo "Application is not installed."
    echo "Set ZASHPOS_RUN_SETUP=true plus NS_SETUP_STORE_NAME, NS_SETUP_ADMIN_USERNAME, NS_SETUP_ADMIN_EMAIL, and NS_SETUP_ADMIN_PASSWORD to run a one-time ns:setup."
    echo "The browser installer remains available at /do-setup until installation completes."
    exit 0
fi

store_name="${NS_SETUP_STORE_NAME:-}"
admin_username="${NS_SETUP_ADMIN_USERNAME:-}"
admin_email="${NS_SETUP_ADMIN_EMAIL:-}"
admin_password="${NS_SETUP_ADMIN_PASSWORD:-}"

if [[ -z "${store_name}" || -z "${admin_username}" || -z "${admin_email}" || -z "${admin_password}" ]]; then
    echo "ZASHPOS_RUN_SETUP=true requires NS_SETUP_STORE_NAME, NS_SETUP_ADMIN_USERNAME, NS_SETUP_ADMIN_EMAIL, and NS_SETUP_ADMIN_PASSWORD." >&2
    exit 1
fi

php artisan ns:setup \
    --store_name="${store_name}" \
    --admin_username="${admin_username}" \
    --admin_email="${admin_email}" \
    --admin_password="${admin_password}" \
    --language="${NS_SETUP_LANGUAGE:-en}" \
    --no-interaction

if [[ "${ZASHPOS_ENABLE_MODULES:-true}" == "true" ]]; then
    php artisan modules:enable ZashDine --no-interaction || true
    php artisan modules:migrate ZashDine --no-interaction || true
    php artisan modules:enable ZashPay --no-interaction || true
    php artisan modules:migrate ZashPay --no-interaction || true
fi

echo "Installation finished. Disable ZASHPOS_RUN_SETUP before the next job run. Demo seeding was not executed."
