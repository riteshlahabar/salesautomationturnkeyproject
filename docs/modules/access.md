# Access

Phase 1. Being built now. Scope: [phase-1.md](../phase-1.md).

## Login
- [~] Email and password login (CORE-016)
- [~] Passwords stored hashed (CORE-017)
- [~] Rate limit on login
- [~] Inactive users refused
- [~] Session expiry and logout (CORE-018, CORE-021)

## Users
- [~] Fields: name*, email*, password*, role*, active

## Roles
- [~] Fields: name*, menus allowed*, active (CORE-019)
- [~] "Super Administrator" has all menus; cannot be changed or deleted (CORE-020)

Login and access events go to the audit log: see [audit.md](audit.md).

## Later
- Teams, territories, branches and business units (PDF 4.2)
