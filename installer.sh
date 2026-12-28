#!/usr/bin/env bash
# AegisOne source installer for Panel and Wings.
# Run with sudo, or set AEGISONE_ALLOW_NON_ROOT=1 for a prefixed test installation.

set -Eeuo pipefail

export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:${PATH:-}"
if [[ -n "${AEGISONE_PATH_PREFIX:-}" ]]; then
  export PATH="$AEGISONE_PATH_PREFIX:$PATH"
fi

readonly DEFAULT_REPOSITORY="https://github.com/anuragbiswas8817-beep/Aegis-One"

ACTION=""
CLONE_DIR=""
WORK_DIR=""
WORK_DIR_OWNED=0
SOURCE_DIR="${AEGISONE_SOURCE_DIR:-}"
PHP_BIN="${AEGISONE_PHP_BIN:-}"
COMPOSER_BIN="${AEGISONE_COMPOSER_BIN:-}"
DB_CLIENT=""
WEB_USER="${AEGISONE_WEB_USER:-}"
WEB_GROUP="${AEGISONE_WEB_GROUP:-}"
PHP_SOCKET="${AEGISONE_PHP_SOCKET:-}"
OS_ID="${AEGISONE_OS_ID:-}"
OS_VERSION="${AEGISONE_OS_VERSION:-}"
OS_MAJOR=""
OS_CODENAME="${AEGISONE_OS_CODENAME:-}"
GO_ARCH=""
NODE_ARCH=""

AEGISONE_REPOSITORY="${AEGISONE_REPOSITORY:-$DEFAULT_REPOSITORY}"
AEGISONE_GITHUB_REPOSITORY="${AEGISONE_GITHUB_REPOSITORY:-$AEGISONE_REPOSITORY}"
AEGISONE_GITHUB_REPOSITORY="${AEGISONE_GITHUB_REPOSITORY%/}"
AEGISONE_GITHUB_REPOSITORY="${AEGISONE_GITHUB_REPOSITORY%.git}"
AEGISONE_REF="${AEGISONE_REF:-${GITHUB_SOURCE:-main}}"
AEGISONE_DRY_RUN="${AEGISONE_DRY_RUN:-0}"
AEGISONE_INSTALL_DEPS="${AEGISONE_INSTALL_DEPS:-1}"
AEGISONE_NONINTERACTIVE="${AEGISONE_NONINTERACTIVE:-0}"
AEGISONE_ASSUME_YES="${AEGISONE_ASSUME_YES:-0}"
AEGISONE_ALLOW_NON_ROOT="${AEGISONE_ALLOW_NON_ROOT:-0}"
AEGISONE_KEEP_SOURCE="${AEGISONE_KEEP_SOURCE:-0}"
AEGISONE_SKIP_SERVICES="${AEGISONE_SKIP_SERVICES:-0}"
AEGISONE_SKIP_DATABASE="${AEGISONE_SKIP_DATABASE:-0}"
AEGISONE_MANAGE_DATABASE="${AEGISONE_MANAGE_DATABASE:-1}"
AEGISONE_SKIP_ARTISAN="${AEGISONE_SKIP_ARTISAN:-0}"
AEGISONE_SKIP_HEALTH_CHECK="${AEGISONE_SKIP_HEALTH_CHECK:-0}"
AEGISONE_FORCE_INSTALL="${AEGISONE_FORCE_INSTALL:-0}"
AEGISONE_SSL="${AEGISONE_SSL:-false}"
AEGISONE_SETTINGS_UI="${AEGISONE_SETTINGS_UI:-true}"
AEGISONE_TELEMETRY="${AEGISONE_TELEMETRY:-false}"
AEGISONE_CREATE_ADMIN="${AEGISONE_CREATE_ADMIN:-true}"
AEGISONE_ALLOW_UNCONFIGURED_WINGS="${AEGISONE_ALLOW_UNCONFIGURED_WINGS:-0}"
# Tracks whether the Wings phase was requested. A declined combined install
# leaves this at 0 so the final summary does not claim Wings was installed.
WINGS_INSTALL_CONFIRMED=0
AEGISONE_REMOVE_WINGS_CONFIG="${AEGISONE_REMOVE_WINGS_CONFIG:-0}"

PANEL_PATH="${AEGISONE_PANEL_PATH:-${PANEL_PATH:-/var/www/aegisone}}"
WINGS_CONFIG_DIR="${AEGISONE_WINGS_CONFIG_DIR:-/etc/aegisone}"
WINGS_DATA_DIR="${AEGISONE_WINGS_DATA_DIR:-/var/lib/aegisone}"
WINGS_TMP_DIR="${AEGISONE_WINGS_TMP_DIR:-/tmp/aegisone}"
WINGS_BIN="${AEGISONE_WINGS_BIN:-/usr/local/bin/wings}"
SYSTEMD_DIR="${AEGISONE_SYSTEMD_DIR:-/etc/systemd/system}"
NGINX_AVAILABLE_DIR="${AEGISONE_NGINX_AVAILABLE_DIR:-}"
NGINX_ENABLED_DIR="${AEGISONE_NGINX_ENABLED_DIR:-}"
NGINX_CONFIG="${AEGISONE_NGINX_CONFIG:-}"

FQDN_EXPLICIT=0
if [[ -n "${FQDN:-}${AEGISONE_FQDN:-}" ]]; then FQDN_EXPLICIT=1; fi
FQDN="${FQDN:-${AEGISONE_FQDN:-localhost}}"
PANEL_URL="${PANEL_URL:-${AEGISONE_PANEL_URL:-}}"
PANEL_TIMEZONE="${PANEL_TIMEZONE:-UTC}"
PANEL_ADMIN_EMAIL="${PANEL_ADMIN_EMAIL:-admin@example.com}"
PANEL_ADMIN_USERNAME="${PANEL_ADMIN_USERNAME:-admin}"
PANEL_ADMIN_FIRSTNAME="${PANEL_ADMIN_FIRSTNAME:-Admin}"
PANEL_ADMIN_LASTNAME="${PANEL_ADMIN_LASTNAME:-User}"
PANEL_ADMIN_PASSWORD="${PANEL_ADMIN_PASSWORD:-}"
MYSQL_DB="${MYSQL_DB:-panel}"
MYSQL_USER="${MYSQL_USER:-aegisone}"
MYSQL_PASSWORD="${MYSQL_PASSWORD:-}"
MYSQL_HOST="${MYSQL_HOST:-${AEGISONE_DB_HOST:-127.0.0.1}}"
MYSQL_PORT="${MYSQL_PORT:-3306}"
MYSQL_USER_HOST="${MYSQL_USER_HOST:-127.0.0.1}"
MYSQL_ROOT_HOST="${MYSQL_ROOT_HOST:-}"
MYSQL_ROOT_PORT="${MYSQL_ROOT_PORT:-3306}"
MYSQL_ROOT_PASSWORD="${MYSQL_ROOT_PASSWORD:-}"
REDIS_HOST="${REDIS_HOST:-127.0.0.1}"
REDIS_PORT="${REDIS_PORT:-6379}"
REDIS_PASSWORD="${REDIS_PASSWORD:-}"
AEGISONE_MANAGE_REDIS="${AEGISONE_MANAGE_REDIS:-}"
if [[ -z "$AEGISONE_MANAGE_REDIS" ]]; then
  case "$REDIS_HOST" in
    localhost|127.0.0.1|::1) AEGISONE_MANAGE_REDIS=1 ;;
    *) AEGISONE_MANAGE_REDIS=0 ;;
  esac
fi

WINGS_PANEL_URL="${WINGS_PANEL_URL:-}"
WINGS_API_TOKEN="${WINGS_API_TOKEN:-${WINGS_PANEL_TOKEN:-${WINGS_TOKEN:-}}}"
WINGS_NODE_ID="${WINGS_NODE_ID:-}"
WINGS_OVERRIDE_CONFIG="${WINGS_OVERRIDE_CONFIG:-false}"
WINGS_CONFIG_PREPARED=0

LOCAL_LOCATION_SHORT="${LOCAL_LOCATION_SHORT:-local}"
LOCAL_LOCATION_LONG="${LOCAL_LOCATION_LONG:-Local}"
LOCAL_LOCATION_ID="${LOCAL_LOCATION_ID:-}"
LOCAL_NODE_NAME="${LOCAL_NODE_NAME:-local}"
LOCAL_NODE_DESCRIPTION="${LOCAL_NODE_DESCRIPTION:-Local node}"
LOCAL_NODE_FQDN_EXPLICIT=0
if [[ -n "${LOCAL_NODE_FQDN:-}" ]]; then LOCAL_NODE_FQDN_EXPLICIT=1; fi
LOCAL_NODE_FQDN="${LOCAL_NODE_FQDN:-$FQDN}"
LOCAL_NODE_SCHEME_EXPLICIT=0
if [[ -n "${LOCAL_NODE_SCHEME:-}" ]]; then LOCAL_NODE_SCHEME_EXPLICIT=1; fi
LOCAL_NODE_SCHEME="${LOCAL_NODE_SCHEME:-http}"
LOCAL_NODE_MEMORY="${LOCAL_NODE_MEMORY:-1024}"
LOCAL_NODE_DISK="${LOCAL_NODE_DISK:-10240}"
LOCAL_NODE_UPLOAD_SIZE="${LOCAL_NODE_UPLOAD_SIZE:-100}"
LOCAL_NODE_PORT_EXPLICIT=0
if [[ -n "${LOCAL_NODE_PORT:-}" ]]; then LOCAL_NODE_PORT_EXPLICIT=1; fi
LOCAL_NODE_PORT="${LOCAL_NODE_PORT:-8080}"
LOCAL_NODE_SFTP_PORT_EXPLICIT=0
if [[ -n "${LOCAL_NODE_SFTP_PORT:-}" ]]; then LOCAL_NODE_SFTP_PORT_EXPLICIT=1; fi
LOCAL_NODE_SFTP_PORT="${LOCAL_NODE_SFTP_PORT:-2022}"
LOCAL_NODE_BASE="${LOCAL_NODE_BASE:-$WINGS_DATA_DIR/volumes}"
LOCAL_NODE_HEALTH_HOST="${LOCAL_NODE_HEALTH_HOST:-127.0.0.1}"
LOCAL_NODE_ALLOW_INSECURE="${LOCAL_NODE_ALLOW_INSECURE:-0}"
LOCAL_NODE_ID=""
LOCAL_NODE_TOKEN=""

AEGISONE_UPDATE_PANEL="${AEGISONE_UPDATE_PANEL:-1}"
AEGISONE_UPDATE_WINGS="${AEGISONE_UPDATE_WINGS:-1}"
AEGISONE_UPDATE_PANEL_RELEASE="${AEGISONE_UPDATE_PANEL_RELEASE:-}"
AEGISONE_UPDATE_WINGS_RELEASE="${AEGISONE_UPDATE_WINGS_RELEASE:-}"
AEGISONE_UPDATE_ALLOW_DEV="${AEGISONE_UPDATE_ALLOW_DEV:-1}"
AEGISONE_RELEASES_URL="${AEGISONE_RELEASES_URL:-}"
AEGISONE_PANEL_RELEASE_BASE="${AEGISONE_PANEL_RELEASE_BASE:-$AEGISONE_GITHUB_REPOSITORY/releases/download}"
AEGISONE_WINGS_RELEASE_BASE="${AEGISONE_WINGS_RELEASE_BASE:-$AEGISONE_GITHUB_REPOSITORY/releases/download}"
RELEASE_PANEL_VERSION=""
RELEASE_WINGS_VERSION=""
RELEASE_PANEL_TAG=""
RELEASE_WINGS_TAG=""
UPDATE_WINGS_CANDIDATE=""

log() {
  printf '[aegisone] %s\n' "$*"
}

warn() {
  printf '[aegisone] WARNING: %s\n' "$*" >&2
}

die() {
  printf '[aegisone] ERROR: %s\n' "$*" >&2
  exit 1
}

is_true() {
  case "${1:-}" in
    1|true|True|TRUE|yes|Yes|YES|on|On|ON) return 0 ;;
    *) return 1 ;;
  esac
}

usage() {
  cat <<'EOF'
AegisOne installer

Usage:
  sudo bash installer.sh panel
  sudo bash installer.sh wings
  sudo bash installer.sh all
  sudo bash installer.sh local-node
  sudo bash installer.sh update
  bash installer.sh clone-only [/path/to/checkout]
  sudo bash installer.sh uninstall --yes

Actions may also be selected with --panel, --wings, --all, --local-node,
--update, --clone-only, or --uninstall. With no action, an interactive menu is
shown on a terminal. Combined interactive installs ask for confirmation after
Panel and before Wings. local-node requires an existing Panel; update checks
GitHub releases for Panel and Wings in the configured monorepo.

Important environment variables:
  AEGISONE_REPOSITORY  Git repository URL (default: the Aegis-One repository)
  AEGISONE_GITHUB_REPOSITORY
                       GitHub repository for release metadata and artifacts
                       (default: AEGISONE_REPOSITORY)
  AEGISONE_REF         Branch, tag, or commit to install (default: main)
  AEGISONE_SOURCE_DIR  Use an existing checkout instead of cloning
  AEGISONE_DRY_RUN=1   Print the installation plan without changing anything
  AEGISONE_INSTALL_DEPS=0  Do not install missing system packages
  AEGISONE_NONINTERACTIVE=1  Use defaults without prompts
  AEGISONE_SKIP_SERVICES=1   Write configuration without starting system services
  AEGISONE_MANAGE_DATABASE=0 Use an existing database instead of local MariaDB
  AEGISONE_MANAGE_REDIS=0    Use an existing Redis server instead of a local one
  AEGISONE_ALLOW_NON_ROOT=1  Allow a prefixed, non-root test installation
  AEGISONE_PATH_PREFIX       Prepend a custom toolchain directory to PATH

Panel settings:
  FQDN, PANEL_URL, PANEL_TIMEZONE, PANEL_ADMIN_EMAIL,
  PANEL_ADMIN_USERNAME, PANEL_ADMIN_PASSWORD, MYSQL_DB, MYSQL_USER,
  MYSQL_PASSWORD, MYSQL_HOST, MYSQL_PORT, MYSQL_USER_HOST,
  MYSQL_ROOT_HOST, MYSQL_ROOT_PASSWORD, REDIS_HOST, REDIS_PORT,
  REDIS_PASSWORD, AEGISONE_SSL=true, AEGISONE_HEALTH_URL

Wings settings (all three enable automatic node configuration):
  WINGS_PANEL_URL, WINGS_API_TOKEN, WINGS_NODE_ID
  WINGS_OVERRIDE_CONFIG=1  Replace an existing config after verifying its node
  AEGISONE_ALLOW_UNCONFIGURED_WINGS=1  Install Wings without node credentials

Local node settings (defaults: local location/node, the public Panel hostname
or loopback for a local Panel, HTTP, 1024 MB memory, 10240 MB disk, ports
8080/2022):
  LOCAL_LOCATION_SHORT, LOCAL_LOCATION_LONG, LOCAL_LOCATION_ID
  LOCAL_NODE_NAME, LOCAL_NODE_DESCRIPTION, LOCAL_NODE_FQDN, LOCAL_NODE_SCHEME
  LOCAL_NODE_MEMORY, LOCAL_NODE_DISK, LOCAL_NODE_UPLOAD_SIZE, LOCAL_NODE_BASE
  LOCAL_NODE_PORT, LOCAL_NODE_SFTP_PORT, LOCAL_NODE_HEALTH_HOST
  LOCAL_NODE_ALLOW_INSECURE=1  Allow HTTPS health checks with a self-signed cert
  Existing nodes are reused and their browser address is repaired without
  rotating credentials or changing unspecified connection settings.

Updater settings:
  AEGISONE_UPDATE_PANEL=1, AEGISONE_UPDATE_WINGS=1
  AEGISONE_UPDATE_PANEL_RELEASE, AEGISONE_UPDATE_WINGS_RELEASE
  AEGISONE_UPDATE_ALLOW_DEV=0  Skip automatic updates of canary/development builds
  AEGISONE_UPDATE_PANEL_SHA256, AEGISONE_UPDATE_WINGS_SHA256
                             Optional SHA-256 checks for release artifacts
  AEGISONE_RELEASES_URL  Optional combined release-manifest override
                         (default: GitHub Releases API for the monorepo)

Updater flags:
  --panel-only, --wings-only
  --panel-release=VERSION, --wings-release=VERSION
  --releases-url=URL

Paths can be overridden with AEGISONE_PANEL_PATH, AEGISONE_WINGS_CONFIG_DIR,
AEGISONE_WINGS_BIN, AEGISONE_SYSTEMD_DIR, AEGISONE_NGINX_CONFIG,
AEGISONE_NGINX_AVAILABLE_DIR, and AEGISONE_NGINX_ENABLED_DIR.
EOF
}

select_action() {
  [[ -z "$ACTION" ]] || die "Only one action may be selected."
  ACTION="$1"
}

