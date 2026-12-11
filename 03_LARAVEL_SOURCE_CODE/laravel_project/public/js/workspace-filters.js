document.querySelectorAll('[data-workspace-filter]').forEach(controls => {
    const target = document.getElementById(controls.dataset.workspaceFilter);
    if (!target) return;

    const searchInput = controls.querySelector('[data-filter-search]');
    const filterInputs = [...controls.querySelectorAll('[data-filter-attribute]')];
    const dateFromInput = controls.querySelector('[data-filter-date-from]');
    const dateToInput = controls.querySelector('[data-filter-date-to]');
    const resultCount = controls.querySelector('[data-filter-count]');
    const clearButton = controls.querySelector('[data-filter-clear]');
    const searchButton = controls.querySelector('[data-filter-submit]');
    const rangeStartAttribute = controls.dataset.rangeStartAttribute || 'date';
    const rangeEndAttribute = controls.dataset.rangeEndAttribute || rangeStartAttribute;

    function applyFilters() {
        const search = (searchInput?.value || '').trim().toLowerCase();
        const fromDate = dateFromInput?.value || '';
        const toDate = dateToInput?.value || '';
        const hasActiveFilters = search !== ''
            || fromDate !== ''
            || toDate !== ''
            || filterInputs.some(input => input.value !== '');
        const rows = [...target.querySelectorAll('[data-filter-row]')];
        let visibleCount = 0;

        rows.forEach(row => {
            const searchableText = (row.dataset.filterText || row.textContent).toLowerCase();
            const matchesSearch = !search || searchableText.includes(search);
            const matchesFilters = filterInputs.every(input => {
                const expected = input.value.toLowerCase();
                const actual = (row.dataset[input.dataset.filterAttribute] || '').toLowerCase();
                return !expected || (input.dataset.filterMatch === 'exact'
                    ? actual === expected
                    : actual.includes(expected));
            });
            const rowStartDate = row.dataset[rangeStartAttribute] || row.dataset[rangeEndAttribute] || '';
            const rowEndDate = row.dataset[rangeEndAttribute] || rowStartDate;
            const matchesDateRange = (!fromDate || (rowEndDate && rowEndDate >= fromDate))
                && (!toDate || (rowStartDate && rowStartDate <= toDate));
            row.hidden = !(matchesSearch && matchesFilters && matchesDateRange);
            if (!row.hidden) visibleCount += 1;
        });

        const emptyState = target.querySelector('[data-filter-empty]');
        const noResults = target.querySelector('[data-filter-no-results]');
        if (emptyState) emptyState.hidden = rows.length > 0 || hasActiveFilters;
        if (noResults) noResults.hidden = visibleCount > 0 || !hasActiveFilters;
        if (resultCount) {
            resultCount.textContent = hasActiveFilters
                ? `Showing ${visibleCount} of ${rows.length} records`
                : `${rows.length} ${rows.length === 1 ? 'record' : 'records'}`;
        }
        if (clearButton) clearButton.hidden = !hasActiveFilters;
    }

    searchButton?.addEventListener('click', applyFilters);
    searchInput?.addEventListener('input', applyFilters);
    filterInputs.forEach(input => input.addEventListener('change', applyFilters));
    dateFromInput?.addEventListener('change', () => {
        if (dateToInput) {
            if (dateToInput.value && dateToInput.value < dateFromInput.value) dateToInput.value = '';
            dateToInput.min = dateFromInput.value;
            dateFromInput.max = dateToInput.value;
        }
        applyFilters();
    });
    dateToInput?.addEventListener('change', () => {
        if (dateFromInput) {
            if (dateToInput.value && dateFromInput.value && dateFromInput.value > dateToInput.value) dateFromInput.value = '';
            dateFromInput.max = dateToInput.value;
            dateToInput.min = dateFromInput.value;
        }
        applyFilters();
    });
    clearButton?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        filterInputs.forEach(input => {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (dateFromInput) {
            dateFromInput.value = '';
            dateFromInput.max = '';
        }
        if (dateToInput) {
            dateToInput.value = '';
            dateToInput.min = '';
        }
        applyFilters();
        searchInput?.focus();
    });
    target.addEventListener('workspace-filter-update', applyFilters);

    applyFilters();
});
