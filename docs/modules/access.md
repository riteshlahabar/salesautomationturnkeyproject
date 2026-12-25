# Access

Phase 1. Built and tested. Scope: [phase-1.md](../phase-1.md).

## Login
- [x] Email and password login (CORE-016)
- [x] Passwords stored hashed (CORE-017)
- [x] Rate limit on login
- [x] Inactive users refused
- [x] Session expiry and logout (CORE-018, CORE-021)

## Users
- [x] Fields: name*, email*, password*, role*, active

## Roles
- [x] Fields: name*, menus allowed*, active (CORE-019)
- [x] "Super Administrator" has all menus; cannot be changed or deleted (CORE-020)

Login and access events go to the audit log: see [audit.md](audit.md).

## Later
- Teams, territories, branches and business units (PDF 4.2)
