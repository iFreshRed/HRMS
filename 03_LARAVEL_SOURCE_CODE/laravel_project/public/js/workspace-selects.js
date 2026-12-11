(() => {
    const wrappers = [];
    const enhancedSelects = new WeakSet();
    const selectSelector = 'select:not([multiple]):not([size]):not(.native-filter-select):not([data-native-select])';
    let nextSelectId = 0;

    function updateSelect(wrapper) {
        const select = wrapper.querySelector('select');
        const trigger = wrapper.querySelector('[data-select-toggle]');
        const menu = wrapper.querySelector('.filter-select-menu');
        const selectedOption = select.selectedOptions[0];

        trigger.querySelector('[data-select-label]').textContent = selectedOption?.textContent || '';
        trigger.disabled = select.disabled;
        menu.replaceChildren();

        [...select.options].filter(option => !option.disabled && !option.hidden).forEach(option => {
            const optionButton = document.createElement('button');
            optionButton.className = 'filter-select-option';
            optionButton.type = 'button';
            optionButton.setAttribute('role', 'option');
            optionButton.setAttribute('aria-selected', String(option.selected));
            optionButton.dataset.selectOption = '';
            optionButton.dataset.value = option.value;
            optionButton.textContent = option.textContent;
            menu.append(optionButton);
        });
    }

    function closeSelect(wrapper, restoreFocus = false) {
        if (!wrapper) {
            wrappers.forEach(item => closeSelect(item));
            return;
        }

        wrapper.classList.remove('is-open');
        wrapper.querySelector('[data-select-toggle]').setAttribute('aria-expanded', 'false');
        wrapper.querySelector('.filter-select-menu').hidden = true;

        if (restoreFocus) wrapper.querySelector('[data-select-toggle]').focus();
    }

    function openSelect(wrapper) {
        wrappers.forEach(item => {
            if (item !== wrapper) closeSelect(item);
        });

        wrapper.classList.add('is-open');
        const menu = wrapper.querySelector('.filter-select-menu');
        menu.hidden = false;
        wrapper.querySelector('[data-select-toggle]').setAttribute('aria-expanded', 'true');
        menu.classList.toggle('align-right', menu.getBoundingClientRect().right > window.innerWidth - 8);
    }

    function enhanceSelect(select) {
        if (enhancedSelects.has(select) || select.matches('.native-filter-select, [multiple], [size], [data-native-select]')) return;

        enhancedSelects.add(select);
        const wrapper = document.createElement('div');
        const menuId = `workspace-select-options-${nextSelectId}`;
        nextSelectId += 1;
        const label = select.getAttribute('aria-label')
            || select.labels?.[0]?.textContent.replace('*', '').trim()
            || 'Choose an option';
        const required = select.required;
        const trigger = document.createElement('button');
        const valueLabel = document.createElement('span');
        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const chevronPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        const menu = document.createElement('div');

        wrapper.className = 'filter-select-wrap';
        trigger.className = 'filter-select-trigger';
        trigger.type = 'button';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', menuId);
        trigger.setAttribute('aria-label', label);
        trigger.setAttribute('aria-required', String(required));
        trigger.dataset.selectToggle = '';
        valueLabel.dataset.selectLabel = '';

        chevron.classList.add('filter-chevron');
        chevron.setAttribute('viewBox', '0 0 16 16');
        chevron.setAttribute('aria-hidden', 'true');
        chevronPath.setAttribute('d', 'm4 6 4 4 4-4');
        chevron.append(chevronPath);
        trigger.append(valueLabel, chevron);

        menu.className = 'filter-select-menu';
        menu.id = menuId;
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        select.classList.add('native-filter-select');
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        select.required = false;
        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select, trigger, menu);
        wrappers.push(wrapper);
        if (wrapper.parentElement?.classList.contains('workspace-filter-select')) {
            wrapper.parentElement.classList.add('has-custom-select');
        }
        updateSelect(wrapper);

        wrapper.addEventListener('click', event => {
            if (!(event.target instanceof Element)) return;
            const toggle = event.target.closest('[data-select-toggle]');
            if (toggle) {
                if (wrapper.classList.contains('is-open')) {
                    closeSelect(wrapper);
                } else {
                    openSelect(wrapper);
                }

                return;
            }

            const option = event.target.closest('[data-select-option]');
            if (!option) return;

            select.value = option.dataset.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            updateSelect(wrapper);
            closeSelect(wrapper, true);
        });

        wrapper.addEventListener('keydown', event => {
            if (!(event.target instanceof Element)) return;
            const option = event.target.closest('[data-select-option]');
            const toggle = event.target.closest('[data-select-toggle]');
            const options = [...wrapper.querySelectorAll('[data-select-option]')];

            if (option) {
                const index = options.indexOf(option);
                const nextIndex = event.key === 'ArrowDown'
                    ? index + 1
                    : event.key === 'ArrowUp'
                        ? index - 1
                        : -1;

                if (nextIndex !== -1) {
                    event.preventDefault();
                    options[(nextIndex + options.length) % options.length].focus();
                } else if (event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    options[event.key === 'Home' ? 0 : options.length - 1]?.focus();
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeSelect(wrapper, true);
                }

                return;
            }

            if (toggle && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                if (!wrapper.classList.contains('is-open')) openSelect(wrapper);
                options[event.key === 'ArrowDown' ? 0 : options.length - 1]?.focus();
            } else if (event.key === 'Escape' && wrapper.classList.contains('is-open')) {
                event.preventDefault();
                closeSelect(wrapper, true);
            }
        });

        wrapper.addEventListener('focusout', event => {
            if (!wrapper.contains(event.relatedTarget)) closeSelect(wrapper);
        });

        select.addEventListener('change', () => updateSelect(wrapper));

        const selectObserver = new MutationObserver(() => updateSelect(wrapper));
        selectObserver.observe(select, {
            attributes: true,
            attributeFilter: ['disabled', 'selected'],
            childList: true,
            subtree: true,
        });

        select.form?.addEventListener('reset', () => {
            requestAnimationFrame(() => updateSelect(wrapper));
        });
    }

    function enhanceSelectsWithin(root) {
        if (root instanceof HTMLSelectElement) enhanceSelect(root);
        if (root.querySelectorAll) root.querySelectorAll(selectSelector).forEach(enhanceSelect);
    }

    enhanceSelectsWithin(document);

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element) || !event.target.closest('.filter-select-wrap')) closeSelect(null);
    });

    const pageObserver = new MutationObserver(records => {
        records.forEach(record => {
            record.addedNodes.forEach(node => {
                if (node instanceof Element) enhanceSelectsWithin(node);
            });
        });
    });
    pageObserver.observe(document.body, { childList: true, subtree: true });
})();
