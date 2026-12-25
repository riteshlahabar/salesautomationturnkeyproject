# Server steps

Details: [deploy/README.md](../deploy/README.md). `<name>` is the short name of the app on the
server. Run the scripts as its user, not as root:

    su - <name>
    cd /var/www/<name>

## First install
Do steps 1 to 6 of "First install" in `deploy/README.md`, one by one.

## Update
1. Run `deploy/deploy.sh`
2. Wait for "The deploy is done".
3. If it says STOPPED, use the command it shows to go back.

## After every update
1. Wait 2 minutes.
2. Run `php artisan health:check`. Every line must start with `ok`.
3. Open the site, log in, open Businesses and one demo.

## Go back to the old version
1. Run `deploy/rollback.sh`
2. Check as above. The data stays as it is.

## Backup now
1. Run `deploy/backup.sh`. It also runs every night.
2. Copy the files in `/var/backups/<name>` to another place every week.

## Test a backup
1. Run `deploy/restore-test.sh`
2. It must say "The restore test is OK". Your data is not changed.

## Put a backup back
Only in an emergency. All work after that backup is lost.
1. As root: `systemctl stop <name>-worker`
2. `ls /var/backups/<name>`
3. `deploy/restore-database.sh /var/backups/<name>/<file>.dump`
4. As root: `systemctl start <name>-worker`

## Something is wrong
1. `php artisan health:check`
2. `tail -n 50 "$(ls -t storage/logs/laravel-* | head -n 1)"`
3. As root: `systemctl status <name>-worker`
4. Failed jobs: `php artisan queue:failed`, then `php artisan queue:retry <id>`
