#!/usr/bin/env bash
# Replaces ALL data of the app by a backup. Work done after that backup is lost. It asks before it starts.
# Use: deploy/restore-database.sh <file.dump>
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"

sql=""
paused=no

finish() {
    local status=$?
    trap - EXIT
    [ -z "$sql" ] || rm -f "$sql"
    [ "$paused" = no ] || php artisan up || say "The app is still paused. Start it with: php artisan up"
    release_lock
    [ "$status" -eq 0 ] || say "The restore STOPPED. The database was not changed."
    exit "$status"
}

need_stopped_worker() {
    need_tools pgrep
    ! pgrep -u "$(id -u)" -f 'artisan queue:work' >/dev/null \
        || fail "The queue worker runs. Stop it first, as root: systemctl stop <name>-worker"
}

# One file, so that all of it can run in one transaction: everything or nothing.
write_sql() {
    cat <<'SQL'
SET lock_timeout = '30s';
SET client_min_messages = warning;
DO $$
DECLARE one text;
BEGIN
    FOR one IN SELECT format('%I.%I', schemaname, tablename) FROM pg_tables WHERE schemaname = 'public' LOOP
        EXECUTE 'DROP TABLE ' || one || ' CASCADE';
    END LOOP;
END $$;
SQL
    pg_restore --no-owner --no-privileges --file=- "$1"
}

main() {
    local file="${1:-}" answer
    [ $# -eq 1 ] || fail "Use: deploy/restore-database.sh <file.dump>"
    [ -f "$file" ] || fail "There is no file $file."
    file="$(cd "$(dirname "$file")" && pwd)/$(basename "$file")"
    cd "$APP_DIR"
    need_app_user
    need_tools php psql pg_dump pg_restore df awk
    use_database
    use_backup_dir
    pg_restore --list "$file" | grep -c ' TABLE DATA public migrations ' >/dev/null \
        || fail "$file is not a complete backup of this app."
    need_stopped_worker
    take_lock

    say "This replaces ALL data in the database '$PGDATABASE' by $(basename "$file")."
    say "Work done after that backup is lost. Type the name of the database to go on:"
    IFS= read -r answer || answer=""
    [ "$answer" = "$PGDATABASE" ] || fail "The name is not right."

    say "== Save the database as it is now"
    paused=yes
    php artisan down --retry=60
    deploy/backup.sh --keep-all

    say "== Put the backup back"
    umask 077
    sql="$(mktemp "$BACKUP_DIR/restore.XXXXXX")"
    write_sql "$file" >"$sql"
    psql --no-password --no-psqlrc --quiet --single-transaction --set=ON_ERROR_STOP=1 --output=/dev/null --file="$sql"

    say "The database is as it was in $(basename "$file")."
    say "Now, as root: systemctl start <name>-worker. Then: php artisan health:check"
}

trap finish EXIT
main "$@"
