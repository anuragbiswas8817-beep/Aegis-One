#!/bin/bash
# LEGACY: only installer/install.bash still runs this. AegisOneCli installs, updates and removes
# source installs natively (cli/Installer/Services/SourcePanelService.cs); change both until install.bash is retired.
# AegisOne source install: FrankenPHP backend (worker mode + Mercure).
#
# Sourced by init/panel.bash (fresh install) and init/update.bash (existing
# installs). Every function is idempotent: re-running keeps existing keys,
# settings and admin edits of the generated env file.
#
# Layout it produces:
#   nginx (public :80/:443, SSL, Cloudflare tunnel)  ->  127.0.0.1:8721
#   aegisone-backend.service = FrankenPHP running backend/Caddyfile
#     - /api/* in worker mode, Mercure hub at /api/mercure
#   PHP for the web: php-zts packages from pkg.henderkes.com (the official
#   FrankenPHP repository); CLI/cron keep the distribution PHP.
#
# Testing: AEGISONE_DRY_RUN=1 prints the commands instead of running them and
# AEGISONE_DESTDIR=/tmp/x writes the generated /etc files below /tmp/x (the
# backend directory itself is always the real path).

# shellcheck disable=SC2034 # read by the sourcing script
AEGISONE_SERVICE_NAME="${AEGISONE_SERVICE_NAME:-aegisone-backend}"
AEGISONE_BACKEND_PORT="${AEGISONE_BACKEND_PORT:-8721}"
AEGISONE_PHP_SERIES="${AEGISONE_PHP_SERIES:-85}"
AEGISONE_DRY_RUN="${AEGISONE_DRY_RUN:-0}"
AEGISONE_DESTDIR="${AEGISONE_DESTDIR:-}"

# Extensions AegisOne needs on top of php-zts-cli (which already has
# sodium, mbstring, curl, openssl, opcache, xml, fileinfo, pcntl, ...).
AEGISONE_REQUIRED_EXTENSIONS=(pdo-mysql mysqli redis gd intl bcmath zip)
# Used by optional features (LDAP, MongoDB/PostgreSQL databases, images, YAML eggs).
AEGISONE_OPTIONAL_EXTENSIONS=(ldap mongodb pgsql pdo-pgsql sqlite3 pdo-sqlite bz2 gmp imagick yaml)

aegisone_log() { printf '[frankenphp] %s\n' "$*"; }
aegisone_die() {
    printf '[frankenphp] ERROR: %s\n' "$*" >&2
    exit 1
}

aegisone_run() {
    if [ "$AEGISONE_DRY_RUN" = "1" ]; then
        printf '+ %s\n' "$*"
        return 0
    fi
    "$@"
}

aegisone_path() { printf '%s%s' "$AEGISONE_DESTDIR" "$1"; }

# Write stdin to a file (below AEGISONE_DESTDIR when testing) only when it changed.
# Returns 0 when the file was written, 1 when it was already up to date.
aegisone_write_file() {
    local target mode tmp
    target="$(aegisone_path "$1")"
    mode="${2:-0644}"
    tmp="$(mktemp)"
    cat >"$tmp"
    if [ "$AEGISONE_DRY_RUN" = "1" ] && [ -z "$AEGISONE_DESTDIR" ]; then
        printf '+ write %s\n' "$target"
        rm -f "$tmp"
        return 0
    fi
    if [ -f "$target" ] && cmp -s "$tmp" "$target"; then
        rm -f "$tmp"
        return 1
    fi
    mkdir -p "$(dirname "$target")"
    install -m "$mode" "$tmp" "$target"
    rm -f "$tmp"
    aegisone_log "wrote ${target}"
    return 0
}

aegisone_env_get() {
    local file="$1" key="$2"
    [ -r "$file" ] || return 0
    sed -n "s/^${key}=//p" "$file" | tail -n 1 | sed 's/^["'"'"']//; s/["'"'"']$//'
}

# Add KEY=VALUE when KEY is missing or empty; never overwrite a set value.
aegisone_env_ensure() {
    local file="$1" key="$2" value="$3"
    if [ -n "$(aegisone_env_get "$file" "$key")" ]; then
        return 0
    fi
    if [ "$AEGISONE_DRY_RUN" = "1" ]; then
        printf '+ set %s in %s\n' "$key" "$file"
        return 0
    fi
    if grep -q "^${key}=" "$file" 2>/dev/null; then
        sed -i "s|^${key}=.*|${key}=\"${value}\"|" "$file"
    else
        printf '%s="%s"\n' "$key" "$value" >>"$file"
    fi
}

