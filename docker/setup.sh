#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

echo "ZashPOS setup job"
echo "This job never seeds demo data, never resets the database, and never regenerates APP_KEY."

php artisan --version --no-interaction

setup_state="$(php artisan zashpos:setup-state --no-interaction | tr -d '\r')"

enable_and_verify_modules() {
    if [[ "${ZASHPOS_ENABLE_MODULES:-true}" != "true" ]]; then
        echo "ZASHPOS_ENABLE_MODULES is not true; skipping ZashDine and ZashPay activation."
        return 0
    fi

    php artisan modules:enable ZashDine --no-interaction
    php artisan modules:migrate ZashDine --no-interaction
    php artisan modules:enable ZashPay --no-interaction
    php artisan modules:migrate ZashPay --no-interaction
    php artisan modules:symlink --no-interaction
    php artisan zashpos:assert-modules-ready ZashDine ZashPay --no-interaction
}

run_pending_migrations() {
    echo "Running Laravel root migrations, then ZashPOS UpdateService nested migrations."
    php artisan migrate --force --no-interaction
    php artisan zashpos:migrate-pending --no-interaction
}

if [[ "${setup_state}" == "partial" ]]; then
    echo "Partial ZashPOS schema detected without a completed install." >&2
    echo "Refusing to rerun ns:setup because nested migrations are not idempotent." >&2
    echo "Restore a dump or wipe only this disposable database, then rerun a fresh install." >&2
    exit 1
fi

if [[ "${setup_state}" == "installed" ]]; then
    echo "ZashPOS is already installed."
    if [[ "${ZASHPOS_RUN_MIGRATIONS:-false}" == "true" ]]; then
        run_pending_migrations
        echo "Upgrade migrations finished."
    else
        echo "No schema upgrade requested. Set ZASHPOS_RUN_MIGRATIONS=true after reviewing docs/deployment/NORTHFLANK.md."
    fi
    enable_and_verify_modules
    exit 0
fi

if [[ "${setup_state}" != "empty" ]]; then
    echo "Unexpected setup state '${setup_state}'." >&2
    exit 1
fi

if [[ "${ZASHPOS_RUN_SETUP:-false}" != "true" ]]; then
    echo "Application is not installed."
    echo "Set ZASHPOS_RUN_SETUP=true plus NS_SETUP_STORE_NAME, NS_SETUP_ADMIN_USERNAME, NS_SETUP_ADMIN_EMAIL, and NS_SETUP_ADMIN_PASSWORD to run a one-time ns:setup."
    echo "The browser installer remains available at /do-setup until installation completes, and production requires ZASHPOS_SETUP_TOKEN."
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

enable_and_verify_modules

echo "Installation finished. Disable ZASHPOS_RUN_SETUP before the next job run. Demo seeding was not executed."
