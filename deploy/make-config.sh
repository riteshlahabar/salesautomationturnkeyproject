#!/usr/bin/env bash
# Fills in deploy/templates for one copy of the app. It only writes files in storage/app/deploy/config;
# root looks at them and puts them in place by hand.
# Use: deploy/make-config.sh <name> <domain>     for example: deploy/make-config.sh autosales sales.example.com
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"

main() {
    local name="${1:-}" domain="${2:-}" php out file
    [ $# -eq 2 ] || fail "Use: deploy/make-config.sh <name> <domain>"
    [[ "$name" =~ ^[a-z][a-z0-9-]{1,30}$ ]] || fail "The name must be 2 to 31 small letters, digits and -."
    [[ "$domain" =~ ^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$ ]] \
        || fail "The domain must look like sales.example.com, in small letters and without https://."
    [[ "$APP_DIR" =~ ^/[A-Za-z0-9/._-]+$ ]] || fail "The app folder may only have letters, digits, - . and _ in its path."
    need_app_user
    need_tools php
    use_backup_dir

    php="$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')"
    out="$STATE_DIR/config"
    mkdir -p "$out"

    for file in "$APP_DIR"/deploy/templates/*; do
        sed -e "s|__NAME__|$name|g" \
            -e "s|__DOMAIN__|$domain|g" \
            -e "s|__APP_DIR__|$APP_DIR|g" \
            -e "s|__USER__|$(id -un)|g" \
            -e "s|__BACKUP_DIR__|$BACKUP_DIR|g" \
            -e "s|__PHP__|$php|g" \
            "$file" >"$out/$(basename "$file")"
    done

    say "Files for '$name' (user $(id -un), PHP $php) are in $out:"
    ls "$out"
}

main "$@"
