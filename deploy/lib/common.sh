# Shared by the scripts in deploy/. Not a script to run.
# shellcheck shell=bash

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="$APP_DIR/.env"
STATE_DIR="$APP_DIR/storage/app/deploy"
LOCK_DIR="$STATE_DIR/lock"
MIN_FREE_MB=2048

say() { printf '%s\n' "$*"; }

fail() {
    printf 'ERROR: %s\n' "$*" >&2
    exit 1
}

need_tools() {
    local tool
    for tool in "$@"; do
        command -v "$tool" >/dev/null 2>&1 || fail "The program '$tool' is not installed."
    done
}

# Files made by root cannot be changed by the app later, so every script runs as the owner of .env.
need_app_user() {
    [ "$(id -u)" -ne 0 ] || fail "Do not run this as root. Change to the app's own user first."
    [ -f "$ENV_FILE" ] || fail "There is no .env in $APP_DIR."
    [ -O "$ENV_FILE" ] || fail "The file .env belongs to another user. Change to the app's own user first."
}

need_disk() {
    local free
    free="$(df -Pm "$1" | awk 'NR == 2 { print $4 }')"
    [ "$free" -ge "$MIN_FREE_MB" ] || fail "Only $free MB free in $1. At least $MIN_FREE_MB MB are needed."
}

# Prints one value of .env, or nothing. It never runs the file. Values it could read wrongly are refused.
env_value() {
    local name="$1" lines value
    lines="$(grep -E "^[[:space:]]*(export[[:space:]]+)?${name}[[:space:]]*=" "$ENV_FILE" | tr -d '\r' || true)"
    [ "$(printf '%s' "$lines" | grep -c '' || true)" -le 1 ] || fail "$name is in .env more than once."

    value="${lines#*=}"
    value="$(printf '%s' "$value" | sed -E 's/^[[:space:]]+//; s/[[:space:]]+$//')"

    case "$value" in
        \"*\" | \'*\') value="${value:1:${#value}-2}" ;;
        *) value="$(printf '%s' "$value" | sed -E 's/(^|[[:space:]]+)#.*$//')" ;;
    esac

    case "$value" in
        *[\"\'\\\$]*) fail "$name in .env has a quote, a backslash or a dollar sign. Choose a value without them." ;;
    esac

    printf '%s' "$value"
}

# Gives the PostgreSQL programs their login by environment, never on the command line.
use_database() {
    local url
    url="$(env_value DB_URL)"
    [ -z "$url" ] || fail "DB_URL is set in .env. Use DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD."

    PGHOST="$(env_value DB_HOST)"
    PGPORT="$(env_value DB_PORT)"
    PGDATABASE="$(env_value DB_DATABASE)"
    PGUSER="$(env_value DB_USERNAME)"
    PGPASSWORD="$(env_value DB_PASSWORD)"
    PGCONNECT_TIMEOUT=10
    export PGHOST PGPORT PGDATABASE PGUSER PGPASSWORD PGCONNECT_TIMEOUT

    [ -n "$PGHOST" ] && [ -n "$PGUSER" ] || fail "DB_HOST or DB_USERNAME is empty in .env."
    [[ "$PGDATABASE" =~ ^[a-z][a-z0-9_]{0,39}$ ]] \
        || fail "DB_DATABASE must be 1 to 40 small letters, digits and _."
}

use_backup_dir() {
    BACKUP_DIR="$(env_value BACKUP_DIR)"

    case "$BACKUP_DIR" in
        /*) ;;
        *) fail "BACKUP_DIR in .env must be a full path that starts with /." ;;
    esac
    case "$BACKUP_DIR/" in
        "$APP_DIR"/*) fail "BACKUP_DIR must be outside the app folder." ;;
    esac

    [ -d "$BACKUP_DIR" ] && [ -w "$BACKUP_DIR" ] || fail "The folder $BACKUP_DIR is missing or not writable."
}

# The backups of this database only, oldest first: the name ends with the date and time.
list_backups() {
    find "$BACKUP_DIR" -maxdepth 1 -type f \
        -name "$PGDATABASE-[0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9]-[0-9][0-9][0-9][0-9][0-9][0-9].dump" | sort
}

# One deploy, rollback or restore at a time.
take_lock() {
    mkdir -p "$STATE_DIR"
    chmod 700 "$STATE_DIR"
    mkdir "$LOCK_DIR" 2>/dev/null \
        || fail "Another deploy, rollback or restore is running. If you are sure that none is: rmdir $LOCK_DIR"
    HAS_LOCK=yes
}

release_lock() {
    [ "${HAS_LOCK:-no}" = no ] || rmdir "$LOCK_DIR"
    HAS_LOCK=no
}
