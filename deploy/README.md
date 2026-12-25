# Put the app on a server

The short steps are in [docs/deploy-steps.md](../docs/deploy-steps.md). Here are the details.
Nothing here runs by itself: a person types every command.

Words in `<...>` are yours to fill in. `<name>` is one short name for this copy, for example
`autosales`. It becomes the Linux user, the folder `/var/www/<name>`, the PHP pool, the nginx
file, the worker `<name>-worker` and the cron file. So nothing of another project is touched.

| File | Job |
|---|---|
| `deploy.sh` | newest code on the server, with backup and check |
| `rollback.sh` | older code back; the database stays |
| `backup.sh` | save the database |
| `restore-test.sh` | prove that the newest backup works |
| `restore-database.sh` | replace all data by a backup; asks first |
| `make-config.sh` | fill in `templates/` for one copy |
| `env.production.example` | the `.env` of a server |

Every script runs as the user `<name>`, never as root, and stops at the first error.

## First install

Needed: PHP 8.3 (`fpm cli pgsql mbstring xml curl zip intl bcmath gd`), Composer, git, PostgreSQL,
nginx, certbot. Look first, install only what is missing, and do not change the version of
anything that is there: other projects use it.

**1. Look (root).** Each line must show "No such file" or nothing. If not, choose another name.

    ls -d /var/www/<name> /etc/nginx/sites-available/<name> /etc/systemd/system/<name>-worker.service
    id <name>; sudo -u postgres psql -l | grep <name>
    php -v; composer -V; psql --version; free -h; df -h /

**2. DNS.** Add an A record for `<domain>` to this server.

**3. User, folders, database (root).** `createuser` asks for a new password; make one with
`openssl rand -hex 24`. In `<database>` use `_` in place of `-`. CREATEDB is only for the restore test.

    adduser --disabled-password --gecos "" <name>
    install -d -o <name> -g <name> /var/www/<name>
    install -d -o <name> -g <name> -m 700 /var/backups/<name>
    sudo -u postgres createuser --pwprompt --createdb <database user>
    sudo -u postgres createdb --owner=<database user> <database>
    sudo -u postgres psql -c 'REVOKE CONNECT ON DATABASE <database> FROM PUBLIC'

**4. Code (as `<name>`: `su - <name>`).** BACKUP_DIR is `/var/backups/<name>`.

    git clone <address of the repository> /var/www/<name>
    cd /var/www/<name>
    cp deploy/env.production.example .env && chmod 600 .env
    nano .env
    composer install --no-dev --optimize-autoloader
    php artisan key:generate --force
    php artisan migrate --seed --force
    deploy/make-config.sh <name> <domain>

**5. PHP, website, HTTPS, worker, cron (root).** Read the four files first. The test comes before
each reload: if a test shows an error, do not reload, and remove the new file. For another PHP version
than 8.3, change it in the paths.

    cd /var/www/<name>/storage/app/deploy/config
    cp php-fpm.conf /etc/php/8.3/fpm/pool.d/<name>.conf
    php-fpm8.3 -t && systemctl reload php8.3-fpm
    cp nginx.conf /etc/nginx/sites-available/<name>
    ln -s /etc/nginx/sites-available/<name> /etc/nginx/sites-enabled/<name>
    nginx -t && systemctl reload nginx
    certbot --nginx --redirect -d <domain>
    cp worker.service /etc/systemd/system/<name>-worker.service
    systemctl daemon-reload && systemctl enable --now <name>-worker
    cp cron /etc/cron.d/<name> && chmod 644 /etc/cron.d/<name>

**6. Finish (as `<name>`).**

    cd /var/www/<name>
    php artisan admin:create-first
    deploy/deploy.sh

## Why systemd and not PM2 for the worker

PM2 on this server is one shared program of root. Under it the worker would be root too, or need
extra settings, and a `pm2 kill` or `pm2 save` for another project would reach it. The systemd
unit has its own user, memory limit and start at boot, and touches no PM2 process.

- See it: `systemctl status <name>-worker`, `journalctl -u <name>-worker -n 50`
- `deploy.sh` restarts it by `queue:restart`: it finishes its job first. A stop by hand can take
  up to 31 minutes for the same reason.
- There is one worker: an Excel file goes before waiting research, but not before a job that
  already runs (at most 30 minutes).

