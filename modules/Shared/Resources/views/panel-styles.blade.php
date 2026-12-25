<style>
    .fi-ta-table > thead > tr > th {
        background-color: var(--primary-100);
        border-bottom: 2px solid var(--primary-500);
    }

    .dark .fi-ta-table > thead > tr > th {
        background-color: color-mix(in oklab, var(--primary-500) 25%, transparent);
    }

    [data-field-wrapper]:has([data-validation-error]) {
        scroll-margin-top: 6rem;
        border-radius: 0.5rem;
        background-color: color-mix(in oklab, var(--danger-500) 8%, transparent);
        box-shadow: 0 0 0 0.5rem color-mix(in oklab, var(--danger-500) 8%, transparent);
    }
</style>