parse_args() {
  while (($#)); do
    case "$1" in
      panel|wings|all|uninstall|clone-only|local-node|update)
        select_action "$1"
        shift
        ;;
      --panel) select_action panel; shift ;;
      --wings) select_action wings; shift ;;
      --all) select_action all; shift ;;
      --local-node) select_action local-node; shift ;;
      --update|--update-all) select_action update; shift ;;
      --panel-only) AEGISONE_UPDATE_PANEL=1; AEGISONE_UPDATE_WINGS=0; shift ;;
      --wings-only) AEGISONE_UPDATE_PANEL=0; AEGISONE_UPDATE_WINGS=1; shift ;;
      --panel-release)
        (($# >= 2)) || die "--panel-release requires a version."
        [[ -n "$2" ]] || die "--panel-release requires a version."
        AEGISONE_UPDATE_PANEL_RELEASE="$2"; shift 2 ;;
      --panel-release=*)
        AEGISONE_UPDATE_PANEL_RELEASE="${1#*=}"
        [[ -n "$AEGISONE_UPDATE_PANEL_RELEASE" ]] || die "--panel-release requires a version."
        shift ;;
      --wings-release)
        (($# >= 2)) || die "--wings-release requires a version."
        [[ -n "$2" ]] || die "--wings-release requires a version."
        AEGISONE_UPDATE_WINGS_RELEASE="$2"; shift 2 ;;
      --wings-release=*)
        AEGISONE_UPDATE_WINGS_RELEASE="${1#*=}"
        [[ -n "$AEGISONE_UPDATE_WINGS_RELEASE" ]] || die "--wings-release requires a version."
        shift ;;
      --releases-url)
        (($# >= 2)) || die "--releases-url requires a URL."
        [[ -n "$2" ]] || die "--releases-url requires a URL."
        AEGISONE_RELEASES_URL="$2"; shift 2 ;;
      --releases-url=*)
        AEGISONE_RELEASES_URL="${1#*=}"
        [[ -n "$AEGISONE_RELEASES_URL" ]] || die "--releases-url requires a URL."
        shift ;;
      --uninstall) select_action uninstall; shift ;;
      --clone-only) select_action clone-only; shift ;;
      --dry-run) AEGISONE_DRY_RUN=1; shift ;;
      --no-deps) AEGISONE_INSTALL_DEPS=0; shift ;;
      --yes) AEGISONE_ASSUME_YES=1; AEGISONE_NONINTERACTIVE=1; shift ;;
      --noninteractive) AEGISONE_NONINTERACTIVE=1; shift ;;
      --skip-services) AEGISONE_SKIP_SERVICES=1; shift ;;
      --help|-h) usage; exit 0 ;;
      --clone-dir)
        (($# >= 2)) || die "--clone-dir requires a directory."
        CLONE_DIR="$2"
        shift 2
        ;;
      --clone-dir=*) CLONE_DIR="${1#*=}"; shift ;;
      --) shift; break ;;
      *)
        [[ "$1" != -* ]] || die "Unknown argument: $1 (use --help for usage)."
        if [[ -z "$ACTION" ]]; then
          ACTION="$1"
        elif [[ "$ACTION" == "clone-only" && -z "$CLONE_DIR" ]]; then
          CLONE_DIR="$1"
        else
          die "Unexpected argument: $1"
        fi
        shift
        ;;
    esac
  done

  while (($#)); do
    [[ "$1" != -* ]] || die "Unknown argument: $1 (use --help for usage)."
    if [[ -z "$ACTION" ]]; then
      ACTION="$1"
    elif [[ "$ACTION" == "clone-only" && -z "$CLONE_DIR" ]]; then
      CLONE_DIR="$1"
    else
      die "Unexpected argument: $1"
    fi
    shift
  done

  if [[ -z "$ACTION" ]]; then
    if is_true "$AEGISONE_DRY_RUN"; then
      ACTION="all"
    elif [[ -t 0 && -t 1 ]]; then
      printf 'Select an installation action:\n  1) Panel\n  2) Wings\n  3) Panel and Wings\n  4) Clone only\n  5) Uninstall Panel & Wings\n  6) Initialize local node\n  7) Panel and Wings Updater\n'
      read -r -p 'Action [1]: ' ACTION
      ACTION="${ACTION:-1}"
      case "$ACTION" in
        1|panel) ACTION="panel" ;;
        2|wings) ACTION="wings" ;;
        3|all) ACTION="all" ;;
        4|clone-only) ACTION="clone-only" ;;
        5|uninstall) ACTION="uninstall" ;;
        6|local-node) ACTION="local-node" ;;
        7|update|update-all) ACTION="update" ;;
        *) die "Invalid menu selection: $ACTION" ;;
      esac
    else
      usage >&2
      die "An action is required when input is not a terminal."
    fi
  fi

  case "$ACTION" in
    panel|wings|all|uninstall|clone-only|local-node|update) ;;
    *) die "Unknown action: $ACTION" ;;
  esac
}

cleanup() {
  local status=$?
  trap - EXIT
  if [[ "$WORK_DIR_OWNED" == 1 && -n "$WORK_DIR" && "$ACTION" != "clone-only" ]] && ! is_true "$AEGISONE_KEEP_SOURCE"; then
    rm -rf -- "$WORK_DIR"
  fi
  exit "$status"
}
trap cleanup EXIT

