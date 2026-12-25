# Deployment

The plan sets no phase for the server work. It is needed before the pilot (Phase 5).
Redis and server backups are not in Phase 1.

## Base install (Phase 1)
- [x] Laravel, Filament, PhpSpreadsheet, git
- [x] PostgreSQL settings
- [ ] PostgreSQL password in `.env` (waiting for the user)
- [ ] Create the database `auto_salesproject` (CORE-013, waiting for a yes)
- [x] GitHub link

## VPS check
- [~] System, RAM, disk seen and enough; CPU not looked at (INF-001 to INF-004)
- [ ] Apps and ports already in use (INF-005)
- [ ] IntentScore hosting (INF-006)
- [ ] DNS, SSL and backup options (INF-008, INF-009)
- [ ] Short readiness report (INF-010)

## Server setup
Live since 25/12/2026, health check all ok. Files in `deploy/`, steps in [deploy-steps.md](../deploy-steps.md).
`[~]` = a part is not tried on the server yet.
- [x] Nginx, HTTPS (INF-013, INF-014)
- [~] Secrets only in `.env`, logs (INF-015, INF-016, GOV-018)
- [~] Deploy script done; rollback and staging copy not tried (INF-018 to INF-020)
- [x] Queue worker with systemd, not PM2; cron for the scheduler (CORE-015)
- [~] First backup made; nightly run and restore test not seen yet (INF-017, PILOT-015)
- [x] `php artisan health:check`: queue, worker, failed jobs, database, disk, backup (PDF 28)
- [x] Retry of failed jobs without paying or sending twice (PDF 28)
- [x] Own queue for uploads
- Redis is not needed for 5-10 businesses a day (CORE-014)
- `DB_QUEUE_RETRY_AFTER` stays 1860

## Not decided
- Docker (INF-007, INF-011, INF-012): in the PDF, not in the plan