aegisone_random_secret() {
    openssl rand -base64 32 2>/dev/null || head -c 32 /dev/urandom | base64
}

aegisone_install_packages() {
    local keyring list line pkg missing=()
    keyring="/etc/apt/keyrings/static-php${AEGISONE_PHP_SERIES}.asc"
    list="/etc/apt/sources.list.d/static-php${AEGISONE_PHP_SERIES}.list"
    line="deb [signed-by=${keyring}] https://pkg.henderkes.com/api/packages/${AEGISONE_PHP_SERIES}/debian php-zts main"

    command -v apt-get >/dev/null 2>&1 || aegisone_die "apt-get not found: only Debian/Ubuntu are supported by the source installer."

    if [ ! -s "$(aegisone_path "$keyring")" ]; then
        aegisone_run install -d -m 0755 "$(aegisone_path /etc/apt/keyrings)"
        aegisone_run curl -fsSL "https://pkg.henderkes.com/api/packages/${AEGISONE_PHP_SERIES}/debian/repository.key" -o "$(aegisone_path "$keyring")" ||
            aegisone_die "could not download the FrankenPHP repository key (pkg.henderkes.com unreachable?)"
    fi
    if ! grep -qxF "$line" "$(aegisone_path "$list")" 2>/dev/null; then
        printf '%s\n' "$line" | aegisone_write_file "$list" || true
    fi
    aegisone_run apt-get -o "DPkg::Lock::Timeout=${APT_LOCK_TIMEOUT:-900}" update -y ||
        aegisone_die "apt-get update failed after adding the FrankenPHP repository"

    local required=(frankenphp php-zts-cli)
    for pkg in "${AEGISONE_REQUIRED_EXTENSIONS[@]}"; do required+=("php-zts-${pkg}"); done
    aegisone_run apt-get -o "DPkg::Lock::Timeout=${APT_LOCK_TIMEOUT:-900}" install -y "${required[@]}" ||
        aegisone_die "installing FrankenPHP failed: ${required[*]}"

    # Optional extensions one by one: a missing one must not abort the install.
    for pkg in "${AEGISONE_OPTIONAL_EXTENSIONS[@]}"; do
        if ! aegisone_run apt-get -o "DPkg::Lock::Timeout=${APT_LOCK_TIMEOUT:-900}" install -y "php-zts-${pkg}" >/dev/null 2>&1; then
            missing+=("$pkg")
        fi
    done
    if [ "${#missing[@]}" -gt 0 ]; then
        aegisone_log "optional PHP extensions not installed: ${missing[*]} (the related features stay unavailable)"
    fi

    # The package ships its own service on :80/:443; nginx owns those ports here.
    if [ "$AEGISONE_DRY_RUN" = "1" ] || systemctl list-unit-files frankenphp.service >/dev/null 2>&1; then
        aegisone_run systemctl disable --now frankenphp.service >/dev/null 2>&1 || true
        aegisone_run systemctl mask frankenphp.service >/dev/null 2>&1 || true
    fi
}

# php.ini overrides for the FrankenPHP (php-zts) runtime.
aegisone_write_php_ini() {
    aegisone_write_file /etc/php-zts/conf.d/99-aegisone.ini <<'INI' || true
; Managed by the AegisOne installer (installer/source/lib/frankenphp.bash).
; memory_limit for web requests is set in backend/Caddyfile (PHP_MEMORY_LIMIT).
expose_php = Off
session.upload_progress.enabled = Off
upload_max_filesize = 250M
post_max_size = 250M
max_execution_time = 300
; Production: assertions compiled out (measurable on the hot path).
zend.assertions = -1
realpath_cache_size = 4096K
realpath_cache_ttl = 600
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 32
opcache.max_accelerated_files = 20000
; Source installs update in place: keep revalidating (workers restart on update anyway).
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
INI
}

# Mercure keys in the panel .env (the panel signs tokens, the hub verifies them).
aegisone_ensure_mercure_keys() {
    local env_file="$1"
    aegisone_env_ensure "$env_file" MERCURE_SUBSCRIBER_JWT_KEY "$(aegisone_random_secret)"
    aegisone_env_ensure "$env_file" MERCURE_PUBLISHER_JWT_KEY "$(aegisone_random_secret)"
}

