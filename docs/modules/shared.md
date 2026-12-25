# Shared

Used by every module. Phase 1, being built now. Scope: [phase-1.md](../phase-1.md).

## Excel import and export
- [~] Import and export in CSV, XLSX and XLS on list screens
- [~] Use PhpSpreadsheet only. Never Filament's built-in XLSX import/export
  (security advisory, see [plan.md](../plan.md))

## Date format
- [~] Store UTC, show Asia/Kolkata
- [~] dd/mm/yyyy, and dd/mm/yyyy hh:mm AM/PM

## Money format
- [~] Store whole paise, show rupees. No floats

## Later
- Remove the `openspout` line under `replace` in `composer.json`, once Filament supports a
  fixed version

The Excel lead upload is a Phase 2 feature: see [leads.md](leads.md).