## Update

`deploy/deploy.sh` checks first: right user, no changed files, `.env` complete, 2 GB free. Then:
backup, pause the site, `git pull --ff-only`, `composer install --no-dev`, `migrate --force`,
`filament:assets`, caches, `queue:restart`, open the site, check. After an error it says what was
changed and gives the exact command to go back. It never runs `cache:clear`: that would remove the
locks that stop a paid job from running twice.

It does not change nginx, PHP, the worker unit or cron. When a file in `templates/` changes, run
`make-config.sh` again and copy that one file as in step 5 (after nginx, run certbot again too).

## Go back

    deploy/rollback.sh

It puts back the code from before the last deploy, or any older commit: `deploy/rollback.sh <commit>`.
The database keeps its new tables and columns. Older code normally works with them.

### Restore the database

Only if the older code really does not work with the new database, or data was damaged. **All work
since the backup is lost**, and three things come back with the old data:

- Jobs that waited at that time start again. AI work done after the backup is paid again. A proposal
  is not made twice in the portal.
- The AI spending of the month is counted as it was then. Lower `AI_MONTHLY_LIMIT_USD_CENTS` if needed.
- Demo files made after the backup stay on the disk, but the app no longer knows them.

Steps:

    systemctl stop <name>-worker                                       # root
    deploy/restore-database.sh /var/backups/<name>/<file>.dump         # as <name>
    systemctl start <name>-worker                                      # root

It asks for the name of the database, saves the present data first, and changes everything or nothing.

## Backups

Cron runs `backup.sh` every night and `restore-test.sh` every Sunday. Their last answers are in
`storage/logs/backup-last.log` and `storage/logs/restore-test-last.log`.

- The newest `BACKUP_KEEP` files stay. An old one is deleted only after a new one was made and read.
- Not in the backup: `.env` (keep its APP_KEY in a safe place) and the demo files in
  `storage/app/private`.
- **The backups are on the same server.** If the server is lost, they are lost. Choose one:
  download `/var/backups/<name>` to your PC every week (WinSCP), use the backup service of the
  hosting company, or copy to cloud storage with `rclone`. The files hold client data: keep them
  private. Copy `storage/app/private` too.

## Health

    php artisan health:check

It checks the database, the oldest waiting job (6 hours), the worker, failed jobs (24 hours), free
disk (2 GB) and the last backup (26 hours). The exit code is 0 for ok and 1 for not ok. Cron runs it
every 15 minutes and writes problems to the log. Outside, `https://<domain>/up` only says if the app
answers; a free uptime service can watch it. A worker that dies during a job is seen when the time
of that job is over (at most 31 minutes).

### Failed jobs

Put the reason right first (`queue:failed` and the page of the record show it). Then:

    php artisan queue:failed          # list
    php artisan queue:retry <id>      # one again, or: all
    php artisan queue:forget <id>     # take it off the list

A retry goes on at the step that failed, so finished AI steps are not paid again, and the portal
keeps one proposal and one link. The buttons "Research again", "Design again" and "Make a new demo" on the
screens also start work again, but can cost a new AI call. An Excel upload is not retried: upload the file again, rows that
were saved are found as duplicates.

## Logs

- App: `storage/logs/laravel-<date>.log`, 14 days. The values of a database query are left out; only
  PostgreSQL itself can name one, for example a mobile number that is there twice.
- Worker: `journalctl -u <name>-worker`. Website: `/var/log/nginx/<name>.*.log`.

## Redis

Not needed. Queue, cache and sessions are in PostgreSQL. For 5 to 10 businesses a day that is a few
dozen jobs, and each waits for the AI, not for the queue. Think again at thousands of jobs a day.

## Staging: a second copy

Do the first install again with other values: name `<name>-staging`, its own domain, folder,
database, database user and `.env`. Then nothing is shared.

- `APP_ENV=staging`, another `APP_NAME`, and leave the AI and IntentScore values empty: nothing is
  paid or sent.
- Start with an empty database. With a copy of the real one, its waiting jobs would start here.
- No port of its own is needed: nginx tells the copies apart by domain, PHP by socket. The login
  works only over HTTPS, so the copy needs its own subdomain.
- To test a branch: `git switch <branch>` in the staging folder, then `deploy/deploy.sh`.