# Settings of the backend service. Written once; later runs keep admin edits.
aegisone_write_service_env() {
    local backend_dir="$1" file
    file="/etc/aegisone/backend.env"
    if [ -f "$(aegisone_path "$file")" ]; then
        aegisone_log "keeping existing ${file}"
        return 0
    fi
    aegisone_write_file "$file" 0640 <<ENV || true
# AegisOne backend (FrankenPHP). Restart after editing:
#   systemctl restart ${AEGISONE_SERVICE_NAME}
# Every variable is documented at the top of ${backend_dir}/Caddyfile and
# ${backend_dir}/caddy/php-worker.caddyfile.
AEGISONE_ROOT=${backend_dir}
SERVER_NAME=:${AEGISONE_BACKEND_PORT}
# nginx on this host is the public entry point: only listen locally.
AEGISONE_BIND=127.0.0.1
CADDY_ADMIN_ADDRESS=localhost:2019
# Worker mode (app stays booted). false = classic mode (boot per request).
FRANKENPHP_WORKER=true
# Live updates through the built-in Mercure hub (auto | off).
AEGISONE_MERCURE=auto
PHP_MEMORY_LIMIT=512M
# Pool sizes default to the CPU count (2x workers, up to 4x under load):
#AEGISONE_WORKERS=
#AEGISONE_WORKER_MAX_THREADS=
#AEGISONE_SLOW_WORKERS=2
#AEGISONE_SLOW_MAX_THREADS=16
#FRANKENPHP_MAX_THREADS=auto
#AEGISONE_ROUTE_CACHE=true
ENV
}

aegisone_write_service_unit() {
    local backend_dir="$1"
    if aegisone_write_file "/etc/systemd/system/${AEGISONE_SERVICE_NAME}.service" <<UNIT; then
[Unit]
Description=AegisOne backend (FrankenPHP worker mode + Mercure)
Documentation=https://frankenphp.dev/docs/
After=network-online.target mariadb.service redis-server.service
Wants=network-online.target

[Service]
Type=notify
User=www-data
Group=www-data
WorkingDirectory=${backend_dir}
EnvironmentFile=/etc/aegisone/backend.env
Environment=XDG_DATA_HOME=${backend_dir}/storage/caches/caddy
Environment=XDG_CONFIG_HOME=${backend_dir}/storage/caches/caddy
# frankenphp-env.sh sizes the worker pools from the CPU count and enables Mercure.
ExecStart=/bin/sh -c '. ${backend_dir}/caddy/frankenphp-env.sh && exec /usr/bin/frankenphp run --config ${backend_dir}/Caddyfile'
# Caddy ignores SIGUSR1: reload through the admin API (re-reads the Caddyfile).
ExecReload=/bin/sh -c '. ${backend_dir}/caddy/frankenphp-env.sh && exec /usr/bin/frankenphp reload --config ${backend_dir}/Caddyfile --force'
Restart=on-failure
RestartSec=3s
TimeoutStopSec=30s
LimitNOFILE=1048576

[Install]
WantedBy=multi-user.target
UNIT
        aegisone_run systemctl daemon-reload
    fi
}

aegisone_prepare_runtime_dirs() {
    local backend_dir="$1" dir
    for dir in storage/caches/caddy storage/caches/runtime storage/caches/routes storage/logs; do
        aegisone_run mkdir -p "${backend_dir}/${dir}"
        aegisone_run chown www-data:www-data "${backend_dir}/${dir}"
    done
}

# Start (or restart) the backend and wait until it answers.
aegisone_start_backend() {
    local i
    aegisone_run systemctl enable "${AEGISONE_SERVICE_NAME}.service"
    aegisone_run systemctl restart "${AEGISONE_SERVICE_NAME}.service"
    [ "$AEGISONE_DRY_RUN" = "1" ] && return 0
    for i in $(seq 1 30); do
        if curl -fsS -o /dev/null "http://127.0.0.1:${AEGISONE_BACKEND_PORT}/api/system/health"; then
            aegisone_log "backend is up on 127.0.0.1:${AEGISONE_BACKEND_PORT} (worker mode)"
            return 0
        fi
        sleep 1
    done
    journalctl -u "${AEGISONE_SERVICE_NAME}" -n 40 --no-pager >&2 || true
    aegisone_die "the backend did not answer on 127.0.0.1:${AEGISONE_BACKEND_PORT}; see: journalctl -u ${AEGISONE_SERVICE_NAME}"
}