make_work_dir() {
  [[ -z "$WORK_DIR" ]] || return 0
  if [[ -n "${AEGISONE_WORK_DIR:-}" ]]; then
    WORK_DIR="$AEGISONE_WORK_DIR"
    [[ "$WORK_DIR" == /* && "$WORK_DIR" != "/" ]] || die "AEGISONE_WORK_DIR must be a non-root absolute path."
    mkdir -p -- "$WORK_DIR"
  else
    WORK_DIR="$(mktemp -d "${TMPDIR:-/tmp}/aegisone-install.XXXXXX")"
    WORK_DIR_OWNED=1
  fi
}

require_command() {
  command -v "$1" >/dev/null 2>&1 || die "Required command not found: $1"
}

require_root() {
  if [[ "$EUID" -ne 0 ]] && ! is_true "$AEGISONE_ALLOW_NON_ROOT"; then
    die "Run this action with sudo, or use AEGISONE_ALLOW_NON_ROOT=1 for a prefixed installation."
  fi
}

detect_system() {
  if [[ -z "$OS_ID" || -z "$OS_VERSION" ]]; then
    if [[ -r /etc/os-release ]]; then
      # os-release is the standard system identification file.
      . /etc/os-release
      OS_ID="${OS_ID:-${ID:-}}"
      OS_VERSION="${OS_VERSION:-${VERSION_ID:-}}"
      OS_CODENAME="${OS_CODENAME:-${VERSION_CODENAME:-${UBUNTU_CODENAME:-}}}"
    elif command -v lsb_release >/dev/null 2>&1; then
      OS_ID="$(lsb_release -si | tr '[:upper:]' '[:lower:]')"
      OS_VERSION="$(lsb_release -sr)"
      OS_CODENAME="$(lsb_release -sc)"
    else
      die "Unable to identify the operating system; set AEGISONE_OS_ID and AEGISONE_OS_VERSION."
    fi
  fi
  OS_ID="${OS_ID,,}"
  OS_MAJOR="${OS_VERSION%%.*}"
  case "$OS_ID" in
    ubuntu|debian|rocky|almalinux|centos|fedora) ;;
    *) die "Unsupported operating system: ${OS_ID:-unknown}. Supported systems are Ubuntu, Debian, Rocky, AlmaLinux, CentOS, and Fedora." ;;
  esac

  case "$(uname -m)" in
    x86_64|amd64) GO_ARCH="amd64"; NODE_ARCH="x64" ;;
    aarch64|arm64) GO_ARCH="arm64"; NODE_ARCH="arm64" ;;
    *) die "Only 64-bit x86 and ARM systems are supported." ;;
  esac
}

validate_install_path() {
  local name="$1"
  local value="$2"
  [[ -n "$value" && "$value" == /* && "$value" != "/" ]] || die "$name must be a non-root absolute path."
  [[ "$value" != *$'\n'* && "$value" != *$'\r'* ]] || die "$name contains a newline."
  [[ ! -L "$value" ]] || die "$name must not be a symbolic link."
}

wings_needs_configuration() {
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]] && ! is_true "$WINGS_OVERRIDE_CONFIG"; then
    return 1
  fi
  return 0
}

validate_install_paths() {
  local path_name=""
  local path_value=""
  for path_name in PANEL_PATH WINGS_CONFIG_DIR WINGS_DATA_DIR WINGS_TMP_DIR WINGS_BIN SYSTEMD_DIR; do
    path_value="${!path_name}"
    validate_install_path "$path_name" "$path_value"
  done
  for path_name in NGINX_CONFIG NGINX_AVAILABLE_DIR NGINX_ENABLED_DIR; do
    path_value="${!path_name}"
    if [[ -n "$path_value" ]]; then validate_install_path "$path_name" "$path_value"; fi
  done
}

validate_panel_settings() {
  FQDN="${FQDN%.}"
  [[ "$FQDN" =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$ ]] || die "FQDN must be a hostname or IPv4 address."
  [[ "$FQDN" != *..* ]] || die "FQDN contains an empty DNS label."
  [[ "$PANEL_ADMIN_EMAIL" =~ ^[^[:space:]@]+@[^[:space:]@]+\.[^[:space:]@]+$ ]] || die "PANEL_ADMIN_EMAIL must be a valid email address."
  [[ "${PANEL_ADMIN_EMAIL%%@*}" != -* ]] || die "PANEL_ADMIN_EMAIL local part cannot start with a dash."
  [[ "$PANEL_ADMIN_USERNAME" =~ ^[A-Za-z0-9][A-Za-z0-9_.-]*[A-Za-z0-9]$ ]] || die "PANEL_ADMIN_USERNAME must start and end with a letter or number and contain at least two characters."
  [[ -n "$PANEL_ADMIN_FIRSTNAME" && -n "$PANEL_ADMIN_LASTNAME" ]] || die "Administrator first and last names cannot be empty."
  [[ "$PANEL_ADMIN_FIRSTNAME" != *$'\n'* && "$PANEL_ADMIN_LASTNAME" != *$'\n'* ]] || die "Administrator names cannot contain newlines."
  if is_true "$AEGISONE_CREATE_ADMIN" && [[ -n "$PANEL_ADMIN_PASSWORD" && ${#PANEL_ADMIN_PASSWORD} -lt 8 ]]; then
    die "PANEL_ADMIN_PASSWORD must contain at least 8 characters."
  fi
  [[ "$MYSQL_DB" =~ ^[A-Za-z0-9_]+$ ]] || die "MYSQL_DB may contain only letters, numbers, and underscores."
  [[ "$MYSQL_USER" =~ ^[A-Za-z0-9_]+$ ]] || die "MYSQL_USER may contain only letters, numbers, and underscores."
  [[ "$MYSQL_HOST" != *$'\n'* && "$MYSQL_HOST" != *$'\r'* ]] || die "MYSQL_HOST contains a newline."
  [[ "$MYSQL_PORT" =~ ^[0-9]+$ ]] && ((10#$MYSQL_PORT >= 1 && 10#$MYSQL_PORT <= 65535)) || die "MYSQL_PORT must be between 1 and 65535."
  [[ "$MYSQL_ROOT_PORT" =~ ^[0-9]+$ ]] && ((10#$MYSQL_ROOT_PORT >= 1 && 10#$MYSQL_ROOT_PORT <= 65535)) || die "MYSQL_ROOT_PORT must be between 1 and 65535."
  [[ -n "$MYSQL_USER_HOST" && "$MYSQL_USER_HOST" != *$'\n'* && "$MYSQL_USER_HOST" != *$'\r'* ]] || die "MYSQL_USER_HOST is empty or contains a newline."
  [[ "$MYSQL_PASSWORD" != *$'\n'* && "$MYSQL_PASSWORD" != *$'\r'* ]] || die "MYSQL_PASSWORD contains a newline."
  [[ "$REDIS_HOST" != *$'\n'* && "$REDIS_HOST" != *$'\r'* ]] || die "REDIS_HOST contains a newline."
  [[ "$REDIS_PORT" =~ ^[0-9]+$ ]] && ((10#$REDIS_PORT >= 1 && 10#$REDIS_PORT <= 65535)) || die "REDIS_PORT must be between 1 and 65535."
  [[ "$REDIS_PASSWORD" != *$'\n'* && "$REDIS_PASSWORD" != *$'\r'* ]] || die "REDIS_PASSWORD contains a newline."
  if is_true "$AEGISONE_SKIP_DATABASE" && [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then
    die "AEGISONE_SKIP_DATABASE cannot produce a working Panel installation. Use AEGISONE_MANAGE_DATABASE=0 with an existing database instead."
  fi
  if ! is_true "$AEGISONE_MANAGE_DATABASE" && ! is_true "$AEGISONE_SKIP_DATABASE" && [[ -z "$MYSQL_PASSWORD" ]]; then
    die "MYSQL_PASSWORD is required when an existing database is used."
  fi
  [[ "$PANEL_ADMIN_PASSWORD" != *$'\n'* && "$PANEL_ADMIN_PASSWORD" != *$'\r'* ]] || die "PANEL_ADMIN_PASSWORD contains a newline."
  if [[ -z "$PANEL_URL" ]]; then
    if is_true "$AEGISONE_SSL"; then PANEL_URL="https://$FQDN"; else PANEL_URL="http://$FQDN"; fi
  fi
  [[ "$PANEL_URL" =~ ^https?://[^[:space:]]+$ ]] || die "PANEL_URL must be an HTTP or HTTPS URL."
  [[ "$PANEL_URL" != *\?* && "$PANEL_URL" != *\#* ]] || die "PANEL_URL must be a base URL without a query or fragment."

  if is_true "$AEGISONE_SSL"; then
    [[ "$FQDN" != "localhost" && "$FQDN" =~ ^[A-Za-z] ]] || die "Let's Encrypt requires a public hostname, not localhost or an IP address."
    [[ "$PANEL_ADMIN_EMAIL" =~ ^[^[:space:]@]+@[^[:space:]@]+\.[^[:space:]@]+$ ]] || die "A valid email is required for Let's Encrypt."
  fi

  if [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then
    if [[ -f "$PANEL_PATH/.env" ]] && ! is_true "$AEGISONE_FORCE_INSTALL"; then
      die "An existing Panel installation was found at $PANEL_PATH. Set AEGISONE_FORCE_INSTALL=1 only if you intend to overwrite it."
    fi
  fi
}

validate_wings_settings() {
  [[ "$ACTION" == "wings" || "$ACTION" == "all" ]] || return 0

  if [[ "$ACTION" == "all" && -z "$WINGS_PANEL_URL" ]]; then WINGS_PANEL_URL="$PANEL_URL"; fi
  if [[ -n "$WINGS_PANEL_URL" ]]; then
    [[ "$WINGS_PANEL_URL" =~ ^https?://[^[:space:]]+$ ]] || die "WINGS_PANEL_URL must be an HTTP or HTTPS URL."
    [[ "$WINGS_PANEL_URL" != *\?* && "$WINGS_PANEL_URL" != *\#* ]] || die "WINGS_PANEL_URL must be a base URL without a query or fragment."
  fi
  [[ "$WINGS_API_TOKEN" != *$'\n'* && "$WINGS_API_TOKEN" != *$'\r'* ]] || die "WINGS_API_TOKEN contains a newline."
  if [[ -n "$WINGS_NODE_ID" ]]; then
    [[ "$WINGS_NODE_ID" =~ ^[1-9][0-9]*$ ]] || die "WINGS_NODE_ID must be a positive integer."
  fi
  if wings_needs_configuration && ! is_true "$AEGISONE_ALLOW_UNCONFIGURED_WINGS"; then
    [[ -n "$WINGS_PANEL_URL" && -n "$WINGS_API_TOKEN" && -n "$WINGS_NODE_ID" ]] || \
      die "A fresh Wings installation requires WINGS_PANEL_URL, WINGS_API_TOKEN, and WINGS_NODE_ID. Supply them, answer the interactive prompts, or explicitly set AEGISONE_ALLOW_UNCONFIGURED_WINGS=1."
  fi
}

validate_settings() {
  local phase="${1:-all}"
  validate_install_paths
  case "$phase" in
    panel)
      if [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then validate_panel_settings; fi
      ;;
    wings)
      if [[ "$ACTION" == "wings" || "$ACTION" == "all" ]]; then validate_wings_settings; fi
      ;;
    all)
      if [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then validate_panel_settings; fi
      if [[ "$ACTION" == "wings" || "$ACTION" == "all" ]]; then validate_wings_settings; fi
      ;;
    *) die "Unknown validation phase: $phase" ;;
  esac
}

generate_password() {
  local length="${1:-32}"
  local value=""
  if command -v openssl >/dev/null 2>&1; then
    value="$(openssl rand -hex 64)"
  else
    value="$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 256 || true)"
  fi
  ((${#value} >= length)) || die "Could not generate a random password."
  printf '%s' "${value:0:length}"
}

prompt_for_settings() {
  if [[ "$ACTION" == "wings" ]] || is_true "$AEGISONE_NONINTERACTIVE" || is_true "$AEGISONE_ASSUME_YES" || [[ ! -t 0 ]]; then
    return 0
  fi

  local answer=""
  read -r -p "Panel hostname or IP [$FQDN]: " answer
  [[ -z "$answer" ]] || FQDN="$answer"
  read -r -p "Database name [$MYSQL_DB]: " answer
  [[ -z "$answer" ]] || MYSQL_DB="$answer"
  read -r -p "Database username [$MYSQL_USER]: " answer
  [[ -z "$answer" ]] || MYSQL_USER="$answer"
  if [[ -z "$MYSQL_PASSWORD" ]]; then MYSQL_PASSWORD="$(generate_password 32)"; fi
  read -r -s -p "Database password (enter to keep the generated value): " answer
  printf '\n'
  [[ -z "$answer" ]] || MYSQL_PASSWORD="$answer"
  read -r -p "Initial administrator email [$PANEL_ADMIN_EMAIL]: " answer
  [[ -z "$answer" ]] || PANEL_ADMIN_EMAIL="$answer"
  if [[ -z "$PANEL_ADMIN_PASSWORD" ]]; then PANEL_ADMIN_PASSWORD="$(generate_password 24)"; fi
  read -r -s -p "Initial administrator password (enter to keep the generated value): " answer
  printf '\n'
  [[ -z "$answer" ]] || PANEL_ADMIN_PASSWORD="$answer"

  if [[ "$FQDN" != "localhost" && "$FQDN" =~ ^[A-Za-z] ]]; then
    read -r -p "Configure Let's Encrypt HTTPS? (y/N): " answer
    if [[ "$answer" =~ ^([Yy]|[Yy][Ee][Ss])$ ]]; then AEGISONE_SSL=true; fi
  fi
  if [[ -z "$PANEL_URL" || "$PANEL_URL" == "http://$FQDN" || "$PANEL_URL" == "https://$FQDN" ]]; then
    if is_true "$AEGISONE_SSL"; then PANEL_URL="https://$FQDN"; else PANEL_URL="http://$FQDN"; fi
  fi
}

prompt_for_wings_settings() {
  if is_true "$AEGISONE_NONINTERACTIVE" || is_true "$AEGISONE_ASSUME_YES" || [[ ! -t 0 ]]; then
    return 0
  fi
  if is_true "$AEGISONE_ALLOW_UNCONFIGURED_WINGS" || ! wings_needs_configuration || \
    [[ "$ACTION" != "wings" && "$ACTION" != "all" ]]; then
    return 0
  fi

  local answer=""
  local default_url="$PANEL_URL"
  if [[ -z "$default_url" ]]; then
    if is_true "$AEGISONE_SSL"; then default_url="https://$FQDN"; else default_url="http://$FQDN"; fi
  fi
  if [[ -z "$WINGS_PANEL_URL" ]]; then
    # Ask for every missing value explicitly. In particular, do not consume a
    # user-supplied URL as the token when a combined installation has a default.
    read -r -p "Wings Panel URL [$default_url]: " answer || answer=""
    if [[ -z "$answer" ]]; then WINGS_PANEL_URL="$default_url"; else WINGS_PANEL_URL="$answer"; fi
  fi
  if [[ -z "$WINGS_API_TOKEN" ]]; then
    read -r -s -p "Wings node API token: " answer || answer=""
    printf '\n'
    [[ -z "$answer" ]] || WINGS_API_TOKEN="$answer"
  fi
  if [[ -z "$WINGS_NODE_ID" ]]; then
    read -r -p "Wings node ID: " answer || answer=""
    [[ -z "$answer" ]] || WINGS_NODE_ID="$answer"
  fi
}

confirm_wings_install() {
  if is_true "$AEGISONE_NONINTERACTIVE" || is_true "$AEGISONE_ASSUME_YES" || [[ ! -t 0 ]]; then
    return 0
  fi

  local answer=""
  read -r -p "Panel installed. Install Wings now? (y/N): " answer || answer=""
  case "$answer" in
    y|Y|yes|Yes|YES) return 0 ;;
    *) log "Wings installation skipped."; return 1 ;;
  esac
}

validate_source() {
  local root="$1"
  [[ -f "$root/panel/composer.json" && -f "$root/panel/composer.lock" ]] || die "The cloned repository does not contain a complete Panel directory."
  [[ -f "$root/panel/package.json" && -f "$root/panel/package-lock.json" ]] || die "The cloned repository does not contain the Panel frontend lockfiles."
  [[ -f "$root/wings/go.mod" && -f "$root/wings/wings.go" ]] || die "The cloned repository does not contain a complete Wings directory."
}

validate_source_identity() {
  local root="$1"
  # Do not silently install a different product when a repository ref has not
  # received the rename. These checks need no JSON or Go parser dependencies.
  grep -Eq '"name"[[:space:]]*:[[:space:]]*"aegisone/panel"' "$root/panel/composer.json" || \
    die "The source at $root is not an AegisOne Panel checkout (expected composer name aegisone/panel). Publish the renamed source or set AEGISONE_SOURCE_DIR to a renamed checkout."
  grep -Eq '^module[[:space:]]+github\.com/aegisone/wings([[:space:]]|$)' "$root/wings/go.mod" || \
    die "The source at $root is not an AegisOne Wings checkout (expected module github.com/aegisone/wings). Publish the renamed source or set AEGISONE_SOURCE_DIR to a renamed checkout."
}

clone_repository() {
  local destination="$1"
  [[ -n "$destination" && "$destination" != "/" ]] || die "Invalid clone destination."
  [[ "$AEGISONE_REF" != -* && -n "$AEGISONE_REF" ]] || die "AEGISONE_REF is empty or looks like a Git option."
  if [[ -e "$destination" || -L "$destination" ]]; then
    die "Clone destination already exists: $destination"
  fi
  require_command git
  log "Cloning $AEGISONE_REPOSITORY (ref: $AEGISONE_REF)"

  if [[ "$AEGISONE_REF" =~ ^[0-9a-fA-F]{7,40}$ ]]; then
    git clone --no-checkout -- "$AEGISONE_REPOSITORY" "$destination"
    if ! git -C "$destination" checkout --detach "$AEGISONE_REF" -- 2>/dev/null; then
      git -C "$destination" fetch --depth 1 origin "$AEGISONE_REF"
      git -C "$destination" checkout --detach FETCH_HEAD --
    fi
  else
    git clone --depth 1 --branch "$AEGISONE_REF" -- "$AEGISONE_REPOSITORY" "$destination"
  fi
  validate_source "$destination"
}

prepare_source() {
  if [[ "$ACTION" == "clone-only" ]]; then
    CLONE_DIR="${CLONE_DIR:-$PWD/aegisone}"
    clone_repository "$CLONE_DIR"
    log "Source checkout is ready at $CLONE_DIR"
    return 0
  fi

  if [[ -n "$SOURCE_DIR" ]]; then
    SOURCE_DIR="$(cd -- "$SOURCE_DIR" && pwd)"
    validate_source "$SOURCE_DIR"
    validate_source_identity "$SOURCE_DIR"
    log "Using existing source checkout at $SOURCE_DIR"
    return 0
  fi

  make_work_dir
  SOURCE_DIR="$WORK_DIR/source"
  clone_repository "$SOURCE_DIR"
  validate_source_identity "$SOURCE_DIR"
}

package_install() {
  if ! is_true "$AEGISONE_INSTALL_DEPS"; then
    die "A required package is missing and AEGISONE_INSTALL_DEPS=0. Install it manually or enable dependency installation."
  fi
  require_root
  case "$OS_ID" in
    ubuntu|debian)
      export DEBIAN_FRONTEND=noninteractive
      apt-get update
      apt-get install -y "$@"
      ;;
    rocky|almalinux|centos|fedora)
      if command -v dnf >/dev/null 2>&1; then
        dnf install -y "$@"
      elif command -v yum >/dev/null 2>&1; then
        yum install -y "$@"
      else
        die "No supported package manager was found."
      fi
      ;;
  esac
}

install_base_packages() {
  is_true "$AEGISONE_INSTALL_DEPS" || return 0
  case "$OS_ID" in
    ubuntu|debian)
      package_install git curl ca-certificates tar unzip gnupg lsb-release software-properties-common
      ;;
    *)
      package_install git curl ca-certificates tar unzip gnupg2
      ;;
  esac
}

php_version_supported() {
  local version="$1"
  local major="${version%%.*}"
  local rest="${version#*.}"
  local minor="${rest%%.*}"
  [[ "$major" =~ ^[0-9]+$ && "$minor" =~ ^[0-9]+$ ]] || return 1
  ((major > 8 || (major == 8 && minor >= 3)))
}

find_php() {
  local candidate=""
  if [[ -n "$PHP_BIN" ]]; then
    [[ -x "$PHP_BIN" ]] || die "AEGISONE_PHP_BIN is not executable: $PHP_BIN"
    return 0
  fi
  for candidate in php8.3 php8.4 php; do
    if command -v "$candidate" >/dev/null 2>&1; then
      PHP_BIN="$(command -v "$candidate")"
      return 0
    fi
  done
  return 1
}

php_usable() {
  find_php || return 1
  local version=""
  version="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null)" || return 1
  php_version_supported "$version" || return 1
  local extension=""
  local modules=""
  modules="$($PHP_BIN -m 2>/dev/null)" || return 1
  for extension in intl mbstring pdo_mysql posix zip; do
    grep -qi "^${extension}$" <<<"$modules" || return 1
  done
}

setup_php_repository() {
  is_true "$AEGISONE_INSTALL_DEPS" || return 0
  case "$OS_ID" in
    ubuntu)
      if [[ "$OS_MAJOR" != "26" ]]; then
        add-apt-repository -y ppa:ondrej/php
      else
        install_sury_repository
      fi
      ;;
    debian) install_sury_repository ;;
    rocky|almalinux|centos|fedora)
      if [[ "$OS_MAJOR" == "8" || "$OS_MAJOR" == "9" ]]; then
        package_install epel-release
        package_install "https://rpms.remirepo.net/enterprise/remi-release-$OS_MAJOR.rpm"
        if command -v dnf >/dev/null 2>&1; then dnf module enable -y php:remi-8.3; fi
      fi
      ;;
  esac
}

install_sury_repository() {
  make_work_dir
  mkdir -p /etc/apt/keyrings
  curl -fsSL https://packages.sury.org/php/apt.gpg -o "$WORK_DIR/sury.gpg"
  gpg --dearmor --yes -o /etc/apt/keyrings/sury.gpg "$WORK_DIR/sury.gpg"
  printf 'deb [signed-by=/etc/apt/keyrings/sury.gpg] https://packages.sury.org/php/ %s main\n' "$OS_CODENAME" > /etc/apt/sources.list.d/sury-php.list
  apt-get update
}

install_php_packages() {
  case "$OS_ID" in
    ubuntu|debian)
      package_install php8.3 php8.3-cli php8.3-common php8.3-gd php8.3-mysql php8.3-mbstring php8.3-bcmath php8.3-xml php8.3-fpm php8.3-curl php8.3-zip php8.3-intl
      ;;
    *)
      package_install php php-cli php-fpm php-common php-mysqlnd php-gd php-mbstring php-bcmath php-xml php-zip php-intl php-opcache
      ;;
  esac
}

ensure_php() {
  if php_usable; then return 0; fi
  if ! is_true "$AEGISONE_INSTALL_DEPS"; then
    die "PHP 8.3 or newer with intl, mbstring, pdo_mysql, posix, and zip is required."
  fi
  log "Installing PHP and the Panel extensions"
  install_base_packages
  setup_php_repository
  install_php_packages
  PHP_BIN=""
  php_usable || die "PHP was installed but the required version or extensions are still unavailable."
}

php_fpm_available() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  find_php || return 1
  local version=""
  version="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null)" || return 1
  if [[ "$OS_ID" == "ubuntu" || "$OS_ID" == "debian" ]]; then
    command -v "php-fpm$version" >/dev/null 2>&1 && return 0
    command -v php-fpm >/dev/null 2>&1 && return 0
    [[ -S "/run/php/php$version-fpm.sock" ]] && return 0
  else
    command -v php-fpm >/dev/null 2>&1 && return 0
    [[ -S /run/php-fpm/www.sock || -S /var/run/php-fpm/www.sock ]] && return 0
  fi
  return 1
}

ensure_php_fpm() {
  php_fpm_available && return 0
  is_true "$AEGISONE_INSTALL_DEPS" || die "PHP-FPM is required to serve the Panel with nginx."
  local version=""
  version="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null)"
  setup_php_repository
  case "$OS_ID" in
    ubuntu|debian) package_install "php$version-fpm" ;;
    *) package_install php-fpm ;;
  esac
  php_fpm_available || die "PHP-FPM was installed but could not be found."
}

node_version_supported() {
  command -v node >/dev/null 2>&1 || return 1
  node -e 'const [a,b]=process.versions.node.split(".").map(Number); process.exit(a > 22 || (a === 22 && b >= 12) ? 0 : 1)' >/dev/null 2>&1
}

checksum_file() {
  if command -v sha256sum >/dev/null 2>&1; then
    sha256sum "$1" | awk '{print $1}'
  elif command -v shasum >/dev/null 2>&1; then
    shasum -a 256 "$1" | awk '{print $1}'
  else
    die "sha256sum or shasum is required to verify a toolchain download."
  fi
}

install_node() {
  make_work_dir
  local version="${AEGISONE_NODE_VERSION:-22.12.0}"
  local file="node-v$version-linux-$NODE_ARCH.tar.gz"
  local base="https://nodejs.org/dist/v$version"
  log "Installing Node.js $version"
  curl -fsSL "$base/$file" -o "$WORK_DIR/$file"
  curl -fsSL "$base/SHASUMS256.txt" -o "$WORK_DIR/node-SHASUMS256.txt"
  local expected=""
  expected="$(awk -v file="$file" '$2 == file {print $1; exit}' "$WORK_DIR/node-SHASUMS256.txt")"
  [[ "$expected" =~ ^[0-9a-fA-F]{64}$ ]] || die "Could not find the Node.js checksum for $file."
  [[ "$(checksum_file "$WORK_DIR/$file")" == "$expected" ]] || die "Node.js checksum verification failed."
  rm -rf /opt/aegisone-node
  mkdir -p /opt/aegisone-node
  tar -xzf "$WORK_DIR/$file" -C /opt/aegisone-node --strip-components=1
  export PATH="/opt/aegisone-node/bin:$PATH"
}

ensure_node() {
  if node_version_supported && command -v npm >/dev/null 2>&1; then return 0; fi
  is_true "$AEGISONE_INSTALL_DEPS" || die "Node.js 22.12 or newer with npm is required to build the Panel."
  install_base_packages
  install_node
  node_version_supported && command -v npm >/dev/null 2>&1 || die "The installed Node.js version or npm is not usable."
}

ensure_composer() {
  if [[ -n "$COMPOSER_BIN" ]]; then
    [[ -x "$COMPOSER_BIN" ]] || die "AEGISONE_COMPOSER_BIN is not executable: $COMPOSER_BIN"
    return 0
  fi
  if command -v composer >/dev/null 2>&1; then
    COMPOSER_BIN="$(command -v composer)"
    return 0
  fi
  is_true "$AEGISONE_INSTALL_DEPS" || die "Composer is required to install the Panel PHP dependencies."
  make_work_dir
  log "Installing Composer"
  curl -fsSL https://getcomposer.org/installer -o "$WORK_DIR/composer-setup.php"
  curl -fsSL https://composer.github.io/installer.sig -o "$WORK_DIR/composer-setup.sig"
  local expected=""
  expected="$(tr -d '[:space:]' < "$WORK_DIR/composer-setup.sig")"
  local actual=""
  actual="$($PHP_BIN -r 'echo hash_file("sha384", $argv[1]);' "$WORK_DIR/composer-setup.php")"
  [[ "$actual" == "$expected" ]] || die "Composer installer signature verification failed."
  mkdir -p /usr/local/bin
  $PHP_BIN "$WORK_DIR/composer-setup.php" --install-dir=/usr/local/bin --filename=composer
  COMPOSER_BIN=/usr/local/bin/composer
}

prepare_panel_dependencies() {
  install_base_packages
  ensure_php
  ensure_php_fpm
  if is_true "$AEGISONE_INSTALL_DEPS"; then
    case "$OS_ID" in
      ubuntu|debian)
        package_install nginx cron unzip mariadb-client redis-tools
        if is_true "$AEGISONE_MANAGE_DATABASE"; then package_install mariadb-server; fi
        if is_true "$AEGISONE_MANAGE_REDIS"; then package_install redis-server; fi
        ;;
      *)
        package_install nginx mariadb unzip
        if is_true "$AEGISONE_MANAGE_DATABASE"; then package_install mariadb-server; fi
        if ! package_install redis; then package_install valkey; fi
        ;;
    esac
    if is_true "$AEGISONE_SSL"; then
      package_install certbot python3-certbot-nginx
    fi
  fi
  ensure_node
  ensure_composer
}

setup_docker_repository() {
  is_true "$AEGISONE_INSTALL_DEPS" || return 0
  case "$OS_ID" in
    ubuntu|debian)
      make_work_dir
      mkdir -p /etc/apt/keyrings
      curl -fsSL "https://download.docker.com/linux/$OS_ID/gpg" -o "$WORK_DIR/docker.gpg"
      gpg --dearmor --yes -o /etc/apt/keyrings/docker.gpg "$WORK_DIR/docker.gpg"
      local codename="$OS_CODENAME"
      [[ -n "$codename" ]] || codename="$(lsb_release -sc)"
      printf 'deb [arch=%s signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/%s %s stable\n' "$(dpkg --print-architecture)" "$OS_ID" "$codename" > /etc/apt/sources.list.d/docker.list
      ;;
    rocky|almalinux|centos|fedora)
      package_install dnf-plugins-core
      if [[ "$OS_MAJOR" == "10" ]]; then
        dnf config-manager --add-repo=https://download.docker.com/linux/rhel/docker-ce.repo
      else
        dnf config-manager --add-repo=https://download.docker.com/linux/centos/docker-ce.repo
      fi
      ;;
  esac
}

go_version_supported() {
  command -v go >/dev/null 2>&1 || return 1
  local version=""
  version="$(go version | awk '{print $3}' | sed 's/^go//')"
  local major="${version%%.*}"
  local rest="${version#*.}"
  local minor="${rest%%.*}"
  [[ "$major" =~ ^[0-9]+$ && "$minor" =~ ^[0-9]+$ ]] || return 1
  ((major > 1 || (major == 1 && minor >= 21)))
}

install_go() {
  make_work_dir
  local version="${AEGISONE_GO_VERSION:-}"
  if [[ -z "$version" && -f "$SOURCE_DIR/wings/go.mod" ]]; then
    version="$(awk '$1 == "toolchain" {print $2; exit}' "$SOURCE_DIR/wings/go.mod" | sed 's/^go//')"
  fi
  version="${version:-1.26.9}"
  local file="go$version.linux-$GO_ARCH.tar.gz"
  log "Installing Go $version"
  curl -fsSL "https://go.dev/dl/$file" -o "$WORK_DIR/$file"
  curl -fsSL "https://go.dev/dl/$file.sha256" -o "$WORK_DIR/go.sha256"
  local expected=""
  expected="$(awk '{print $1; exit}' "$WORK_DIR/go.sha256")"
  [[ "$expected" =~ ^[0-9a-fA-F]{64}$ ]] || die "Could not read the Go toolchain checksum."
  [[ "$(checksum_file "$WORK_DIR/$file")" == "$expected" ]] || die "Go toolchain checksum verification failed."
  rm -rf /opt/aegisone-go
  mkdir -p /opt/aegisone-go
  tar -xzf "$WORK_DIR/$file" -C /opt/aegisone-go --strip-components=1
  export PATH="/opt/aegisone-go/bin:$PATH"
}

ensure_go() {
  if go_version_supported; then
    export GOTOOLCHAIN=auto
    return 0
  fi
  is_true "$AEGISONE_INSTALL_DEPS" || die "Go 1.21 or newer is required to build Wings (the module may request a newer toolchain)."
  install_base_packages
  install_go
  go_version_supported || die "The installed Go toolchain is not usable."
}

docker_daemon_ready() {
  command -v docker >/dev/null 2>&1 || return 1
  docker info >/dev/null 2>&1
}

prepare_wings_dependencies() {
  install_base_packages
  ensure_go

  if docker_daemon_ready; then
    log "Existing Docker installation and daemon detected. Skipping Docker installation."
    return 0
  fi

  if ! is_true "$AEGISONE_INSTALL_DEPS"; then
    die "Docker is unavailable. Install Docker and ensure its daemon is running."
  fi

  log "Docker daemon not detected. Installing Docker CE."
  setup_docker_repository
  package_install docker-ce docker-ce-cli containerd.io

  docker_daemon_ready || warn "Docker was installed but its daemon is not running yet."
}

service_start() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  if ! command -v systemctl >/dev/null 2>&1; then
    warn "The systemctl command is unavailable."
    return 1
  fi
  local unit=""
  local candidate=""
  local units=""
  for unit in "$@"; do
    for candidate in "$unit" "${unit%.service}.service"; do
      units="$(systemctl list-unit-files "$candidate" --no-legend 2>/dev/null)" || continue
      if awk -v unit="$candidate" '$1 == unit && $2 != "not-found" && $2 != "masked" { found=1 } END { exit(found ? 0 : 1) }' <<<"$units"; then
        if systemctl enable --now "$candidate"; then
          return 0
        fi
        warn "Could not start system service named: $candidate"
        return 1
      fi
    done
  done
  warn "Could not find a system service named: $*"
  return 1
}

service_enable() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  require_command systemctl
  systemctl enable "$@"
}

start_with_service() {
  if ! command -v service >/dev/null 2>&1; then
    warn "The service command is unavailable."
    return 1
  fi

  local name=""
  for name in "$@"; do
    if [[ "$EUID" -eq 0 ]]; then
      if service "$name" start; then return 0; fi
    elif command -v sudo >/dev/null 2>&1; then
      if sudo service "$name" start; then return 0; fi
    else
      warn "Cannot run 'sudo service $name start' because sudo is unavailable."
      return 1
    fi
  done
  return 1
}

service_status() {
  local name="$1"
  if ! command -v service >/dev/null 2>&1; then
    return 1
  fi
  if [[ "$EUID" -eq 0 ]]; then
    service "$name" status
  elif command -v sudo >/dev/null 2>&1; then
    sudo service "$name" status
  else
    return 1
  fi
}

restart_nginx() {
  if command -v systemctl >/dev/null 2>&1 && systemctl restart nginx; then
    return 0
  fi
  warn "systemctl could not restart nginx; trying 'sudo service nginx start'."
  if ! start_with_service nginx; then
    die "nginx could not be found or started."
  fi
  return 0
}

start_mariadb_with_service() {
  start_with_service mariadb
}

start_redis_with_service() {
  case "$OS_ID" in
    ubuntu|debian) start_with_service redis-server redis ;;
    *) start_with_service redis valkey ;;
  esac
}

start_redis_daemon() {
  if ! command -v redis-server >/dev/null 2>&1; then
    warn "The redis-server command is unavailable."
    return 1
  fi
  if [[ "$EUID" -eq 0 ]]; then
    redis-server --daemonize yes
  elif command -v sudo >/dev/null 2>&1; then
    sudo redis-server --daemonize yes
  else
    warn "Cannot run 'sudo redis-server --daemonize yes' because sudo is unavailable."
    return 1
  fi
}

redis_ping() {
  if [[ -n "$REDIS_PASSWORD" && "$REDIS_PASSWORD" != "null" ]]; then
    REDISCLI_AUTH="$REDIS_PASSWORD" redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" ping >/dev/null 2>&1
  else
    redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" ping >/dev/null 2>&1
  fi
}

start_panel_data_services() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  local attempt=""
  local database_ready=false
  if is_true "$AEGISONE_MANAGE_DATABASE"; then
    if ! service_start mariadb; then
      warn "MariaDB service was not started by systemctl."
    fi
    if ! db_admin -e 'SELECT 1' >/dev/null 2>&1; then
      warn "MariaDB is not responding; trying 'service mariadb start'."
      if ! start_mariadb_with_service; then
        warn "The service fallback could not start MariaDB."
      fi
    fi
    for attempt in {1..30}; do
      if db_admin -e 'SELECT 1' >/dev/null 2>&1; then
        database_ready=true
        break
      fi
      sleep 1
    done
    is_true "$database_ready" || die "MariaDB did not become ready after systemctl and service start attempts. Check that mariadb.service is installed and running, then check its logs and root credentials."
  fi

  if is_true "$AEGISONE_MANAGE_REDIS"; then
    case "$OS_ID" in
      ubuntu|debian)
        if ! service_start redis-server redis; then
          warn "Redis service was not started; checking whether it is already running."
        fi
        ;;
      *)
        if ! service_start redis valkey; then
          warn "Redis service was not started; checking whether it is already running."
        fi
        ;;
    esac
  fi

  require_command redis-cli
  local redis_ready=false
  if is_true "$AEGISONE_MANAGE_REDIS" && ! redis_ping; then
    warn "Redis is not responding; trying the service startup fallback."
    if ! start_redis_with_service; then
      warn "The service fallback could not start Redis."
    fi
    if ! redis_ping; then
      warn "Redis is still not responding; trying 'redis-server --daemonize yes'."
      if ! start_redis_daemon; then
        warn "The daemonized Redis fallback could not start Redis."
      fi
    fi
  fi
  for attempt in {1..30}; do
    if redis_ping; then
      redis_ready=true
      break
    fi
    sleep 1
  done
  is_true "$redis_ready" || die "Redis did not become ready. Check its service logs and connection settings."
}

find_db_client() {
  [[ -n "$DB_CLIENT" ]] && return 0
  if command -v mariadb >/dev/null 2>&1; then
    DB_CLIENT="$(command -v mariadb)"
  elif command -v mysql >/dev/null 2>&1; then
    DB_CLIENT="$(command -v mysql)"
  else
    die "MariaDB or MySQL client tools are required."
  fi
}

db_admin() {
  find_db_client
  local args=(-uroot)
  if [[ -n "$MYSQL_ROOT_HOST" ]]; then
    args+=(-h "$MYSQL_ROOT_HOST" -P "$MYSQL_ROOT_PORT")
  fi
  if [[ -n "$MYSQL_ROOT_PASSWORD" ]]; then
    MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$DB_CLIENT" "${args[@]}" "$@"
  else
    "$DB_CLIENT" "${args[@]}" "$@"
  fi
}

sql_escape() {
  printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e "s/'/''/g"
}

sed_escape() {
  printf '%s' "$1" | sed 's/[&|\\]/\\&/g'
}

create_database() {
  is_true "$AEGISONE_SKIP_DATABASE" && return 0
  is_true "$AEGISONE_MANAGE_DATABASE" || return 0
  [[ -n "$MYSQL_PASSWORD" ]] || MYSQL_PASSWORD="$(generate_password 32)"
  log "Creating the Panel database and user"
  local db_password=""
  db_password="$(sql_escape "$MYSQL_PASSWORD")"
  local user_host=""
  user_host="$(sql_escape "$MYSQL_USER_HOST")"
  {
    printf 'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n' "$MYSQL_DB"
    printf "CREATE USER IF NOT EXISTS '%s'@'%s' IDENTIFIED BY '%s';\n" "$MYSQL_USER" "$user_host" "$db_password"
    printf "ALTER USER '%s'@'%s' IDENTIFIED BY '%s';\n" "$MYSQL_USER" "$user_host" "$db_password"
    printf "GRANT ALL PRIVILEGES ON \`%s\`.* TO '%s'@'%s';\n" "$MYSQL_DB" "$MYSQL_USER" "$user_host"
    printf 'FLUSH PRIVILEGES;\n'
  } | db_admin
}

build_panel_frontend() {
  log "Building the Panel frontend from the cloned source"
  (
    cd "$SOURCE_DIR/panel"
    npm ci --no-audit --no-fund
    npm run build:production
  )
}

write_default_env() {
  local destination="$1"
  cat > "$destination" <<'EOF'
APP_NAME=AegisOne
APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=http://localhost
APP_TIMEZONE=UTC
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_ENVIRONMENT_ONLY=true
APP_SERVICE_AUTHOR=admin@example.com

LOG_CHANNEL=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=panel
DB_USERNAME=aegisone
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DATABASE=0
REDIS_DATABASE_SESSIONS=1
CACHE_STORE=redis
CACHE_DRIVER=redis
SESSION_DRIVER=redis
SESSION_CONNECTION=sessions
SESSION_SECURE_COOKIE=false
QUEUE_CONNECTION=redis
QUEUE_DRIVER=redis

HASHIDS_SALT=
HASHIDS_LENGTH=8

MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="AegisOne Panel"

FILESYSTEM_DISK=local
AEGISONE_TELEMETRY_ENABLED=false
AEGISONE_EXTENSIONS_ENABLED=true
EOF
}

copy_panel_source() {
  local source_panel=""
  local destination=""
  source_panel="$(cd -- "$SOURCE_DIR/panel" && pwd -P)"
  if command -v realpath >/dev/null 2>&1; then
    destination="$(realpath -m -- "$PANEL_PATH")"
  else
    destination="$PANEL_PATH"
  fi

  # Never copy a checkout into itself, its parent, or one of its subdirectories.
  case "$source_panel/" in
    "$destination/"*) die "The Panel destination contains the source checkout." ;;
  esac
  case "$destination/" in
    "$source_panel/"*) die "The Panel destination is inside the source checkout." ;;
  esac
  [[ ! -L "$PANEL_PATH" ]] || die "The Panel destination must not be a symbolic link."

  if [[ -e "$destination" ]] && ! is_true "$AEGISONE_FORCE_INSTALL"; then
    if [[ ! -d "$destination" ]] || [[ -n "$(find "$destination" -mindepth 1 -maxdepth 1 -print -quit)" ]]; then
      die "The Panel destination is not empty. Set AEGISONE_FORCE_INSTALL=1 only if you intend to replace it."
    fi
  fi
  if is_true "$AEGISONE_FORCE_INSTALL" && [[ -e "$destination" ]]; then
    # Delete the path the administrator supplied. The canonical destination is
    # only for containment checks; resolving it here could delete a symlink target.
    remove_tree "$PANEL_PATH"
  fi

  PANEL_PATH="$destination"
  log "Copying Panel source to $PANEL_PATH"
  mkdir -p -- "$PANEL_PATH"
  (
    cd "$SOURCE_DIR/panel"
    tar --exclude='./node_modules' --exclude='./vendor' --exclude='./.git' --exclude='./.env' \
      --exclude='./public/hot' --exclude='./storage/logs/*.log' -cf - .
  ) | (
    cd "$PANEL_PATH"
    tar -xf -
  )
  [[ -s "$PANEL_PATH/public/index.php" ]] || die "The Panel source is missing public/index.php."
  [[ -s "$PANEL_PATH/public/assets/manifest.json" ]] || die "The production frontend build did not produce public/assets/manifest.json."
}

install_panel_php_dependencies() {
  if [[ -f "$PANEL_PATH/.env.example" ]]; then
    cp "$PANEL_PATH/.env.example" "$PANEL_PATH/.env"
  else
    # Older source checkouts did not include this file; keep those checkouts installable.
    write_default_env "$PANEL_PATH/.env"
  fi
  chmod 600 "$PANEL_PATH/.env"
  mkdir -p "$PANEL_PATH/bootstrap/cache" "$PANEL_PATH/storage/framework/cache/data" \
    "$PANEL_PATH/storage/framework/sessions" "$PANEL_PATH/storage/framework/views" \
    "$PANEL_PATH/storage/logs" "$PANEL_PATH/storage/app/private" "$PANEL_PATH/storage/app/public"
  log "Installing Panel PHP dependencies"
  (
    cd "$PANEL_PATH"
    export COMPOSER_ALLOW_SUPERUSER=1
    export APP_ENV=production APP_DEBUG=false APP_ENVIRONMENT_ONLY=true
    # The newer Laravel variable names take precedence over the legacy names in .env.
    export CACHE_STORE=array CACHE_DRIVER=array SESSION_DRIVER=array
    export QUEUE_CONNECTION=sync QUEUE_DRIVER=sync
    export AEGISONE_EXTENSIONS_ENABLED=false ADDONS_HOOKS_ENABLED=false
    # Do not execute project or third-party lifecycle hooks while bootstrapping.
    "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist \
      --no-scripts --no-plugins
    "$COMPOSER_BIN" check-platform-reqs --no-dev

    if ! is_true "$AEGISONE_SKIP_ARTISAN"; then
      # Package discovery boots Laravel. A clean .env has no APP_KEY yet, so provide
      # a temporary key just for this command; key:generate writes the real one later.
      if [[ -z "${APP_KEY:-}" ]]; then
        APP_KEY="$($PHP_BIN -r 'echo "base64:".base64_encode(random_bytes(32));')"
      fi
      export APP_KEY
      "$PHP_BIN" artisan package:discover --no-interaction
    fi
  )
  [[ -s "$PANEL_PATH/vendor/autoload.php" ]] || die "Composer did not create vendor/autoload.php."
}

panel_artisan() {
  (
    cd "$PANEL_PATH"
    export APP_ENV=production APP_DEBUG=false
    "$PHP_BIN" artisan "$@"
  )
}

require_existing_panel() {
  [[ -f "$PANEL_PATH/artisan" && -f "$PANEL_PATH/vendor/autoload.php" && -f "$PANEL_PATH/config/app.php" ]] || \
    die "An installed Panel is required at $PANEL_PATH for this action."
  find_php || die "PHP CLI was not found while accessing the existing Panel."
  php_usable || die "PHP 8.3 or newer with the Panel extensions is required by the existing Panel."

  if [[ -z "$PANEL_URL" && -f "$PANEL_PATH/.env" ]]; then
    PANEL_URL="$(sed -n 's/^APP_URL=//p' "$PANEL_PATH/.env" | tail -n 1)"
    PANEL_URL="$(printf '%s' "$PANEL_URL" | tr -d "\"'")"
  fi
  if [[ "$ACTION" == "local-node" ]]; then
    [[ "$PANEL_URL" =~ ^https?://[^[:space:]]+$ ]] || \
      die "Set PANEL_URL or APP_URL in $PANEL_PATH/.env before initializing a local node."
  fi
  WINGS_PANEL_URL="${WINGS_PANEL_URL:-$PANEL_URL}"
}

set_local_node_defaults() {
  # A loopback node is only reachable by a browser running on the same host.
  # For a public Panel URL, default to that public hostname instead of silently
  # giving remote browsers a ws(s)://127.0.0.1 URL. Explicit settings win.
  # Keep the existing HTTP default unless the operator explicitly selects a
  # scheme; an HTTPS Panel behind a proxy must not silently enable Wings TLS.
  if [[ "$LOCAL_NODE_FQDN_EXPLICIT" == 0 && "$FQDN_EXPLICIT" == 0 ]]; then
    local panel_host=""
    if [[ "$PANEL_URL" =~ ^https?://([^/:]+) ]]; then panel_host="${BASH_REMATCH[1]}"; fi
    case "$panel_host" in
      ""|localhost|127.0.0.1|::1) LOCAL_NODE_FQDN=127.0.0.1 ;;
      *) LOCAL_NODE_FQDN="$panel_host" ;;
    esac
  fi
}

validate_local_node_settings() {
  [[ "$LOCAL_LOCATION_SHORT" =~ ^[A-Za-z0-9_-]{1,60}$ ]] || \
    die "LOCAL_LOCATION_SHORT may contain only letters, numbers, underscores, and hyphens."
  [[ -n "$LOCAL_NODE_NAME" && "$LOCAL_NODE_NAME" != *$'\n'* && "$LOCAL_NODE_NAME" != *$'\r'* ]] || \
    die "LOCAL_NODE_NAME cannot be empty or contain newlines."
  [[ -n "$LOCAL_NODE_FQDN" && "$LOCAL_NODE_FQDN" != *[[:space:]]* && "$LOCAL_NODE_FQDN" != */* ]] || \
    die "LOCAL_NODE_FQDN must be a hostname or IP address without whitespace or slashes."
  [[ "$LOCAL_NODE_SCHEME" == "http" || "$LOCAL_NODE_SCHEME" == "https" ]] || \
    die "LOCAL_NODE_SCHEME must be http or https."
  [[ "$LOCAL_LOCATION_ID" == "" || "$LOCAL_LOCATION_ID" =~ ^[1-9][0-9]*$ ]] || \
    die "LOCAL_LOCATION_ID must be a positive integer when supplied."
  [[ "$LOCAL_NODE_MEMORY" =~ ^[1-9][0-9]*$ ]] || die "LOCAL_NODE_MEMORY must be a positive integer."
  [[ "$LOCAL_NODE_DISK" =~ ^[1-9][0-9]*$ ]] || die "LOCAL_NODE_DISK must be a positive integer."
  [[ "$LOCAL_NODE_UPLOAD_SIZE" =~ ^[1-9][0-9]*$ ]] || die "LOCAL_NODE_UPLOAD_SIZE must be a positive integer."
  [[ "$LOCAL_NODE_PORT" =~ ^[0-9]+$ ]] && ((10#$LOCAL_NODE_PORT >= 1 && 10#$LOCAL_NODE_PORT <= 65535)) || \
    die "LOCAL_NODE_PORT must be between 1 and 65535."
  [[ "$LOCAL_NODE_SFTP_PORT" =~ ^[0-9]+$ ]] && ((10#$LOCAL_NODE_SFTP_PORT >= 1 && 10#$LOCAL_NODE_SFTP_PORT <= 65535)) || \
    die "LOCAL_NODE_SFTP_PORT must be between 1 and 65535."
  [[ "$LOCAL_NODE_PORT" != "$LOCAL_NODE_SFTP_PORT" ]] || die "The Wings API and SFTP ports must be different."
  validate_install_path LOCAL_NODE_BASE "$LOCAL_NODE_BASE"
}

panel_yaml_value() {
  local file="$1"
  local key="$2"
  "$PHP_BIN" -r '
    require $argv[1] . "/vendor/autoload.php";
    $value = Symfony\Component\Yaml\Yaml::parseFile($argv[2]);
    foreach (explode(".", $argv[3]) as $segment) {
      if (! is_array($value) || ! array_key_exists($segment, $value)) {
        exit(1);
      }
      $value = $value[$segment];
    }
    if (is_bool($value)) {
      echo $value ? "1" : "0";
    } elseif (is_scalar($value)) {
      echo (string) $value;
    } else {
      exit(1);
    }
  ' "$PANEL_PATH" "$file" "$key"
}

find_local_location_id() {
  local script="$WORK_DIR/find-local-location.php"
  cat > "$script" <<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$location = AegisOne\Models\Location::query()->where('short', $argv[2])->first();
if ($location !== null) {
    echo $location->getKey();
}
PHP
  "$PHP_BIN" "$script" "$PANEL_PATH" "$LOCAL_LOCATION_SHORT"
}

find_local_node() {
  local list="$WORK_DIR/local-nodes.json"
  if ! panel_artisan p:node:list --format=json --no-ansi > "$list"; then
    die "Could not list Panel nodes while initializing the local node."
  fi
  if ! LOCAL_NODE_ID="$("$PHP_BIN" -r '
    $nodes = json_decode(file_get_contents($argv[1]), true);
    if (! is_array($nodes)) {
      exit(1);
    }
    foreach ($nodes as $node) {
      if (! is_array($node) || ($node["name"] ?? null) !== $argv[2]) {
        continue;
      }
      if (($node["location"] ?? null) !== $argv[3]) {
        fwrite(STDERR, "A node with this name exists in another location.\n");
        exit(2);
      }
      if (isset($node["id"]) && ctype_digit((string) $node["id"])) {
        echo $node["id"];
        exit(0);
      }
    }
  ' "$list" "$LOCAL_NODE_NAME" "$LOCAL_LOCATION_SHORT")"; then
    die "Could not read the Panel node list or the local node name is already in use elsewhere."
  fi
}

local_node_host() {
  "$PHP_BIN" -r '
    $nodes = json_decode(file_get_contents($argv[1]), true);
    if (! is_array($nodes)) {
        exit(1);
    }
    foreach ($nodes as $node) {
        if (is_array($node) && (string) ($node["id"] ?? "") === $argv[2]) {
            echo $node["host"] ?? "";
            exit(0);
        }
    }
    exit(1);
  ' "$WORK_DIR/local-nodes.json" "$LOCAL_NODE_ID"
}

update_local_node() {
  local script="$WORK_DIR/update-local-node.php"
  cat > "$script" <<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$node = AegisOne\Models\Node::query()->findOrFail((int) $argv[2]);
$input = [
    'name' => $node->name,
    'location_id' => $node->location_id,
    'fqdn' => $argv[3],
    'scheme' => $argv[4],
    'memory' => $node->memory,
    'memory_overallocate' => $node->memory_overallocate,
    'disk' => $node->disk,
    'disk_overallocate' => $node->disk_overallocate,
    'upload_size' => $node->upload_size,
    'daemon_listen' => (int) $argv[5],
    // An omitted SFTP override keeps the node's existing port. Carry the
    // other required values forward as well; UpdatesNodes validates all of
    // them even though this is only an address repair. Omitting extension
    // values leaves their saved settings untouched and resetToken stays false.
    'daemon_sftp' => $argv[6] === '' ? $node->daemonSFTP : (int) $argv[6],
    'daemon_base' => $node->daemonBase,
];

try {
    $app->make(AegisOne\Contracts\Nodes\UpdatesNodes::class)->update($node, $input);
} catch (AegisOne\Exceptions\Service\Node\ConfigurationNotPersistedException) {
    fwrite(STDERR, "The Panel node was updated, but Wings did not accept its configuration. Verify the node address and Wings logs, then rerun. Use WINGS_OVERRIDE_CONFIG=1 only if the generated configuration should replace the existing file.\n");
    exit(2);
}
PHP

  local sftp_port="$LOCAL_NODE_SFTP_PORT"
  if [[ "$LOCAL_NODE_SFTP_PORT_EXPLICIT" == 0 ]]; then sftp_port=""; fi
  if ! "$PHP_BIN" "$script" "$PANEL_PATH" "$LOCAL_NODE_ID" "$LOCAL_NODE_FQDN" \
    "$LOCAL_NODE_SCHEME" "$LOCAL_NODE_PORT" "$sftp_port"; then
    die "Could not update the existing local node's browser connection settings."
  fi
}

create_local_node() {
  find_local_node
  if [[ -n "$LOCAL_NODE_ID" ]]; then
    local existing_host=""
    existing_host="$(local_node_host)" || die "Could not read the existing local node's connection address."
    [[ "$existing_host" =~ ^(https?)://(.+):([0-9]+)$ ]] || \
      die "The existing local node has an invalid connection address: $existing_host"
    local existing_scheme="${BASH_REMATCH[1]}" existing_port="${BASH_REMATCH[3]}"

    # Unless explicitly overridden, retain the working Wings scheme and API
    # port. The browser-facing hostname is the value being repaired.
    if [[ "$LOCAL_NODE_SCHEME_EXPLICIT" == 0 ]]; then LOCAL_NODE_SCHEME="$existing_scheme"; fi
    if [[ "$LOCAL_NODE_PORT_EXPLICIT" == 0 ]]; then LOCAL_NODE_PORT="$existing_port"; fi
    local expected_host="$LOCAL_NODE_SCHEME://$LOCAL_NODE_FQDN:$LOCAL_NODE_PORT"
    if [[ "$existing_host" != "$expected_host" ]]; then
      log "Updating local node $LOCAL_NODE_ID to use the browser-reachable address $expected_host"
      update_local_node
    fi
    return 0
  fi

  if [[ -z "$LOCAL_LOCATION_ID" ]]; then
    local location_output=""
    if ! location_output="$(panel_artisan p:location:make --no-interaction --no-ansi \
      --short="$LOCAL_LOCATION_SHORT" --long="$LOCAL_LOCATION_LONG" 2>&1)"; then
      # A previous interrupted run may have created the location but not the
      # node. Reuse that location instead of asking for a duplicate short code.
      if ! LOCAL_LOCATION_ID="$(find_local_location_id 2>/dev/null)" || \
        [[ ! "$LOCAL_LOCATION_ID" =~ ^[1-9][0-9]*$ ]]; then
        printf '%s\n' "$location_output" >&2
        die "Could not create or find location '$LOCAL_LOCATION_SHORT'; set LOCAL_LOCATION_ID to its numeric ID."
      fi
    else
      LOCAL_LOCATION_ID="$(sed -n 's/.*with an ID of \([0-9][0-9]*\)\..*/\1/p' <<<"$location_output" | head -n 1)"
      if [[ ! "$LOCAL_LOCATION_ID" =~ ^[1-9][0-9]*$ ]]; then
        LOCAL_LOCATION_ID="$(find_local_location_id 2>/dev/null)" || LOCAL_LOCATION_ID=""
      fi
      [[ "$LOCAL_LOCATION_ID" =~ ^[1-9][0-9]*$ ]] || \
        die "Could not determine the ID of location '$LOCAL_LOCATION_SHORT'; set LOCAL_LOCATION_ID explicitly."
    fi
  fi

  local node_output=""
  if ! node_output="$(panel_artisan p:node:make --no-interaction --no-ansi \
    --name="$LOCAL_NODE_NAME" --description="$LOCAL_NODE_DESCRIPTION" \
    --locationId="$LOCAL_LOCATION_ID" --fqdn="$LOCAL_NODE_FQDN" \
    --public=1 --scheme="$LOCAL_NODE_SCHEME" --proxy=0 --maintenance=0 \
    --maxMemory="$LOCAL_NODE_MEMORY" --overallocateMemory=0 \
    --maxDisk="$LOCAL_NODE_DISK" --overallocateDisk=0 \
    --uploadSize="$LOCAL_NODE_UPLOAD_SIZE" \
    --daemonListeningPort="$LOCAL_NODE_PORT" --daemonSFTPPort="$LOCAL_NODE_SFTP_PORT" \
    --daemonBase="$LOCAL_NODE_BASE" 2>&1)"; then
    printf '%s\n' "$node_output" >&2
    die "Could not create the local node in location '$LOCAL_LOCATION_SHORT'."
  fi
  LOCAL_NODE_ID="$(sed -n 's/.*has an id of \([0-9][0-9]*\)\..*/\1/p' <<<"$node_output" | head -n 1)"
  if [[ -z "$LOCAL_NODE_ID" ]]; then
    find_local_node
  fi
  [[ "$LOCAL_NODE_ID" =~ ^[1-9][0-9]*$ ]] || \
    die "Could not determine the new local node ID; rerun local-node to reuse it."
}

configure_local_node() {
  local json="$WORK_DIR/local-node.json"
  local yaml="$WORK_DIR/local-node.yml"
  local converter="$WORK_DIR/convert-local-node.php"
  install -m 600 /dev/null "$json"
  if ! panel_artisan p:node:configuration "$LOCAL_NODE_ID" --format=json --no-ansi > "$json"; then
    die "Could not obtain the configuration for local node $LOCAL_NODE_ID."
  fi

  cat > "$converter" <<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$data = json_decode(file_get_contents($argv[2]), true, flags: JSON_THROW_ON_ERROR);
if (! is_array($data) || empty($data['uuid']) || empty($data['token']) || empty($data['remote']) ||
    ! isset($data['api'], $data['system'])) {
    fwrite(STDERR, "The Panel returned an incomplete node configuration.\n");
    exit(1);
}
echo Symfony\Component\Yaml\Yaml::dump(
    $data,
    4,
    2,
    Symfony\Component\Yaml\Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE
);
PHP
  install -m 600 /dev/null "$yaml"
  if ! "$PHP_BIN" "$converter" "$PANEL_PATH" "$json" > "$yaml"; then
    die "Could not convert the local node configuration for Wings."
  fi

  local new_uuid=""
  new_uuid="$(panel_yaml_value "$yaml" uuid)" || die "The generated Wings configuration has no node UUID."
  local generated_token="" generated_remote="" generated_port="" generated_ssl="0"
  generated_token="$(panel_yaml_value "$yaml" token)" || die "The generated Wings configuration has no token."
  generated_remote="$(panel_yaml_value "$yaml" remote)" || die "The generated Wings configuration has no Panel remote URL."
  generated_port="$(panel_yaml_value "$yaml" api.port)" || die "The generated Wings configuration has no API port."
  generated_ssl="$(panel_yaml_value "$yaml" api.ssl.enabled 2>/dev/null)" || generated_ssl="0"
  local config_file="$yaml"
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]] && ! is_true "$WINGS_OVERRIDE_CONFIG"; then
    [[ ! -L "$WINGS_CONFIG_DIR/config.yml" ]] || \
      die "Refusing to overwrite a symbolic-link Wings configuration: $WINGS_CONFIG_DIR/config.yml"
    local existing_uuid="" existing_token="" existing_remote="" existing_port="" existing_ssl="0"
    existing_uuid="$(panel_yaml_value "$WINGS_CONFIG_DIR/config.yml" uuid 2>/dev/null)" || existing_uuid=""
    if [[ -z "$existing_uuid" || "$existing_uuid" != "$new_uuid" ]]; then
      die "The existing Wings configuration belongs to a different node. Set WINGS_OVERRIDE_CONFIG=1 only after confirming the node."
    fi
    existing_token="$(panel_yaml_value "$WINGS_CONFIG_DIR/config.yml" token 2>/dev/null)" || existing_token=""
    existing_remote="$(panel_yaml_value "$WINGS_CONFIG_DIR/config.yml" remote 2>/dev/null)" || existing_remote=""
    existing_port="$(panel_yaml_value "$WINGS_CONFIG_DIR/config.yml" api.port 2>/dev/null)" || existing_port=""
    existing_ssl="$(panel_yaml_value "$WINGS_CONFIG_DIR/config.yml" api.ssl.enabled 2>/dev/null)" || existing_ssl="0"
    if [[ "$existing_token" != "$generated_token" || "${existing_remote%/}" != "${generated_remote%/}" || \
      "$existing_port" != "$generated_port" || "$existing_ssl" != "$generated_ssl" ]]; then
      die "The existing Wings configuration has stale credentials or connection settings. Set WINGS_OVERRIDE_CONFIG=1 only after confirming the node."
    fi
    # Preserve custom settings only when the Panel and Wings configuration
    # critical values already match. Health-check credentials come from this file.
    config_file="$WINGS_CONFIG_DIR/config.yml"
    log "Keeping the existing configuration for local node $LOCAL_NODE_ID."
  else
    mkdir -p -- "$WINGS_CONFIG_DIR"
    [[ ! -L "$WINGS_CONFIG_DIR/config.yml" ]] || \
      die "Refusing to overwrite a symbolic-link Wings configuration: $WINGS_CONFIG_DIR/config.yml"
    if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
      cp -p -- "$WINGS_CONFIG_DIR/config.yml" "$WORK_DIR/config.previous" || \
        die "Could not back up the existing Wings configuration."
    fi
    local staged="$WINGS_CONFIG_DIR/.config.yml.$$"
    [[ ! -L "$staged" ]] || die "Refusing to write through a symbolic link: $staged"
    install -m 600 "$yaml" "$staged"
    mv -f -- "$staged" "$WINGS_CONFIG_DIR/config.yml"
  fi

  local configured_remote=""
  configured_remote="$(panel_yaml_value "$config_file" remote)" || \
    die "The local node configuration has no Panel remote URL."
  [[ "$configured_remote" =~ ^https?://[^[:space:]]+$ ]] || \
    die "The local node configuration contains an invalid Panel remote URL."
  PANEL_URL="${configured_remote%/}"

  LOCAL_NODE_TOKEN="$(panel_yaml_value "$config_file" token)" || \
    die "Could not read the local node authentication token from $config_file."
  [[ -n "$LOCAL_NODE_TOKEN" ]] || die "The local node configuration did not contain an authentication token."

  local configured_port="" ssl_enabled="0"
  configured_port="$(panel_yaml_value "$config_file" api.port)" || \
    die "The local node configuration has no API port."
  ssl_enabled="$(panel_yaml_value "$config_file" api.ssl.enabled 2>/dev/null)" || ssl_enabled="0"
  [[ "$configured_port" =~ ^[0-9]+$ ]] || die "The local node configuration has an invalid API port."
  LOCAL_NODE_PORT="$configured_port"
  if [[ "$ssl_enabled" == "1" ]]; then LOCAL_NODE_SCHEME="https"; else LOCAL_NODE_SCHEME="http"; fi

  WINGS_NODE_ID="$LOCAL_NODE_ID"
  WINGS_PANEL_URL="$PANEL_URL"
  WINGS_CONFIG_PREPARED=1
}

check_local_node_online() {
  if is_true "$AEGISONE_SKIP_SERVICES"; then
    log "Skipping the local node online check because services were skipped."
    return 0
  fi
  if is_true "$AEGISONE_SKIP_HEALTH_CHECK"; then
    warn "Skipping the local node online check because AEGISONE_SKIP_HEALTH_CHECK=1."
    return 0
  fi
  require_command curl
  [[ -n "$LOCAL_NODE_TOKEN" && "$LOCAL_NODE_ID" =~ ^[1-9][0-9]*$ ]] || \
    die "The local node configuration is incomplete."

  local health_url="$LOCAL_NODE_SCHEME://$LOCAL_NODE_HEALTH_HOST:$LOCAL_NODE_PORT/api/system"
  local curl_args=(-fsS --connect-timeout 2 --max-time 5 -o /dev/null -w '%{http_code}')
  if is_true "$LOCAL_NODE_ALLOW_INSECURE"; then
    curl_args+=(-k)
  fi
  local attempt="" response_code=""
  for attempt in {1..30}; do
    if response_code="$(curl "${curl_args[@]}" -H "Authorization: Bearer $LOCAL_NODE_TOKEN" "$health_url" 2>/dev/null)" && \
      [[ "$response_code" == "200" ]]; then
      log "Local node $LOCAL_NODE_ID is online at $health_url"
      return 0
    fi
    sleep 1
  done
  die "Local node $LOCAL_NODE_ID did not become online at $health_url. Check wings.service, Docker, and the Wings logs."
}

run_local_node() {
  validate_install_paths
  require_existing_panel
  set_local_node_defaults
  validate_local_node_settings
  make_work_dir
  prepare_source
  create_local_node
  configure_local_node

  WINGS_INSTALL_CONFIRMED=1
  install_wings
  check_local_node_online

  printf 'Local location: %s\nLocal node ID: %s\nWings configuration: %s/config.yml\n' \
    "$LOCAL_LOCATION_SHORT" "$LOCAL_NODE_ID" "$WINGS_CONFIG_DIR"
  if is_true "$AEGISONE_SKIP_SERVICES"; then
    log "Local node configuration is complete; start Wings after enabling services."
  fi
}

configure_panel() {
  if is_true "$AEGISONE_SKIP_ARTISAN"; then
    warn "Artisan configuration and migrations were skipped; complete them manually before using the Panel."
    return 0
  fi
  [[ -n "$MYSQL_PASSWORD" ]] || MYSQL_PASSWORD="$(generate_password 32)"
  if is_true "$AEGISONE_CREATE_ADMIN" && [[ -z "$PANEL_ADMIN_PASSWORD" ]]; then
    PANEL_ADMIN_PASSWORD="$(generate_password 24)"
  fi

  log "Configuring the Panel environment"
  panel_artisan key:generate --force
  panel_artisan p:environment:setup --no-interaction --new-salt \
    --author="$PANEL_ADMIN_EMAIL" --url="$PANEL_URL" --timezone="$PANEL_TIMEZONE" \
    --cache=redis --session=redis --queue=redis --redis-host="$REDIS_HOST" \
    --redis-pass="$REDIS_PASSWORD" --redis-port="$REDIS_PORT" \
    --settings-ui="$AEGISONE_SETTINGS_UI" --telemetry="$AEGISONE_TELEMETRY"
  panel_artisan p:environment:database --no-interaction --host="$MYSQL_HOST" --port="$MYSQL_PORT" \
    --database="$MYSQL_DB" --username="$MYSQL_USER" --password="$MYSQL_PASSWORD"
  panel_artisan migrate --seed --force --no-interaction

  if is_true "$AEGISONE_CREATE_ADMIN"; then
    log "Creating the initial administrator"
    panel_artisan p:user:make --no-interaction --email="$PANEL_ADMIN_EMAIL" \
      --username="$PANEL_ADMIN_USERNAME" --name-first="$PANEL_ADMIN_FIRSTNAME" \
      --name-last="$PANEL_ADMIN_LASTNAME" --password="$PANEL_ADMIN_PASSWORD" --admin=1
  fi
  panel_artisan optimize:clear --no-interaction
  panel_artisan storage:link --no-interaction || warn "The storage link could not be created; create it later with php artisan storage:link."
}

detect_web_user() {
  if [[ -n "$WEB_USER" ]]; then
    [[ -n "$WEB_GROUP" ]] || WEB_GROUP="$(id -gn "$WEB_USER")"
    return 0
  fi
  local candidate=""
  for candidate in www-data nginx apache; do
    if id -u "$candidate" >/dev/null 2>&1; then
      WEB_USER="$candidate"
      WEB_GROUP="$(id -gn "$candidate")"
      return 0
    fi
  done
  WEB_USER="root"
  WEB_GROUP="root"
  warn "No web server user was found; using root for file ownership. Set AEGISONE_WEB_USER and AEGISONE_WEB_GROUP to override."
}

set_panel_permissions() {
  detect_web_user
  mkdir -p "$PANEL_PATH/storage/framework/sessions" "$PANEL_PATH/storage/framework/views" \
    "$PANEL_PATH/storage/framework/cache/data" "$PANEL_PATH/storage/logs" \
    "$PANEL_PATH/storage/app/public" "$PANEL_PATH/storage/app/private" "$PANEL_PATH/bootstrap/cache"
  if [[ "$EUID" -eq 0 ]] && ! is_true "${AEGISONE_SKIP_CHOWN:-0}"; then
    chown -R "$WEB_USER:$WEB_GROUP" "$PANEL_PATH"
  elif [[ "$EUID" -ne 0 ]]; then
    warn "Skipping ownership changes in non-root mode."
  fi
  chmod -R u+rwX,g+rwX,o-rwx "$PANEL_PATH/storage" "$PANEL_PATH/bootstrap/cache"
  chmod 600 "$PANEL_PATH/.env"
}

detect_php_socket() {
  [[ -n "$PHP_SOCKET" ]] && return 0
  local socket=""
  for socket in /run/php/php*-fpm.sock /run/php-fpm/*.sock /var/run/php-fpm/*.sock; do
    [[ -S "$socket" ]] || continue
    PHP_SOCKET="$socket"
    return 0
  done
  if [[ "$OS_ID" == "ubuntu" || "$OS_ID" == "debian" ]]; then
    local version=""
    version="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null)"
    PHP_SOCKET="/run/php/php$version-fpm.sock"
  else
    PHP_SOCKET="/run/php-fpm/www.sock"
  fi
}

configure_nginx() {
  detect_php_socket
  make_work_dir
  if [[ -z "$NGINX_CONFIG" ]]; then
    case "$OS_ID" in
      ubuntu|debian)
        NGINX_AVAILABLE_DIR="${NGINX_AVAILABLE_DIR:-/etc/nginx/sites-available}"
        NGINX_ENABLED_DIR="${NGINX_ENABLED_DIR:-/etc/nginx/sites-enabled}"
        NGINX_CONFIG="$NGINX_AVAILABLE_DIR/aegisone.conf"
        ;;
      *)
        NGINX_AVAILABLE_DIR="${NGINX_AVAILABLE_DIR:-/etc/nginx/conf.d}"
        NGINX_ENABLED_DIR="$NGINX_AVAILABLE_DIR"
        NGINX_CONFIG="$NGINX_AVAILABLE_DIR/aegisone.conf"
        ;;
    esac
  else
    NGINX_AVAILABLE_DIR="${NGINX_AVAILABLE_DIR:-$(dirname -- "$NGINX_CONFIG")}"
    NGINX_ENABLED_DIR="${NGINX_ENABLED_DIR:-$NGINX_AVAILABLE_DIR}"
  fi
  mkdir -p -- "$NGINX_AVAILABLE_DIR" "$NGINX_ENABLED_DIR" "$(dirname -- "$NGINX_CONFIG")"
  local template="$WORK_DIR/aegisone-nginx.conf"
  cat > "$template" <<'NGINX'
server {
    listen 80;
    server_name @FQDN@;
    root @PANEL_PATH@/public;
    index index.php;

    client_max_body_size 100m;
    client_body_timeout 120s;
    sendfile off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ^~ /assets/ {
        try_files $uri =404;
    }

    location ~ \.php$ {
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:@PHP_SOCKET@;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_intercept_errors off;
        fastcgi_buffer_size 16k;
        fastcgi_buffers 4 16k;
        fastcgi_connect_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_read_timeout 300;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX
  local escaped_fqdn="" escaped_panel_path="" escaped_socket=""
  escaped_fqdn="$(sed_escape "$FQDN")"
  escaped_panel_path="$(sed_escape "$PANEL_PATH")"
  escaped_socket="$(sed_escape "$PHP_SOCKET")"
  sed -i -e "s|@FQDN@|$escaped_fqdn|g" -e "s|@PANEL_PATH@|$escaped_panel_path|g" -e "s|@PHP_SOCKET@|$escaped_socket|g" "$template"
  cp "$template" "$NGINX_CONFIG"
  if [[ "$NGINX_ENABLED_DIR" != "$NGINX_AVAILABLE_DIR" ]]; then
    rm -f -- "$NGINX_ENABLED_DIR/default"
    ln -sfn "$NGINX_CONFIG" "$NGINX_ENABLED_DIR/aegisone.conf"
  fi

  if ! is_true "$AEGISONE_SKIP_SERVICES"; then
    require_command nginx
    nginx -t
    if is_true "$AEGISONE_SSL"; then
      log "Requesting a Let's Encrypt certificate"
      require_command certbot
      certbot --nginx --non-interactive --agree-tos --redirect --no-eff-email \
        --email "$PANEL_ADMIN_EMAIL" -d "$FQDN"
      restart_nginx
    else
      restart_nginx
    fi
  fi
}

write_panel_services() {
  mkdir -p -- "$SYSTEMD_DIR"
  cat > "$SYSTEMD_DIR/aegisone-queue.service" <<EOF
[Unit]
Description=AegisOne Panel queue worker
After=network.target mariadb.service redis.service redis-server.service

[Service]
Type=simple
User=$WEB_USER
Group=$WEB_GROUP
WorkingDirectory=$PANEL_PATH
ExecStart=$PHP_BIN $PANEL_PATH/artisan queue:work redis --queue=high,standard,low,default --sleep=3 --tries=3 --max-time=3600 --no-interaction
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
  cat > "$SYSTEMD_DIR/aegisone-scheduler.service" <<EOF
[Unit]
Description=AegisOne Panel scheduled tasks
After=network.target mariadb.service redis.service redis-server.service

[Service]
Type=oneshot
User=$WEB_USER
Group=$WEB_GROUP
WorkingDirectory=$PANEL_PATH
ExecStart=$PHP_BIN $PANEL_PATH/artisan schedule:run --no-interaction
EOF
  cat > "$SYSTEMD_DIR/aegisone-scheduler.timer" <<'EOF'
[Unit]
Description=Run AegisOne Panel scheduled tasks every minute

[Timer]
OnCalendar=*-*-* *:*:00
Persistent=true

[Install]
WantedBy=timers.target
EOF
}

start_php_fpm() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  find_php || die "PHP was not found while configuring PHP-FPM."
  local version=""
  version="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null)"
  case "$OS_ID" in
    ubuntu|debian)
      if ! service_start "php$version-fpm" php-fpm; then
        warn "PHP-FPM service startup failed; trying 'sudo service php$version-fpm start'."
        if ! start_with_service "php$version-fpm" php-fpm; then
          die "PHP-FPM service could not be found or started."
        fi
      fi
      ;;
    *)
      if ! service_start php-fpm; then
        warn "PHP-FPM service startup failed; trying 'sudo service php-fpm start'."
        if ! start_with_service php-fpm; then
          die "PHP-FPM service could not be found or started."
        fi
      fi
      ;;
  esac
}

enable_panel_services() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  systemctl daemon-reload
  systemctl enable --now aegisone-queue.service
  systemctl enable --now aegisone-scheduler.timer
}

health_check_panel() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  is_true "$AEGISONE_SKIP_HEALTH_CHECK" && return 0
  require_command curl
  local health_url="${AEGISONE_HEALTH_URL:-${PANEL_URL%/}/auth/login}"
  log "Checking the Panel login endpoint at $health_url"

  if ! service_status nginx >/dev/null 2>&1; then
    warn "nginx is not running; trying 'sudo service nginx start'."
    start_with_service nginx || true
  fi

  local attempt=""
  for attempt in {1..30}; do
    if curl -fsSL --connect-timeout 5 --max-time 15 "$health_url" >/dev/null 2>&1; then
      printf 'SUCCESS: Aegis-One login page is responding.\n'
      return 0
    fi
    sleep 1
  done

  printf 'ERROR: Aegis-One login page is not responding.\n' >&2
  nginx -t || true
  service_status nginx || true
  die "The Panel did not answer on /auth/login at $health_url. Check nginx and PHP-FPM logs."
}

install_panel() {
  prepare_panel_dependencies
  build_panel_frontend
  copy_panel_source
  start_panel_data_services
  create_database
  install_panel_php_dependencies
  configure_panel
  set_panel_permissions
  start_php_fpm
  configure_nginx
  write_panel_services
  enable_panel_services
  health_check_panel
}

build_wings() {
  log "Building Wings from the cloned source"
  local version="dev-$(git -C "$SOURCE_DIR" rev-parse --short HEAD 2>/dev/null || printf unknown)"
  version="${AEGISONE_VERSION:-$version}"
  [[ "$version" != *[[:space:]]* ]] || die "AEGISONE_VERSION cannot contain whitespace."
  local module_path=""
  module_path="$(awk '$1 == "module" {print $2; exit}' "$SOURCE_DIR/wings/go.mod")"
  [[ "$module_path" =~ ^[A-Za-z0-9._~/-]+$ ]] || die "The Wings module path is invalid or contains whitespace."
  [[ "$version" =~ ^[A-Za-z0-9._+/-]+$ && "$version" != -* ]] || die "AEGISONE_VERSION contains unsupported characters."
  (
    cd "$SOURCE_DIR/wings"
    CGO_ENABLED=0 GOOS=linux GOARCH="$GO_ARCH" GOTOOLCHAIN=auto \
      go build -trimpath -ldflags="-s -w -X $module_path/system.Version=$version" \
      -o "$WORK_DIR/wings" .
  )
  mkdir -p -- "$(dirname -- "$WINGS_BIN")"
  install -m 0755 "$WORK_DIR/wings" "$WINGS_BIN"
  "$WINGS_BIN" version >/dev/null
}

write_wings_service() {
  mkdir -p -- "$SYSTEMD_DIR" "$WINGS_CONFIG_DIR" "$WINGS_DATA_DIR" "$WINGS_TMP_DIR"
  chmod 700 "$WINGS_CONFIG_DIR"
  if [[ -f "$WINGS_CONFIG_DIR/config.yml" ]]; then chmod 600 "$WINGS_CONFIG_DIR/config.yml"; fi
  cat > "$SYSTEMD_DIR/wings.service" <<EOF
[Unit]
Description=AegisOne Wings daemon
After=network.target docker.service
Requires=docker.service

[Service]
Type=simple
User=root
Group=root
WorkingDirectory=$WINGS_CONFIG_DIR
ExecStart=$WINGS_BIN --config $WINGS_CONFIG_DIR/config.yml
Restart=always
RestartSec=5
LimitNOFILE=1048576
TasksMax=infinity

[Install]
WantedBy=multi-user.target
EOF
}

configure_wings_node() {
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]] && ! is_true "$WINGS_OVERRIDE_CONFIG"; then
    warn "An existing Wings configuration was found; leaving it unchanged."
    return 0
  fi
  if [[ -z "$WINGS_PANEL_URL" && -n "$PANEL_URL" && ( "$ACTION" == "all" || "$ACTION" == "panel" ) ]]; then
    WINGS_PANEL_URL="$PANEL_URL"
  fi
  if [[ -z "$WINGS_PANEL_URL" || -z "$WINGS_API_TOKEN" || -z "$WINGS_NODE_ID" ]]; then
    if is_true "$AEGISONE_ALLOW_UNCONFIGURED_WINGS"; then
      warn "Wings was installed without node credentials. Create a node in the Panel and run wings configure with its URL, token, and node ID."
      return 0
    fi
    die "Wings node configuration is incomplete; WINGS_PANEL_URL, WINGS_API_TOKEN, and WINGS_NODE_ID are required."
  fi
  [[ "$WINGS_NODE_ID" =~ ^[1-9][0-9]*$ ]] || die "WINGS_NODE_ID must be a positive integer."
  log "Configuring Wings from the Panel node credentials"
  "$WINGS_BIN" configure --panel-url "$WINGS_PANEL_URL" --token "$WINGS_API_TOKEN" \
    --node "$WINGS_NODE_ID" --config-path "$WINGS_CONFIG_DIR/config.yml" --override
  if ! is_true "$AEGISONE_ALLOW_UNCONFIGURED_WINGS" && [[ ! -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    die "wings configure completed without creating a usable configuration file."
  fi
}

start_wings_direct() {
  if [[ ! -x "$WINGS_BIN" ]]; then
    warn "The Wings binary is unavailable at $WINGS_BIN."
    return 1
  fi
  if [[ ! -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    warn "Wings has no node configuration; cannot start it directly."
    return 1
  fi
  if ! command -v nohup >/dev/null 2>&1; then
    warn "The nohup command is unavailable for the direct Wings fallback."
    return 1
  fi
  if ! mkdir -p -- "$WINGS_TMP_DIR"; then
    warn "Could not create the Wings fallback log directory."
    return 1
  fi

  local log_file="$WINGS_TMP_DIR/wings-direct.log"
  local pid=""
  if [[ "$EUID" -eq 0 ]]; then
    nohup "$WINGS_BIN" --config "$WINGS_CONFIG_DIR/config.yml" >>"$log_file" 2>&1 &
    pid=$!
  elif command -v sudo >/dev/null 2>&1; then
    nohup sudo "$WINGS_BIN" --config "$WINGS_CONFIG_DIR/config.yml" >>"$log_file" 2>&1 &
    pid=$!
  else
    warn "Cannot run 'sudo wings' because sudo is unavailable."
    return 1
  fi

  # Wings runs in the foreground, so keep it alive after the installer exits.
  sleep 2
  if kill -0 "$pid" 2>/dev/null; then
    log "Wings started directly with PID $pid; logs: $log_file"
    return 0
  fi
  warn "The direct Wings startup failed; see $log_file."
  return 1
}

restart_wings_service() {
  if [[ ! -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    warn "Wings has no node configuration; skipping the service restart."
    return 0
  fi
  if command -v systemctl >/dev/null 2>&1; then
    if systemctl restart wings; then
      return 0
    fi
    if systemctl start wings; then
      return 0
    fi
  fi
  # Launch the configured binary directly, equivalent to `sudo wings`;
  # do not use the service wrapper as the Wings fallback.
  warn "systemctl could not restart or start wings; trying 'sudo wings'."
  if start_wings_direct; then
    return 0
  fi
  warn "Wings could not be started or restarted."
  return 1
}

install_wings() {
  prepare_wings_dependencies
  make_work_dir
  build_wings
  write_wings_service
  if [[ "$WINGS_CONFIG_PREPARED" != 1 ]]; then
    configure_wings_node
  fi
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]]; then chmod 600 "$WINGS_CONFIG_DIR/config.yml"; fi
  if ! docker_daemon_ready; then
    if is_true "$AEGISONE_SKIP_SERVICES"; then
      die "Docker daemon is not accessible. Start Docker before installing Wings."
    fi

    if ! service_start docker || ! docker_daemon_ready; then
      die "Docker service could not be started. Wings requires a working Docker daemon."
    fi
  else
    log "Docker daemon is already running."
  fi
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    if ! is_true "$AEGISONE_SKIP_SERVICES"; then
      if command -v systemctl >/dev/null 2>&1; then
        if ! service_enable wings; then
          warn "Could not enable wings.service; trying the Wings startup fallback."
        fi
      else
        warn "systemctl is unavailable; trying the direct Wings fallback."
      fi
      if ! restart_wings_service; then
        die "Wings could not be started or restarted."
      fi
    fi
  else
    if ! is_true "$AEGISONE_SKIP_SERVICES" && command -v systemctl >/dev/null 2>&1; then
      systemctl disable wings 2>/dev/null || true
    fi
    warn "The Wings unit is installed but not enabled or started until a node configuration exists. Run wings configure, then systemctl enable --now wings."
  fi
}

is_development_version() {
  [[ "$1" == "canary" || "$1" == "develop" || "$1" == dev-* ]]
}

normalize_release_version() {
  local value="${1#v}"
  [[ "$value" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || return 1
  printf '%s' "$value"
}

version_newer() {
  local left="$1" right="$2"
  [[ "$left" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ && "$right" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || return 1
  local IFS=.
  local -a left_parts right_parts
  read -r -a left_parts <<< "$left"
  read -r -a right_parts <<< "$right"
  local index=""
  for index in 0 1 2; do
    if ((10#${left_parts[index]} > 10#${right_parts[index]})); then return 0; fi
    if ((10#${left_parts[index]} < 10#${right_parts[index]})); then return 1; fi
  done
  return 1
}

current_panel_version() {
  [[ -f "$PANEL_PATH/config/app.php" ]] || return 0
  sed -n "s/^[[:space:]]*'version'[[:space:]]*=>[[:space:]]*'\\([^']*\\)'.*/\\1/p" \
    "$PANEL_PATH/config/app.php" | head -n 1
}

wings_version_from_output() {
  printf '%s\n' "$1" | sed -n 's/^wings v//p' | head -n 1 | awk '{print $1}'
}

current_wings_version() {
  [[ -x "$WINGS_BIN" ]] || return 0
  local output=""
  output="$("$WINGS_BIN" version 2>/dev/null)" || return 0
  wings_version_from_output "$output"
}

release_manifest_value() {
  local file="$1"
  local key="$2"
  "$PHP_BIN" -r '
    $data = json_decode(file_get_contents($argv[1]), true);
    if (! is_array($data)) {
      exit(1);
    }
    echo isset($data[$argv[2]]) && is_string($data[$argv[2]]) ? $data[$argv[2]] : "";
  ' "$file" "$key"
}

github_releases_api_url() {
  local repository="$AEGISONE_GITHUB_REPOSITORY"
  if [[ "$repository" =~ ^https://github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)$ ]]; then
    printf 'https://api.github.com/repos/%s/%s/releases?per_page=100\n' "${BASH_REMATCH[1]}" "${BASH_REMATCH[2]}"
    return 0
  fi
  return 1
}

github_release_manifest() {
  local response="$1"
  local destination="$2"
  local architecture="$3"
  "$PHP_BIN" -r '
    $releases = json_decode(file_get_contents($argv[1]), true);
    if (! is_array($releases) || ! array_is_list($releases)) {
      exit(1);
    }
    $architecture = $argv[2];
    $result = [
        "panel" => "",
        "wings" => "",
        "panel_tag" => "",
        "wings_tag" => "",
    ];
    foreach (["panel", "wings"] as $component) {
        $pattern = $component === "panel"
            ? "/^(?:panel-)?v?([0-9]+\\.[0-9]+\\.[0-9]+)$/"
            : "/^(?:wings-)?v?([0-9]+\\.[0-9]+\\.[0-9]+)$/";
        $latest = null;
        $latest_tag = "";
        foreach ($releases as $release) {
            if (! is_array($release) || ! empty($release["draft"]) || ! empty($release["prerelease"])) {
                continue;
            }
            $tag = $release["tag_name"] ?? "";
            if (! is_string($tag) || ! preg_match($pattern, $tag, $matches)) {
                continue;
            }
            $assets = $release["assets"] ?? [];
            if (! is_array($assets)) {
                continue;
            }
            foreach ($assets as $asset) {
                $name = is_array($asset) ? ($asset["name"] ?? "") : "";
                if (! is_string($name)) {
                    continue;
                }
                $matches_asset = $component === "panel"
                    ? $name === "panel.tar.gz"
                    : $name === "wings_linux_" . $architecture;
                if ($matches_asset && ($latest === null || version_compare($matches[1], $latest, ">"))) {
                    $latest = $matches[1];
                    $latest_tag = $tag;
                    break;
                }
            }
        }
        if ($latest !== null) {
            $result[$component] = $latest;
            $result[$component . "_tag"] = $latest_tag;
        }
    }
    echo json_encode($result, JSON_UNESCAPED_SLASHES);
  ' "$response" "$architecture" > "$destination"
}

fetch_release_manifest() {
  local manifest="$WORK_DIR/releases.json"
  local api_url=""
  local github_metadata=0
  require_command curl
  if [[ -n "$AEGISONE_RELEASES_URL" ]]; then
    log "Checking the official Panel and Wings release manifest"
    if ! curl -fsSL --connect-timeout 10 --max-time 30 "$AEGISONE_RELEASES_URL" -o "$manifest"; then
      die "Could not download the official release manifest from $AEGISONE_RELEASES_URL."
    fi
  else
    if ! api_url="$(github_releases_api_url)"; then
      die "AEGISONE_GITHUB_REPOSITORY must be an HTTPS GitHub repository URL for automatic updates."
    fi
    github_metadata=1
    log "Checking GitHub releases for Panel and Wings in $AEGISONE_GITHUB_REPOSITORY"
    if ! curl -fsSL --connect-timeout 10 --max-time 30 \
      -H 'Accept: application/vnd.github+json' \
      -H 'X-GitHub-Api-Version: 2022-11-28' \
      "$api_url" -o "$WORK_DIR/github-releases.json"; then
      die "Could not download GitHub release metadata from $api_url."
    fi
    if ! github_release_manifest "$WORK_DIR/github-releases.json" "$manifest" "${GO_ARCH:-amd64}"; then
      die "The GitHub release metadata is not valid JSON."
    fi
  fi
  if ! RELEASE_PANEL_VERSION="$(release_manifest_value "$manifest" panel)"; then
    die "The official release manifest is not valid JSON."
  fi
  if ! RELEASE_WINGS_VERSION="$(release_manifest_value "$manifest" wings)"; then
    die "The official release manifest is not valid JSON."
  fi
  if ! RELEASE_PANEL_TAG="$(release_manifest_value "$manifest" panel_tag)"; then
    die "The official release manifest is not valid JSON."
  fi
  if ! RELEASE_WINGS_TAG="$(release_manifest_value "$manifest" wings_tag)"; then
    die "The official release manifest is not valid JSON."
  fi
  if ((github_metadata)) && [[ -z "$RELEASE_PANEL_VERSION" && -z "$RELEASE_WINGS_VERSION" ]]; then
    die "No GitHub releases with Panel or Wings artifacts were found in $AEGISONE_GITHUB_REPOSITORY."
  fi
  # Missing fields are handled by the component-specific validation below.
  # This keeps a Wings-only update usable with a partial mirror manifest.
}

download_update_artifact() {
  local url="$1"
  local destination="$2"
  curl -fsSL --connect-timeout 10 --max-time 180 "$url" -o "$destination"
}

verify_artifact_checksum() {
  local file="$1"
  local expected="${2:-}"
  [[ -n "$expected" ]] || return 0
  local actual=""
  actual="$(checksum_file "$file")" || return 1
  [[ "${actual,,}" == "${expected,,}" ]]
}

verify_panel_archive() {
  local archive="$1"
  local expected="$2"
  local directory="$WORK_DIR/panel-archive-check"
  rm -rf -- "$directory"
  mkdir -p -- "$directory"
  if ! tar -tzf "$archive" | awk '
    BEGIN { bad=0 }
    $0 ~ /^\// { bad=1 }
    { count=split($0, parts, "/"); for (i=1; i<=count; i++) if (parts[i] == "..") bad=1 }
    END { exit bad ? 1 : 0 }
  '; then
    warn "The Panel archive contains an unsafe path."
    return 1
  fi
  if ! tar -xzf "$archive" -C "$directory" config/app.php; then
    warn "The Panel archive does not contain config/app.php."
    return 1
  fi
  local actual=""
  actual="$(sed -n "s/^[[:space:]]*'version'[[:space:]]*=>[[:space:]]*'\\([^']*\\)'.*/\\1/p" \
    "$directory/config/app.php" | head -n 1)"
  [[ "$actual" == "$expected" ]] || {
    warn "The Panel archive contains version '${actual:-unknown}', expected '$expected'."
    return 1
  }
}

update_panel_from_archive() {
  local version="$1"
  local archive="$2"
  detect_web_user
  if [[ -n "$COMPOSER_BIN" ]]; then
    export PATH="$(dirname -- "$COMPOSER_BIN"):$PATH"
  fi
  if ! command -v composer >/dev/null 2>&1; then
    warn "Composer is required for the Panel upgrade but was not found on PATH."
    return 1
  fi

  log "Updating Panel to $version"
  # p:upgrade owns maintenance, extraction, migrations, and restarts. Passing
  # the preflighted local archive avoids a second, potentially different download.
  if ! panel_artisan p:upgrade --no-interaction --url="file://$archive" \
    --user="$WEB_USER" --group="$WEB_GROUP"; then
    panel_artisan up --no-interaction || warn "Could not bring the Panel back online after the failed upgrade."
    warn "Panel upgrade to $version failed."
    return 1
  fi
  panel_artisan up --no-interaction || warn "The Panel upgrade finished but 'artisan up' could not be run."
  set_panel_permissions || return 1
}

prepare_wings_candidate() {
  local version="$1"
  local url="$2"
  local architecture="${GO_ARCH:-amd64}"
  local candidate="$WORK_DIR/wings-$version"
  UPDATE_WINGS_CANDIDATE="$candidate"
  log "Downloading Wings $version for $architecture"
  if ! download_update_artifact "$url" "$candidate"; then
    warn "Could not download the Wings $version release artifact."
    return 1
  fi
  chmod 0755 "$candidate"
  if ! verify_artifact_checksum "$candidate" "${AEGISONE_UPDATE_WINGS_SHA256:-}"; then
    warn "The Wings release checksum did not match AEGISONE_UPDATE_WINGS_SHA256."
    return 1
  fi

  local reported=""
  if ! reported="$("$candidate" version 2>/dev/null)"; then
    warn "The downloaded Wings artifact is not an executable Wings binary."
    return 1
  fi
  reported="$(wings_version_from_output "$reported")"
  while [[ "$reported" == v* ]]; do reported="${reported#v}"; done
  if [[ "$reported" != "$version" ]]; then
    warn "The downloaded Wings binary reports version '$reported', expected '$version'."
    return 1
  fi
}

restore_wings_binary() {
  local backup="$WORK_DIR/wings.previous"
  local target_dir="$(dirname -- "$WINGS_BIN")"
  if [[ -f "$backup" ]]; then
    local restored="$target_dir/.wings.restored.$$"
    install -m 0755 "$backup" "$restored" && mv -f -- "$restored" "$WINGS_BIN"
  else
    rm -f -- "$WINGS_BIN"
  fi
}

install_wings_update() {
  local candidate="$1"
  local version="$2"
  [[ -x "$candidate" ]] || { warn "The prepared Wings update candidate is missing."; return 1; }
  [[ ! -L "$WINGS_BIN" ]] || { warn "Refusing to replace a symbolic-link Wings binary: $WINGS_BIN"; return 1; }
  local target_dir="$(dirname -- "$WINGS_BIN")"
  mkdir -p -- "$target_dir" || return 1
  if [[ -e "$WINGS_BIN" ]]; then
    cp -p -- "$WINGS_BIN" "$WORK_DIR/wings.previous" || {
      warn "Could not back up the current Wings binary."
      return 1
    }
  else
    rm -f -- "$WORK_DIR/wings.previous"
  fi

  local staged="$target_dir/.wings.update.$$"
  [[ ! -L "$staged" ]] || { warn "Refusing to write through a symbolic link: $staged"; return 1; }
  if ! install -m 0755 "$candidate" "$staged" || ! mv -f -- "$staged" "$WINGS_BIN"; then
    rm -f -- "$staged"
    restore_wings_binary || warn "Could not restore the previous Wings binary."
    warn "Could not install the updated Wings binary."
    return 1
  fi
  local installed_report=""
  if ! installed_report="$("$WINGS_BIN" version 2>/dev/null)"; then
    restore_wings_binary || warn "Could not restore the previous Wings binary."
    warn "The updated Wings binary failed its version check; the previous binary was restored."
    return 1
  fi
  installed_report="$(wings_version_from_output "$installed_report")"
  while [[ "$installed_report" == v* ]]; do installed_report="${installed_report#v}"; done
  if [[ "$installed_report" != "$version" ]]; then
    restore_wings_binary || warn "Could not restore the previous Wings binary."
    warn "The installed Wings binary reports '$installed_report', expected '$version'; the previous binary was restored."
    return 1
  fi
  log "Installed Wings $version."
  if ! is_true "$AEGISONE_SKIP_SERVICES"; then
    if ! restart_wings_service; then
      restore_wings_binary || warn "Could not restore the previous Wings binary."
      restart_wings_service || warn "The previous Wings binary could not be restarted either."
      warn "Wings $version was installed, but its service could not be restarted; the previous binary was restored."
      return 1
    fi
  fi
}

run_update() {
  if ! is_true "$AEGISONE_UPDATE_PANEL" && ! is_true "$AEGISONE_UPDATE_WINGS"; then
    die "Both AEGISONE_UPDATE_PANEL and AEGISONE_UPDATE_WINGS cannot be disabled."
  fi
  validate_install_paths
  local panel_files=0
  [[ -f "$PANEL_PATH/artisan" && -f "$PANEL_PATH/vendor/autoload.php" && -f "$PANEL_PATH/config/app.php" ]] && panel_files=1

  make_work_dir
  local need_manifest=0
  if is_true "$AEGISONE_UPDATE_PANEL" && ((panel_files == 1)) && [[ -z "$AEGISONE_UPDATE_PANEL_RELEASE" ]]; then
    need_manifest=1
  fi
  if is_true "$AEGISONE_UPDATE_WINGS" && [[ -z "$AEGISONE_UPDATE_WINGS_RELEASE" ]]; then
    need_manifest=1
  fi
  # An explicit Wings-only release needs neither PHP nor a manifest request.
  # Panel access and JSON manifest parsing still use the existing PHP runtime.
  local php_available=0
  if ((need_manifest)) || { is_true "$AEGISONE_UPDATE_PANEL" && ((panel_files == 1)); }; then
    if find_php; then
      php_available=1
    elif ((need_manifest)); then
      die "PHP CLI is required to read release metadata and upgrade the Panel."
    fi
  fi

  local panel_ready=0 panel_missing=0
  if ((panel_files == 1)) && is_true "$AEGISONE_UPDATE_PANEL"; then
    if ((php_available == 1)) && php_usable; then
      require_existing_panel
      panel_ready=1
    else
      panel_missing=1
      warn "The Panel PHP runtime is unavailable or incomplete; skipping the Panel update."
    fi
  elif is_true "$AEGISONE_UPDATE_PANEL"; then
    panel_missing=1
    warn "Panel was not found at $PANEL_PATH; skipping the Panel update. Use --wings-only for a Wings-only host."
  fi

  if ((need_manifest)); then
    fetch_release_manifest
  else
    log "Using explicitly selected release versions; no manifest request is needed."
  fi

  local panel_current="" wings_current="" panel_latest="" wings_latest=""
  local panel_explicit=0 wings_explicit=0
  local update_panel=0 update_wings=0 panel_update_error=0

  if is_true "$AEGISONE_UPDATE_PANEL" && ((panel_ready == 1)); then
    panel_current="$(current_panel_version)"
    if [[ -n "$AEGISONE_UPDATE_PANEL_RELEASE" ]]; then
      panel_explicit=1
      if ! panel_latest="$(normalize_release_version "$AEGISONE_UPDATE_PANEL_RELEASE")"; then
        die "AEGISONE_UPDATE_PANEL_RELEASE must be a full version such as 2.1.0."
      fi
    elif ! panel_latest="$(normalize_release_version "$RELEASE_PANEL_VERSION")"; then
      die "The official manifest did not provide a valid Panel release."
    fi

    if [[ "$panel_explicit" == 0 ]] && is_development_version "$panel_current" && \
      ! is_true "$AEGISONE_UPDATE_ALLOW_DEV"; then
      log "Panel is a canary/development build; skipping its automatic update. Set AEGISONE_UPDATE_ALLOW_DEV=1 to override."
    elif [[ "$panel_explicit" == 0 ]] && is_development_version "$panel_current" && \
      is_true "$AEGISONE_UPDATE_ALLOW_DEV"; then
      update_panel=1
    elif [[ -z "$panel_current" ]]; then
      update_panel=1
    elif [[ "$panel_current" == "$panel_latest" ]]; then
      log "Panel $panel_current is up to date."
    elif [[ "$panel_explicit" == 0 ]]; then
      if [[ ! "$panel_current" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        warn "Panel version '$panel_current' is not a stable release; skipping its automatic update."
      elif ! version_newer "$panel_latest" "$panel_current"; then
        log "Panel $panel_current is newer than release $panel_latest; skipping."
      else
        update_panel=1
      fi
    else
      update_panel=1
    fi
  fi

  if ((update_panel)) && [[ "$panel_current" =~ ^([0-9]+)\. ]]; then
    local panel_major="${BASH_REMATCH[1]}"
    if [[ "$panel_major" != "2" || "$panel_latest" != 2.* ]]; then
      warn "Panel $panel_current to $panel_latest crosses or leaves the supported 2.x upgrade path; skipping the Panel update. Follow the manual major-upgrade guide."
      update_panel=0
      panel_update_error=1
    fi
  fi

  if is_true "$AEGISONE_UPDATE_WINGS"; then
    wings_current="$(current_wings_version)"
    if [[ -n "$AEGISONE_UPDATE_WINGS_RELEASE" ]]; then
      wings_explicit=1
      if ! wings_latest="$(normalize_release_version "$AEGISONE_UPDATE_WINGS_RELEASE")"; then
        die "AEGISONE_UPDATE_WINGS_RELEASE must be a full version such as 1.12.0."
      fi
    elif ! wings_latest="$(normalize_release_version "$RELEASE_WINGS_VERSION")"; then
      die "The official manifest did not provide a valid Wings release."
    fi

    if [[ "$wings_explicit" == 0 ]] && is_development_version "$wings_current" && \
      ! is_true "$AEGISONE_UPDATE_ALLOW_DEV"; then
      log "Wings is a development build; skipping its automatic update. Set AEGISONE_UPDATE_ALLOW_DEV=1 to override."
    elif [[ "$wings_explicit" == 0 ]] && is_development_version "$wings_current" && \
      is_true "$AEGISONE_UPDATE_ALLOW_DEV"; then
      update_wings=1
    elif [[ -z "$wings_current" ]]; then
      update_wings=1
    elif [[ "$wings_current" == "$wings_latest" ]]; then
      log "Wings $wings_current is up to date."
    elif [[ "$wings_explicit" == 0 ]]; then
      if [[ ! "$wings_current" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        warn "Wings version '$wings_current' is not a stable release; skipping its automatic update."
      elif ! version_newer "$wings_latest" "$wings_current"; then
        log "Wings $wings_current is newer than release $wings_latest; skipping."
      else
        update_wings=1
      fi
    else
      update_wings=1
    fi
  fi

  if ((update_panel == 0 && update_wings == 0)); then
    if ((panel_update_error)); then
      die "The Panel release is outside the supported 2.x upgrade path."
    fi
    if ((panel_missing)); then
      die "The Panel update could not run because no installed Panel was found or its PHP runtime is unusable."
    fi
    log "No automatic updates are required."
    return 0
  fi

  # Download and validate every required artifact before changing either
  # component. A bad release therefore leaves the running installation intact.
  local panel_archive="" wings_url=""
  if ((update_panel)); then
    local panel_tag="panel-v$panel_latest"
    if ((panel_explicit == 0)) && [[ -n "$RELEASE_PANEL_TAG" ]]; then
      panel_tag="$RELEASE_PANEL_TAG"
    fi
    local panel_url="$AEGISONE_PANEL_RELEASE_BASE/$panel_tag/panel.tar.gz"
    panel_archive="$WORK_DIR/panel-$panel_latest.tar.gz"
    log "Downloading the Panel $panel_latest release artifact"
    if ! download_update_artifact "$panel_url" "$panel_archive"; then
      die "Could not download the Panel $panel_latest release artifact."
    fi
    if ! verify_artifact_checksum "$panel_archive" "${AEGISONE_UPDATE_PANEL_SHA256:-}"; then
      die "The Panel release checksum did not match AEGISONE_UPDATE_PANEL_SHA256."
    fi
    if ! verify_panel_archive "$panel_archive" "$panel_latest"; then
      die "The Panel release artifact failed validation."
    fi
  fi
  if ((update_wings)); then
    local wings_tag="wings-v$wings_latest"
    if ((wings_explicit == 0)) && [[ -n "$RELEASE_WINGS_TAG" ]]; then
      wings_tag="$RELEASE_WINGS_TAG"
    fi
    wings_url="$AEGISONE_WINGS_RELEASE_BASE/$wings_tag/wings_linux_${GO_ARCH:-amd64}"
    if ! prepare_wings_candidate "$wings_latest" "$wings_url"; then
      die "The Wings release artifact failed validation; no components were updated."
    fi
  fi

  # Composer is needed only for a Panel deployment. Resolve it after artifact
  # preflight and before entering the upgrade; a failure changes no component.
  if ((update_panel)); then
    detect_web_user
    ensure_composer
    if [[ -n "$COMPOSER_BIN" ]]; then
      export PATH="$(dirname -- "$COMPOSER_BIN"):$PATH"
    fi
    command -v composer >/dev/null 2>&1 || die "Composer is required for the Panel upgrade but was not found on PATH."
  fi

  local failed=0 panel_updated=0
  if ((panel_missing || panel_update_error)); then failed=1; fi
  if ((update_panel)); then
    if update_panel_from_archive "$panel_latest" "$panel_archive"; then
      panel_updated=1
    else
      failed=1
    fi
  fi
  if ((update_wings)); then
    if ! install_wings_update "$UPDATE_WINGS_CANDIDATE" "$wings_latest"; then
      failed=1
    fi
  fi
  if ((panel_updated)) && ! is_true "$AEGISONE_SKIP_SERVICES" && ! is_true "$AEGISONE_SKIP_HEALTH_CHECK"; then
    # Keep the existing health-check diagnostics, but do not prevent the
    # independent Wings update from being attempted.
    if ! (trap - EXIT; health_check_panel); then
      failed=1
    fi
  fi
  if ((failed)); then
    die "One or more AegisOne updates failed; inspect the diagnostics above."
  fi
  log "AegisOne update completed successfully."
}

remove_tree() {
  local path="$1"
  local remainder=""
  local current=""
  local component=""
  local -a components=()
  [[ -n "$path" && "$path" == /* && "$path" != "/" ]] || die "Refusing to remove a non-absolute or empty path."
  [[ "$path" != *$'\n'* && "$path" != *$'\r'* ]] || die "Refusing to remove a path containing a newline."

  # Check every component before removing anything. Canonicalizing a symlink and
  # then deleting the result would erase the symlink's target instead of the link.
  remainder="${path#/}"
  IFS='/' read -r -a components <<< "$remainder"
  for component in "${components[@]}"; do
    [[ -n "$component" && "$component" != "." && "$component" != ".." ]] || \
      die "Refusing to remove a path containing traversal or empty components."
    current+="/$component"
    [[ ! -L "$current" ]] || die "Refusing to remove a path containing a symbolic link: $current"
  done

  rm -rf -- "$path"
}

uninstall_aegisone() {
  require_root
  if [[ -z "$NGINX_CONFIG" ]]; then
    case "$OS_ID" in
      ubuntu|debian)
        NGINX_AVAILABLE_DIR="${NGINX_AVAILABLE_DIR:-/etc/nginx/sites-available}"
        NGINX_ENABLED_DIR="${NGINX_ENABLED_DIR:-/etc/nginx/sites-enabled}"
        NGINX_CONFIG="$NGINX_AVAILABLE_DIR/aegisone.conf"
        ;;
      *)
        NGINX_AVAILABLE_DIR="${NGINX_AVAILABLE_DIR:-/etc/nginx/conf.d}"
        NGINX_ENABLED_DIR="$NGINX_AVAILABLE_DIR"
        NGINX_CONFIG="$NGINX_AVAILABLE_DIR/aegisone.conf"
        ;;
    esac
  fi
  if ! is_true "$AEGISONE_ASSUME_YES"; then
    [[ -t 0 ]] || die "Uninstall requires confirmation. Re-run with --yes after reviewing the paths."
    read -r -p "Remove the AegisOne Panel and Wings installation? Type yes to continue: " answer
    [[ "$answer" == "yes" ]] || { log "Uninstall cancelled."; return 0; }
  fi

  if ! is_true "$AEGISONE_SKIP_SERVICES" && command -v systemctl >/dev/null 2>&1; then
    systemctl stop aegisone-queue.service aegisone-scheduler.timer wings 2>/dev/null || true
    systemctl disable aegisone-queue.service aegisone-scheduler.timer wings 2>/dev/null || true
  fi
  rm -f -- "$SYSTEMD_DIR/aegisone-queue.service" "$SYSTEMD_DIR/aegisone-scheduler.service" \
    "$SYSTEMD_DIR/aegisone-scheduler.timer" "$SYSTEMD_DIR/wings.service" "$WINGS_BIN"
  if [[ -n "$NGINX_CONFIG" ]]; then rm -f -- "$NGINX_CONFIG"; fi
  if [[ -n "$NGINX_ENABLED_DIR" ]]; then rm -f -- "$NGINX_ENABLED_DIR/aegisone.conf"; fi
  remove_tree "$PANEL_PATH"
  if is_true "$AEGISONE_REMOVE_WINGS_CONFIG"; then remove_tree "$WINGS_CONFIG_DIR"; fi
  if ! is_true "$AEGISONE_SKIP_SERVICES" && command -v systemctl >/dev/null 2>&1; then systemctl daemon-reload; fi
  log "AegisOne application files were removed. Database and server data were preserved."
}

print_plan() {
  log "Dry run: no clone, package, file, database, or service changes will be made."
  if [[ "$ACTION" != "uninstall" && "$ACTION" != "update" ]]; then
    if [[ -n "$SOURCE_DIR" ]]; then
      printf '  use existing source checkout %s\n' "$SOURCE_DIR"
    else
      printf '  git clone %s (ref %s)\n' "$AEGISONE_REPOSITORY" "$AEGISONE_REF"
    fi
  fi
  case "$ACTION" in
    panel|all)
      printf '  install Panel dependencies; npm ci; npm run build:production; composer install\n'
      printf '  configure MariaDB, Redis, .env, migrations, administrator, nginx, queue, and scheduler\n'
      ;;
  esac
  case "$ACTION" in
    wings|all)
      printf '  install Wings build dependencies; go build; install Docker and wings.service\n'
      printf '  configure the Wings node (credentials required unless explicitly unconfigured)\n'
      ;;
    local-node)
      printf '  require an existing Panel; create or reuse the local location and node\n'
      printf '  configure Wings from the Panel and start the local node\n'
      ;;
    update)
      printf '  check official Panel and Wings releases and update both when newer\n'
      ;;
  esac
  if [[ "$ACTION" == "uninstall" ]]; then printf '  remove AegisOne application files after confirmation\n'; fi
}

main() {
  local interactive_all=0
  parse_args "$@"
  if is_true "$AEGISONE_DRY_RUN"; then
    print_plan
    return 0
  fi

  if [[ "$ACTION" == "clone-only" ]]; then
    prepare_source
    return 0
  fi

  require_root
  detect_system

  if [[ "$ACTION" == "uninstall" ]]; then
    uninstall_aegisone
    return 0
  fi

  # These actions operate on an existing installation and must not trigger the
  # Panel/Wings installation prompts or the combined-installation flow.
  if [[ "$ACTION" == "local-node" ]]; then
    run_local_node
    return 0
  fi
  if [[ "$ACTION" == "update" ]]; then
    run_update
    return 0
  fi

  # A combined interactive installation must not require Wings credentials
  # before the user has had a chance to decline the Wings phase.
  if [[ "$ACTION" == "all" ]] && ! is_true "$AEGISONE_NONINTERACTIVE" && \
    ! is_true "$AEGISONE_ASSUME_YES" && [[ -t 0 ]]; then
    interactive_all=1
  fi

  prompt_for_settings
  if [[ "$interactive_all" == 1 ]]; then
    validate_settings panel
  else
    prompt_for_wings_settings
    validate_settings
  fi

  make_work_dir
  prepare_source

  if [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then
    install_panel
  fi

  case "$ACTION" in
    panel)
      ;;
    wings)
      WINGS_INSTALL_CONFIRMED=1
      install_wings
      ;;
    all)
      if [[ "$interactive_all" == 1 ]]; then
        if confirm_wings_install; then
          prompt_for_wings_settings
          validate_settings wings
          WINGS_INSTALL_CONFIRMED=1
          install_wings
        else
          log "Panel installation is complete; Wings was not installed."
        fi
      else
        WINGS_INSTALL_CONFIRMED=1
        install_wings
      fi
      ;;
  esac

  if [[ "$WINGS_INSTALL_CONFIRMED" == 1 && ! -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    warn "Installation finished with Wings node configuration pending. Enable and start wings.service after running wings configure."
  elif [[ "$ACTION" == "all" && "$WINGS_INSTALL_CONFIRMED" == 0 ]]; then
    log "Panel installation completed successfully; Wings installation was skipped."
  else
    log "Installation completed successfully."
  fi
  if [[ "$ACTION" == "panel" || "$ACTION" == "all" ]]; then
    printf 'Panel URL: %s\n' "$PANEL_URL"
    if ! is_true "$AEGISONE_SKIP_ARTISAN" && is_true "$AEGISONE_CREATE_ADMIN"; then
      printf 'Administrator: %s\n' "$PANEL_ADMIN_EMAIL"
      if [[ -n "$PANEL_ADMIN_PASSWORD" ]]; then printf 'Initial administrator password: %s\n' "$PANEL_ADMIN_PASSWORD"; fi
    fi
  fi
  if [[ "$WINGS_INSTALL_CONFIRMED" == 1 ]]; then
    printf 'Wings binary: %s\nWings configuration: %s/config.yml\n' "$WINGS_BIN" "$WINGS_CONFIG_DIR"
  fi
}

main "$@"
