document.querySelectorAll('[data-time-picker]').forEach(picker => {
    const display = picker.querySelector('[data-time-picker-display]');
    const drawer = picker.querySelector('[data-time-picker-drawer]');
    const hour = picker.querySelector('[data-time-part="hour"]');
    const minute = picker.querySelector('[data-time-part="minute"]');
    const period = picker.querySelector('[data-time-part="period"]');
    if (!display || !drawer || !hour || !minute || !period) return;

    function syncFromDisplay() {
        const match = display.value.match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
        if (match) {
            hour.value = match[1].padStart(2, '0');
            minute.value = match[2];
            period.value = match[3].toUpperCase();
        } else {
            hour.value = picker.dataset.defaultHour;
            minute.value = picker.dataset.defaultMinute || '00';
            period.value = picker.dataset.defaultPeriod;
        }
    }

    function closePicker() {
        picker.classList.remove('is-open');
        drawer.hidden = true;
        display.setAttribute('aria-expanded', 'false');
    }

    function openPicker() {
        document.querySelectorAll('[data-time-picker].is-open').forEach(openPickerElement => {
            if (openPickerElement === picker) return;
            openPickerElement.classList.remove('is-open');
            openPickerElement.querySelector('[data-time-picker-drawer]').hidden = true;
            openPickerElement.querySelector('[data-time-picker-display]').setAttribute('aria-expanded', 'false');
        });

        syncFromDisplay();
        picker.classList.add('is-open');
        drawer.hidden = false;
        display.setAttribute('aria-expanded', 'true');
        hour.focus();
    }

    display.addEventListener('click', openPicker);
    display.addEventListener('change', syncFromDisplay);
    display.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openPicker();
        }
    });

    drawer.addEventListener('click', event => {
        if (event.target.closest('[data-time-picker-cancel]')) {
            closePicker();
            display.focus();
            return;
        }

        if (event.target.closest('[data-time-picker-set]')) {
            display.value = `${hour.value}:${minute.value} ${period.value}`;
            display.dispatchEvent(new Event('change', { bubbles: true }));
            closePicker();
            display.focus();
        }
    });

    drawer.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closePicker();
            display.focus();
        }
    });

    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) closePicker();
    });

});

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('reset', () => {
        window.setTimeout(() => {
            form.querySelectorAll('[data-time-picker]').forEach(picker => {
                picker.classList.remove('is-open');
                picker.querySelector('[data-time-picker-drawer]').hidden = true;
                picker.querySelector('[data-time-picker-display]').setAttribute('aria-expanded', 'false');
            });
        }, 0);
    });
});
