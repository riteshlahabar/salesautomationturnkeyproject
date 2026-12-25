# Phase 1: Base

Status: in progress.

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

Starting minimum prices (from the PDF): E-commerce website 50,000; Android + backend 80,000;
Android + iOS + backend 1,50,000; Android + web + iOS + backend 2,50,000; CRM / ERP 2,00,000;
Business automation / bespoke platform 4,00,000.

## Not in Phase 1
Businesses, Excel lead upload, AI, dashboard numbers, IntentScore API, Redis, server backups.
