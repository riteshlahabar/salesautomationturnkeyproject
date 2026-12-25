#!/usr/bin/env bash
# Saves the database in BACKUP_DIR and keeps the newest BACKUP_KEEP files.
# Use: deploy/backup.sh [--keep-all]
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"

part=""
trap '[ -z "$part" ] || rm -f "$part"' EXIT

main() {
    local keep file old
    case "${1:-}" in
        '' | --keep-all) ;;
        *) fail "Use: deploy/backup.sh [--keep-all]" ;;
    esac

    need_app_user
    need_tools pg_dump pg_restore df awk
    use_database
    use_backup_dir
    keep="$(env_value BACKUP_KEEP)"
    [[ "$keep" =~ ^[1-9][0-9]{0,2}$ ]] || fail "BACKUP_KEEP in .env must be a number from 1 to 999."
    need_disk "$BACKUP_DIR"

    # Only the owner may read the files: they hold the data of all clients.
    umask 077
    file="$BACKUP_DIR/$PGDATABASE-$(TZ=IST-5:30 date +%Y%m%d-%H%M%S).dump"
    [ ! -e "$file" ] || fail "$file is already there. Try again in a second."
    part="$file.part"

    pg_dump --no-password --format=custom --file="$part" || fail "The backup failed. The older backups are untouched."
    pg_restore --list "$part" | grep -c ' TABLE DATA public migrations ' >/dev/null \
        || fail "The backup cannot be read or is not complete. The older backups are untouched."
    mv "$part" "$file"
    part=""
    say "Backup: $file"

    [ "${1:-}" != --keep-all ] || return 0
    list_backups | head -n "-$keep" | while IFS= read -r old; do
        rm -f "$old"
        say "Deleted: $old"
    done
}

main "$@"
