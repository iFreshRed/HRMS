window.peopleSpherePaginationMarkup = function (currentPage, totalPages, pageAttribute, action = '') {
    const pageCount = Math.max(1, Math.floor(Number(totalPages) || 1));
    const activePage = Math.min(pageCount, Math.max(1, Math.floor(Number(currentPage) || 1)));
    const actionAttribute = action ? `data-action="${action}"` : '';
    const pageButton = page => `
        <button class="${page === activePage ? 'active' : ''}" type="button" ${actionAttribute} ${pageAttribute}="${page}" aria-label="Page ${page}" aria-current="${page === activePage ? 'page' : 'false'}">${page}</button>`;
    const navigationButton = (label, page, disabled) => `
        <button class="pagination-nav" type="button" ${actionAttribute} ${pageAttribute}="${page}" aria-label="${label} page" ${disabled ? 'disabled' : ''}>${label}</button>`;
    const pageItems = [];

    if (pageCount <= 7) {
        for (let page = 1; page <= pageCount; page += 1) pageItems.push(pageButton(page));
    } else {
        const startPage = Math.max(2, activePage - 2);
        const endPage = Math.min(pageCount - 1, activePage + 2);

        pageItems.push(pageButton(1));
        if (startPage > 2) pageItems.push('<span class="pagination-ellipsis" aria-hidden="true">...</span>');
        for (let page = startPage; page <= endPage; page += 1) pageItems.push(pageButton(page));
        if (endPage < pageCount - 1) pageItems.push('<span class="pagination-ellipsis" aria-hidden="true">...</span>');
        pageItems.push(pageButton(pageCount));
    }

    return [
        navigationButton('Previous', activePage - 1, activePage === 1),
        ...pageItems,
        navigationButton('Next', activePage + 1, activePage === pageCount),
    ].join('');
};
