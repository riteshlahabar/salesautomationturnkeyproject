#!/usr/bin/env bash
# Puts older code back. The database is not changed.
# Use: deploy/rollback.sh [commit]     without a commit: the code from before the last deploy
set -Eeuo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib/common.sh"
source "$(dirname "${BASH_SOURCE[0]}")/lib/app.sh"

STEP="Checks before the start"

finish() {
    local status=$?
    trap - EXIT
    release_lock
    [ "$status" -eq 0 ] || say "The rollback STOPPED at: $STEP. Put the error right and run it again."
    exit "$status"
}

# Bash has read this whole function before git changes the file.
main() {
    local wanted="${1:-}" target current migrations
    [ $# -le 1 ] || fail "Use: deploy/rollback.sh [commit]"
    cd "$APP_DIR"
    need_app_user
    need_tools git php composer curl df awk
    take_lock
    need_env_values
    need_disk "$APP_DIR"
    need_clean_code

    if [ -z "$wanted" ]; then
        [ -f "$STATE_DIR/previous-commit" ] || fail "No earlier deploy is known. Give a commit from: git log --oneline"
        wanted="$(cat "$STATE_DIR/previous-commit")"
    fi
    target="$(git rev-parse --verify --quiet --end-of-options "$wanted^{commit}")" || fail "There is no commit '$wanted'."
    git merge-base --is-ancestor "$target" HEAD || fail "The commit $wanted is not older than the code that runs now."
    current="$(git rev-parse HEAD)"

    step "Put the old code back: $(git log -1 --format='%h %s' "$target")"
    stop_visitors
    git reset --keep --quiet "$target"

    install_code
    prepare_app
    check_app

    say ""
    say "The old code runs again. The next deploy.sh takes the newest code of GitHub, so correct that first."
    migrations="$(git diff --name-only --diff-filter=A "$target" "$current" -- '*database/migrations/*')"
    if [ -n "$migrations" ]; then
        say "The database still has these changes, as far as they were made. Most do no harm to older code:"
        say "$migrations"
        say "If a page does not work because of them, see 'Restore the database' in deploy/README.md."
    fi
    exit 0
}

trap finish EXIT
main "$@"
