# Shared

Used by every module. Phase 1, built and tested. Scope: [phase-1.md](../phase-1.md).

## Excel import and export
- [x] Import and export in CSV, XLSX and XLS on list screens
- [x] Use PhpSpreadsheet only. Never Filament's built-in XLSX import/export
  (security advisory, see [plan.md](../plan.md))

## Date format
- [x] Store UTC, show Asia/Kolkata
- [x] dd/mm/yyyy, and dd/mm/yyyy hh:mm AM/PM

## Money format
- [x] Store whole paise, show rupees. No floats

## Admin design
- [x] Dark sidebar with a clear edge, menu groups, top bar, cards, tables, forms, login page
- [x] Light and dark mode, computer and phone width
- Plain CSS in `public/css/admin/`: `sidebar`, `layout`, `components`. No build, no package.
  `shared::panel-head` links them with the time of the file, so browsers take a new version
- Menu icons and groups are in `Modules\Access\Menus\Menu`

## Later
- Remove the `openspout` line under `replace` in `composer.json`, once Filament supports a
  fixed version

The Excel lead upload is a Phase 2 feature: see [leads.md](leads.md).