# Remove the old php-fpm "server { listen ...8721 }" block from an nginx site
# so FrankenPHP can own the port. Prints nothing and changes nothing when
# there is no such block. A backup is kept next to the file.
aegisone_strip_nginx_fpm_backend() {
    local site="$1" tmp
    [ -f "$site" ] || return 0
    grep -Eq "listen[[:space:]]+(127\.0\.0\.1:)?${AEGISONE_BACKEND_PORT}[[:space:];]" "$site" || return 0
    tmp="$(mktemp)"
    awk -v port="$AEGISONE_BACKEND_PORT" '
        function flush() { if (!drop) printf "%s", buf; buf = ""; drop = 0 }
        {
            if (depth == 0 && $0 ~ /^[[:space:]]*server[[:space:]]*\{/) { inblock = 1; buf = ""; drop = 0 }
            if (inblock) {
                buf = buf $0 "\n"
                if ($0 ~ ("listen[[:space:]]+(127\\.0\\.0\\.1:)?" port "[[:space:];]")) drop = 1
                n = gsub(/\{/, "{"); m = gsub(/\}/, "}"); depth += n - m
                if (depth == 0) { inblock = 0; flush() }
                next
            }
            print
        }
        END { if (inblock) flush() }
    ' "$site" >"$tmp"
    if cmp -s "$tmp" "$site"; then
        rm -f "$tmp"
        return 0
    fi
    if [ "$AEGISONE_DRY_RUN" = "1" ]; then
        printf '+ remove php-fpm backend server block (port %s) from %s\n' "$AEGISONE_BACKEND_PORT" "$site"
        diff -u "$site" "$tmp" || true
        rm -f "$tmp"
        return 0
    fi
    cp -a "$site" "${site}.pre-frankenphp.bak"
    cat "$tmp" >"$site"
    rm -f "$tmp"
    aegisone_log "removed the php-fpm backend block from ${site} (backup: ${site}.pre-frankenphp.bak)"
}

# Mercure streams through nginx: no buffering, long reads.
aegisone_nginx_mercure_location() {
    cat <<'NGINX'
    location /api/mercure {
        proxy_pass http://127.0.0.1:8721;
        proxy_http_version 1.1;
        proxy_set_header Connection "";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_buffering off;
        proxy_cache off;
        proxy_read_timeout 1h;
    }

NGINX
}

# Add the Mercure location to an existing site (before the first "location /api").
aegisone_ensure_nginx_mercure_location() {
    local site="$1" tmp block
    [ -f "$site" ] || return 0
    grep -q "location /api/mercure" "$site" && return 0
    grep -q "location /api" "$site" || return 0
    block="$(mktemp)"
    aegisone_nginx_mercure_location >"$block"
    tmp="$(mktemp)"
    awk -v blockfile="$block" '
        /^[[:space:]]*location \/api[[:space:]]*\{/ && !seen[FNR] {
            while ((getline line < blockfile) > 0) print line
            close(blockfile)
        }
        { print }
    ' "$site" >"$tmp"
    rm -f "$block"
    if [ "$AEGISONE_DRY_RUN" = "1" ]; then
        printf '+ add location /api/mercure to %s\n' "$site"
        rm -f "$tmp"
        return 0
    fi
    cp -a "$site" "${site}.pre-mercure.bak"
    cat "$tmp" >"$site"
    rm -f "$tmp"
    aegisone_log "added location /api/mercure to ${site}"
}

# Everything for the backend in one call (used by panel.bash and update.bash).
aegisone_setup_backend() {
    local backend_dir="$1" env_file="${1}/storage/config/.env"
    [ -f "${backend_dir}/Caddyfile" ] || aegisone_die "${backend_dir}/Caddyfile not found: is ${backend_dir} a AegisOne backend?"
    [ -f "${backend_dir}/caddy/frankenphp-env.sh" ] || aegisone_die "${backend_dir}/caddy/frankenphp-env.sh missing: update the panel source first"
    aegisone_install_packages
    aegisone_write_php_ini
    if [ -f "$env_file" ]; then
        aegisone_ensure_mercure_keys "$env_file"
    else
        aegisone_log "${env_file} not found yet: frankenphp-env.sh will create the Mercure keys on first start"
    fi
    aegisone_write_service_env "$backend_dir"
    aegisone_write_service_unit "$backend_dir"
    aegisone_prepare_runtime_dirs "$backend_dir"
}
