#!/usr/bin/env bash
# Proves that the newest backup can be used: puts it in a new database, looks at it and drops that database.
# The database of the app is not changed. Use: deploy/restore-test.sh
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"

test_database=""

finish() {
    local status=$?
    trap - EXIT
    # Set only after this script has made the database itself.
    if [ -n "$test_database" ] && ! dropdb --no-password --maintenance-db="$PGDATABASE" "$test_database"; then
        say "Drop it by hand: dropdb $test_database"
        status=1
    fi
    [ "$status" -eq 0 ] || say "The restore test FAILED."
    exit "$status"
}

count() {
    psql --no-password --no-psqlrc --tuples-only --no-align --dbname="$test_database" --command="$1"
}

main() {
    local file name expected found migrations
    need_app_user
    need_tools psql pg_restore createdb dropdb df awk
    use_database
    use_backup_dir
    need_disk "$BACKUP_DIR"

    file="$(list_backups | tail -n 1)"
    [ -n "$file" ] || fail "There is no backup of $PGDATABASE in $BACKUP_DIR."
    expected="$(pg_restore --list "$file" | grep -c ' TABLE public ')" || fail "The file $file cannot be read."

    name="${PGDATABASE}_test_$(date +%s)"
    createdb --no-password --maintenance-db="$PGDATABASE" --template=template0 "$name" \
        || fail "No test database could be made. The database user needs the right CREATEDB."
    test_database="$name"

    pg_restore --no-password --no-owner --no-privileges --exit-on-error --dbname="$test_database" "$file"

    found="$(count "SELECT count(*) FROM pg_tables WHERE schemaname = 'public'")"
    migrations="$(count 'SELECT count(*) FROM migrations')"
    [ "$found" -eq "$expected" ] || fail "The backup has $expected tables, but $found came back."
    [ "$migrations" -gt 0 ] || fail "The table of migrations is empty."

    say "The restore test is OK: $(basename "$file"), $found tables, $(count 'SELECT count(*) FROM users') users, $(count 'SELECT count(*) FROM businesses') businesses."
}

trap finish EXIT
main "$@"
