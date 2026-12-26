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
  bash installer.sh clone-only [/path/to/checkout]
  sudo bash installer.sh uninstall --yes

Actions may also be selected with --panel, --wings, --all, --clone-only,
or --uninstall. With no action, an interactive menu is shown on a terminal.
Combined interactive installs ask for confirmation after Panel and before Wings.

Important environment variables:
  AEGISONE_REPOSITORY  Git repository URL (default: the Aegis-One repository)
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
  AEGISONE_ALLOW_UNCONFIGURED_WINGS=1  Install Wings without node credentials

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
      panel|wings|all|uninstall|clone-only)
        select_action "$1"
        shift
        ;;
      --panel) select_action panel; shift ;;
      --wings) select_action wings; shift ;;
      --all) select_action all; shift ;;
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
      printf 'Select an installation action:\n  1) Panel\n  2) Wings\n  3) Panel and Wings\n  4) Clone only\n  5) Uninstall Panel & Wings\n'
      read -r -p 'Action [1]: ' ACTION
      ACTION="${ACTION:-1}"
      case "$ACTION" in
        1|panel) ACTION="panel" ;;
        2|wings) ACTION="wings" ;;
        3|all) ACTION="all" ;;
        4|clone-only) ACTION="clone-only" ;;
        5|uninstall) ACTION="uninstall" ;;
        *) die "Invalid menu selection: $ACTION" ;;
      esac
    else
      usage >&2
      die "An action is required when input is not a terminal."
    fi
  fi

  case "$ACTION" in
    panel|wings|all|uninstall|clone-only) ;;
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

prepare_wings_dependencies() {
  install_base_packages
  ensure_go
  if is_true "$AEGISONE_INSTALL_DEPS"; then
    setup_docker_repository
    package_install docker-ce docker-ce-cli containerd.io
  fi
}

service_start() {
  is_true "$AEGISONE_SKIP_SERVICES" && return 0
  require_command systemctl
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
    remove_tree "$destination"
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
      systemctl restart nginx
    else
      systemctl restart nginx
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
  local attempt=""
  for attempt in {1..30}; do
    if curl -fsSL --connect-timeout 5 --max-time 15 "$health_url" >/dev/null 2>&1; then
      return 0
    fi
    sleep 1
  done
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

install_wings() {
  prepare_wings_dependencies
  make_work_dir
  build_wings
  write_wings_service
  configure_wings_node
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]]; then chmod 600 "$WINGS_CONFIG_DIR/config.yml"; fi
  if ! service_start docker; then
    die "Docker service could not be found or started. Wings requires Docker."
  fi
  if [[ -s "$WINGS_CONFIG_DIR/config.yml" ]]; then
    service_enable wings
    if ! is_true "$AEGISONE_SKIP_SERVICES"; then systemctl restart wings; fi
  else
    if ! is_true "$AEGISONE_SKIP_SERVICES"; then systemctl disable wings 2>/dev/null || true; fi
    warn "The Wings unit is installed but not enabled or started until a node configuration exists. Run wings configure, then systemctl enable --now wings."
  fi
}

remove_tree() {
  local path="$1"
  local canonical=""
  [[ -n "$path" && "$path" == /* ]] || die "Refusing to remove a non-absolute or empty path."
  if command -v realpath >/dev/null 2>&1; then
    canonical="$(realpath -m -- "$path")"
  else
    canonical="$path"
  fi
  [[ -n "$canonical" && "$canonical" != "/" && "$canonical" != "//" && "$canonical" != "." ]] || die "Refusing to remove an unsafe path."
  case "$canonical" in
    */../*|*/..|*/./*|*/.) die "Refusing to remove a path containing traversal components." ;;
  esac
  rm -rf -- "$canonical"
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
  if [[ "$ACTION" != "uninstall" ]]; then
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
