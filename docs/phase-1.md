# Phase 1: Base

Status: built and tested, waiting for the browser check and merge.

## Screens (Filament, `/admin`)
| Screen | Fields |
|---|---|
| Login | email, password; rate limited; inactive users refused |
| Users | name*, email*, password*, role*, active |
| Roles | name*, menus allowed*, active. "Super Administrator" has all and cannot be changed or deleted |
| Services | name*, description, active |
| Components | name*, readiness*, capabilities, limitations, active |
| Minimum prices | solution*, minimum price* (rupees on screen, paise stored), active |
| Audit log | read only: time, user, action, record, old and new values, IP |

Readiness: Production-ready, Configurable, Requires customisation, Prototype-only, Simulated,
Research-stage concept.

Starting minimum prices (from the PDF, except Website): Website 25,000;
E-commerce website 50,000; Android + backend 80,000;
Android + iOS + backend 1,50,000; Android + web + iOS + backend 2,50,000; CRM / ERP 2,00,000;
Business automation / bespoke platform 4,00,000.

## Not in Phase 1
Businesses, Excel lead upload, AI, dashboard numbers, IntentScore API, Redis, server backups.

## First admin and tests
- Seed (safe to repeat): `php artisan migrate --seed`
- First admin: `php artisan admin:create-first` (asks for the password, not shown)
- Tests: copy `.env` to `.env.testing`, create the database `auto_salesproject_test`,
  run `vendor/bin/phpunit`

## Modules
Access: login, users, roles, menu list (`Menu`). Catalogue: services, components, minimum prices.
Audit: log. Shared: Excel, money and time formats, list buttons.
