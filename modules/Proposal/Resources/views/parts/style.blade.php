<style>
    .proposal-text, .proposal-checks { display: grid; gap: 0.5rem; font-size: 0.875rem; overflow-wrap: anywhere; }
    .proposal-text a, .proposal-table a { color: var(--primary-600); text-decoration: underline; }
    .dark .proposal-text a, .dark .proposal-table a { color: var(--primary-400); }
    .proposal-badge { display: inline-flex; }
    .proposal-problem { color: var(--danger-600); }
    .dark .proposal-problem { color: var(--danger-400); }
    .proposal-checks ul { list-style: disc; padding-inline-start: 1.25rem; margin-top: 0.25rem; }
    .proposal-link { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.75rem; font-size: 0.875rem; }
    .proposal-link input { flex: 1 1 14rem; min-width: 0; padding: 0.375rem 0.5rem; border: 1px solid color-mix(in oklab, currentColor 25%, transparent); border-radius: 0.375rem; background: transparent; }
    .proposal-fields { display: grid; grid-template-columns: minmax(9rem, 12rem) minmax(0, 1fr); gap: 0.5rem 1rem; font-size: 0.875rem; }
    .proposal-fields dt { font-weight: 600; }
    .proposal-fields dd { overflow-wrap: anywhere; }
    .proposal-lines { white-space: pre-line; }
    .proposal-demo { width: 100%; height: 36rem; border: 1px solid color-mix(in oklab, currentColor 15%, transparent); border-radius: 0.5rem; background: #fff; margin-bottom: 0.5rem; }
    .proposal-scroll { overflow-x: auto; }
    .proposal-table { width: 100%; font-size: 0.875rem; border-collapse: collapse; }
    .proposal-table th { text-align: start; padding: 0.5rem 0.75rem; background-color: var(--primary-100); border-bottom: 2px solid var(--primary-500); white-space: nowrap; }
    .dark .proposal-table th { background-color: color-mix(in oklab, var(--primary-500) 25%, transparent); }
    .proposal-table td { padding: 0.5rem 0.75rem; vertical-align: top; border-bottom: 1px solid color-mix(in oklab, currentColor 15%, transparent); }
    .proposal-table .proposal-wide { min-width: 16rem; }
    .proposal-small { font-size: 0.75rem; opacity: 0.75; }
    @media (max-width: 640px) {
        .proposal-fields { grid-template-columns: minmax(0, 1fr); gap: 0.125rem; }
        .proposal-fields dd { margin-bottom: 0.625rem; }
    }
</style>
