#!/usr/bin/env bash
# Puts the newest code of the branch on the server. Use: deploy/deploy.sh
# It stops at the first error and says how to go back.
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"
source "$(dirname "${BASH_SOURCE[0]}")/lib/app.sh"

STEP="Checks before the start"
previous=""
backup=""
paused=no
changed=no

finish() {
    local status=$?
    trap - EXIT
    release_lock
    [ "$status" -ne 0 ] || exit 0

    say ""
    say "The deploy STOPPED at: $STEP"
    if [ "$changed" = no ]; then
        [ "$paused" = no ] || php artisan up || true
        say "The code and the database were not changed."
    else
        say "Visitors may see 'Service Unavailable' until this is put right."
        say "Put the error right and run deploy/deploy.sh again, or go back to the old code:"
        say "  deploy/rollback.sh $previous"
        say "Only if the old code does not work with the database after that, and only then:"
        say "  deploy/restore-database.sh $backup"
        say "That also removes all work done since the backup."
    fi
    exit "$status"
}

check_before() {
    need_app_user
    need_tools git php composer pg_dump pg_restore curl df awk
    [ -f vendor/autoload.php ] || fail "The first install is not finished. See deploy/README.md."
    take_lock
    need_env_values
    use_backup_dir
    need_disk "$APP_DIR"
    need_clean_code
    git rev-parse --abbrev-ref '@{upstream}' >/dev/null 2>&1 || fail "This branch has no branch on GitHub to follow."
    git fetch --quiet
    git merge-base --is-ancestor HEAD '@{upstream}' || fail "The server has commits that GitHub does not have."
}

# The bash program has read this whole function before git changes the file.
main() {
    [ $# -eq 0 ] || fail "Use: deploy/deploy.sh"
    cd "$APP_DIR"
    check_before
    previous="$(git rev-parse HEAD)"

    step "Save the database"
    backup="$(deploy/backup.sh)"
    say "$backup"
    backup="$(printf '%s\n' "$backup" | sed -n 's/^Backup: //p')"

    step "Get the new code"
    paused=yes
    stop_visitors
    git pull --ff-only --quiet
    git log --oneline "$previous..HEAD"
    if [ "$(git rev-parse HEAD)" != "$previous" ]; then
        changed=yes
        printf '%s\n' "$previous" >"$STATE_DIR/previous-commit"
    elif [ -f "$STATE_DIR/previous-commit" ]; then
        # The same code again, for example after an error: "back" is still the code from before it.
        previous="$(cat "$STATE_DIR/previous-commit")"
    fi

    install_code
    step "Change the database"
    changed=yes
    php artisan migrate --force
    prepare_app
    check_app

    say ""
    say "The deploy is done: $(git log -1 --format='%h %s')"
    exit 0
}

trap finish EXIT
main "$@"
