# Steps that deploy.sh and rollback.sh share. Not a script to run.
# shellcheck shell=bash

QUEUE_RETRY_AFTER=1860

step() {
    STEP="$1"
    say "== $STEP"
}

need_env_values() {
    local name value
    for name in APP_NAME APP_KEY APP_URL DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD BACKUP_DIR; do
        value="$(env_value "$name")"
        [ -n "$value" ] || fail "$name is empty in .env."
        case "$value" in *'<'*) fail "$name in .env still has the example text." ;; esac
    done

    value="$(env_value APP_ENV)"
    [ "$value" = production ] || [ "$value" = staging ] || fail "APP_ENV must be production or staging in .env."
    [ "$(env_value APP_DEBUG)" = false ] || fail "APP_DEBUG must be false in .env, or errors show secrets to visitors."
    [ "$(env_value QUEUE_CONNECTION)" = database ] || fail "QUEUE_CONNECTION must be database in .env."

    value="$(env_value DB_QUEUE_RETRY_AFTER)"
    [[ "$value" =~ ^[0-9]+$ ]] && [ "$value" -ge "$QUEUE_RETRY_AFTER" ] \
        || fail "DB_QUEUE_RETRY_AFTER must be $QUEUE_RETRY_AFTER or more in .env, or long jobs start twice."

    case "$(env_value APP_URL)" in
        https://* | http://127.0.0.1:* | http://localhost:*) ;;
        *) fail "APP_URL must start with https:// in .env." ;;
    esac
    [ -n "$(env_value ANTHROPIC_API_KEY)" ] || say "Note: ANTHROPIC_API_KEY is empty, so no AI work is done."
}

need_clean_code() {
    [ -z "$(git -C "$APP_DIR" status --porcelain)" ] \
        || fail "Files were changed on the server. Look at them with: git -C $APP_DIR status"
}

# The cached settings hold the passwords of .env, so other users of the server must not read them.
close_private_folders() {
    chmod 600 "$ENV_FILE"
    chmod 700 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
}

# Visitors see "503" and the worker takes no new job. A broken app cannot be asked, so this may fail.
stop_visitors() {
    php artisan down --retry=60 --render=errors::503 || say "Note: the app could not be paused."
}

install_code() {
    step "Install the PHP packages"
    # Only the files are removed: cache:clear would also remove the locks that stop a job from running twice.
    rm -f "$APP_DIR"/bootstrap/cache/*.php
    composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader
}

prepare_app() {
    step "Copy the files of the admin panel"
    php artisan filament:assets --quiet

    step "Save settings, routes, events and pages for speed"
    php artisan config:cache
    php artisan route:cache
    php artisan event:cache
    php artisan view:cache
    close_private_folders

    step "Tell the queue worker to start again with this code"
    php artisan queue:restart

    php artisan up
}

check_app() {
    step "Check the app"
    local url code try answer
    url="$(env_value APP_URL)"
    code="$(curl --silent --output /dev/null --max-time 20 --write-out '%{http_code}' "$url/up" || true)"
    [ "$code" = 200 ] || fail "$url/up answers $code and not 200. See storage/logs and the nginx log."

    # The worker needs a moment to come back.
    for try in 1 2 3 4 5 6 7 8 9; do
        if answer="$(php artisan health:check --only=database,worker,disk)"; then
            say "$answer"
            return
        fi
        [ "$try" -eq 9 ] || sleep 10
    done

    say "$answer"
    fail "The app answers, but the check above is not ok."
}
