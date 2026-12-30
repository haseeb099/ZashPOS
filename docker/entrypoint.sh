#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html
umask 022

role="${ZASHPOS_ROLE:-web}"

require_app_key() {
    if [[ -z "${APP_KEY:-}" ]]; then
        echo "APP_KEY is required and must be supplied as a secret. Refusing to generate a key on startup." >&2
        exit 1
    fi
}

ensure_runtime_dirs() {
    mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/temporary-files/modules \
        storage/snapshots \
        bootstrap/cache \
        modules \
        public

    if [[ ! -f .env ]]; then
        cp .env.example .env
    fi

    chown -R www-data:www-data storage bootstrap/cache
    chmod -R ug+rwX storage bootstrap/cache
}

seed_bundled_modules() {
    mkdir -p modules

    if [[ -d /opt/zashpos/bundled-modules ]]; then
        local bundled
        for bundled in /opt/zashpos/bundled-modules/*; do
            [[ -e "${bundled}" ]] || continue
            local name
            name="$(basename "${bundled}")"
            if [[ ! -e "modules/${name}" ]]; then
                cp -a "${bundled}" "modules/${name}"
            fi
        done
    fi

    chown -R www-data:www-data modules
    chmod -R ug+rwX modules
}

link_module_assets() {
    php artisan modules:symlink --no-interaction
    if [[ -d public/modules ]]; then
        chmod 755 public/modules
    fi
}

ensure_storage_link() {
    if [[ ! -L public/storage ]]; then
        php artisan storage:link --force --no-interaction >/dev/null
    fi
}

wait_for_database() {
    local attempts="${ZASHPOS_DB_WAIT_ATTEMPTS:-30}"
    local i
    for (( i = 1; i <= attempts; i++ )); do
        if php -r '
            $host = getenv("DB_HOST") ?: "127.0.0.1";
            $port = getenv("DB_PORT") ?: "3306";
            $db = getenv("DB_DATABASE") ?: "";
            $user = getenv("DB_USERNAME") ?: "";
            $pass = getenv("DB_PASSWORD") ?: "";
            $ca = getenv("MYSQL_ATTR_SSL_CA") ?: "";
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            $options = [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
            if ($ca !== "") {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                if (defined("PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT")) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                }
            }
            $pdo = new PDO($dsn, $user, $pass, $options);
            $pdo->exec("CREATE TABLE IF NOT EXISTS `sessions` (
                `id` varchar(255) not null primary key,
                `user_id` bigint unsigned null,
                `ip_address` varchar(45) null,
                `user_agent` text null,
                `payload` longtext not null,
                `last_activity` int not null,
                key `sessions_user_id_index` (`user_id`),
                key `sessions_last_activity_index` (`last_activity`)
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `cache` (
                `key` varchar(255) not null primary key,
                `value` mediumtext not null,
                `expiration` int not null
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `cache_locks` (
                `key` varchar(255) not null primary key,
                `owner` varchar(255) not null,
                `expiration` int not null
            )");
        '; then
            return 0
        fi
        echo "Waiting for database (${i}/${attempts})..."
        sleep 2
    done
    echo "Database is not reachable." >&2
    return 1
}

require_production_setup_token() {
    if [[ "${APP_ENV:-}" != "production" ]]; then
        return 0
    fi

    if [[ -n "${ZASHPOS_SETUP_TOKEN:-}" ]]; then
        return 0
    fi

    local setup_state
    setup_state="$(php artisan zashpos:setup-state --no-interaction | tr -d '\r')"

    if [[ "${setup_state}" != "installed" ]]; then
        echo "ZASHPOS_SETUP_TOKEN must be set before the production installer is reachable." >&2
        exit 1
    fi
}

optimize_runtime() {
    if [[ "${ZASHPOS_OPTIMIZE:-true}" == "true" ]]; then
        php artisan config:cache --no-interaction
        php artisan view:cache --no-interaction
    fi
}

require_app_key
ensure_runtime_dirs
seed_bundled_modules

case "${role}" in
    web)
        wait_for_database
        php artisan zashpos:ensure-runtime-tables --no-interaction
        link_module_assets
        require_production_setup_token
        ensure_storage_link
        optimize_runtime
        rm -f /etc/supervisor/conf.d/*.conf
        cp /opt/zashpos/supervisor/web.conf /etc/supervisor/conf.d/zashpos.conf
        exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
        ;;
    realtime)
        wait_for_database
        php artisan zashpos:ensure-runtime-tables --no-interaction
        link_module_assets
        ensure_storage_link
        optimize_runtime
        rm -f /etc/supervisor/conf.d/*.conf
        cp /opt/zashpos/supervisor/realtime.conf /etc/supervisor/conf.d/zashpos.conf
        exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
        ;;
    scheduler)
        wait_for_database
        php artisan zashpos:ensure-runtime-tables --no-interaction
        link_module_assets
        ensure_storage_link
        optimize_runtime
        exec php artisan schedule:run --no-interaction
        ;;
    setup)
        wait_for_database
        php artisan zashpos:ensure-runtime-tables --no-interaction
        link_module_assets
        ensure_storage_link
        exec /usr/local/bin/zashpos-setup
        ;;
    *)
        echo "Unknown ZASHPOS_ROLE '${role}'. Use web, realtime, scheduler, or setup." >&2
        exit 1
        ;;
esac
