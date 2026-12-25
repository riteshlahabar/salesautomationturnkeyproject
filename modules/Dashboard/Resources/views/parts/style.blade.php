<style>
    .dash-stack, .dash-grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 80rem) { .dash-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .dash-text { display: grid; gap: 0.75rem; font-size: 0.875rem; overflow-wrap: anywhere; }
    .dash-text h3 { font-weight: 600; }
    .dash-text a { color: var(--primary-600); text-decoration: underline; }
    .dark .dash-text a { color: var(--primary-400); }
    .dash-small { font-size: 0.75rem; opacity: 0.75; }
    .dash-actions { display: grid; gap: 0.75rem; list-style: decimal; padding-inline-start: 1.5rem; }
    .dash-facts { display: flex; flex-wrap: wrap; gap: 0.25rem 1.25rem; }
    .dash-facts strong, .dash-number { font-variant-numeric: tabular-nums; }
    .dash-tabs { overflow-x: auto; }
    .dash-part { display: grid; gap: 0.75rem; align-content: start; min-width: 0; }
    .dash-part h3 { font-size: 0.875rem; font-weight: 600; }
    .dash-total { font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem; }
    .dash-bars { display: grid; gap: 0.75rem; font-size: 0.875rem; }
    .dash-bar { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 0.25rem 0.75rem; align-items: center; }
    .dash-bar > .dash-track { grid-column: 1 / -1; grid-row: 2; }
    .dash-track { height: 0.625rem; border-radius: 0.25rem; background-color: color-mix(in oklab, currentColor 10%, transparent); }
    .dash-fill { height: 100%; border-radius: 0 0.25rem 0.25rem 0; background-color: var(--primary-600); }
    .dark .dash-fill { background-color: var(--primary-500); }
    .dash-label { overflow-wrap: anywhere; }
    a.dash-label { color: var(--primary-600); text-decoration: underline; }
    .dark a.dash-label { color: var(--primary-400); }
    @media (min-width: 40rem) {
        .dash-bar { grid-template-columns: 11rem minmax(0, 1fr) 6rem; }
        .dash-bar > .dash-track { grid-column: 2; grid-row: 1; }
        .dash-bar > .dash-number { text-align: end; }
    }
    .dash-alert { display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem 0.75rem; }
    .dash-alert > .dash-grow { flex: 1 1 14rem; }
    .dash-tiles { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr)); }
    .dash-tiles dt { font-size: 0.75rem; opacity: 0.75; }
    .dash-tiles dd { font-size: 1.25rem; font-weight: 600; overflow-wrap: anywhere; }
    .dash-scroll { overflow-x: auto; }
    .dash-table { width: 100%; font-size: 0.875rem; border-collapse: collapse; }
    .dash-table th { text-align: start; white-space: nowrap; padding: 0.5rem 0.75rem; background-color: var(--primary-100); border-bottom: 2px solid var(--primary-500); }
    .dark .dash-table th { background-color: color-mix(in oklab, var(--primary-500) 25%, transparent); }
    .dash-table td { min-width: 6rem; padding: 0.5rem 0.75rem; vertical-align: top; border-bottom: 1px solid color-mix(in oklab, currentColor 15%, transparent); }
    .dash-table a { color: var(--primary-600); text-decoration: underline; }
    .dark .dash-table a { color: var(--primary-400); }
</style>
