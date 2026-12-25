# Deployment

The plan sets no phase for the server work. It is needed before the pilot (Phase 5).
Redis and server backups are not in Phase 1.

## Base install (Phase 1)
- [x] Laravel, Filament, PhpSpreadsheet, git
- [x] PostgreSQL settings
- [ ] PostgreSQL password in `.env` (waiting for the user)
- [ ] Create the database `auto_salesproject` (CORE-013, waiting for a yes)
- [ ] GitHub link (waiting for the user)

## VPS check
- [ ] System, CPU, RAM, disk (INF-001 to INF-004, waiting for the output)
- [ ] Apps and ports already in use (INF-005)
- [ ] IntentScore hosting (INF-006)
- [ ] DNS, SSL and backup options (INF-008, INF-009)
- [ ] Short readiness report (INF-010)

## Server setup
- [ ] Nginx (INF-013)
- [ ] HTTPS (INF-014)
- [ ] Secrets only in `.env` (INF-015, GOV-018)
- [ ] Logs (INF-016)
- [ ] Deploy script and rollback steps (INF-018, INF-020)
- [ ] Staging copy (INF-019)

## Redis and queue worker
- [ ] Redis (CORE-014)
- [ ] Laravel queue worker, in place of Celery (CORE-015)
- [ ] Retry failed jobs, no duplicates (PDF 28)
- [ ] Watch queue, worker, database and disk (PDF 28)

## Backups
- [ ] Automatic database backup (INF-017)
- [ ] Restore test (PILOT-015)

## Not decided
- Docker (INF-007, INF-011, INF-012): in the PDF, not in the plan

## Scheduler and queue
- [ ] A queue worker that always runs (PM2 or systemd); `DB_QUEUE_RETRY_AFTER` stays 1860
- [ ] Separate queue for uploads, so they do not wait behind research
- [ ] PHP `upload_max_filesize` of 2 MB or more
- [ ] Cron every minute for `php artisan schedule:run`
