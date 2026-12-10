document.querySelectorAll('[data-open-roster-edit]').forEach(button => {
    const dialog = document.getElementById(button.dataset.openRosterEdit);
    if (!(dialog instanceof HTMLDialogElement)) return;

    button.addEventListener('click', () => dialog.showModal());
});

document.querySelectorAll('[data-close-roster-edit]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.querySelectorAll('[data-roster-edit-dialog]').forEach(dialog => {
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-shift-assignment-form]').forEach(form => {
    const departmentSelect = form.querySelector('[name="department"]');
    const employeeSelect = form.querySelector('[name="user_id"]');
    if (!departmentSelect || !employeeSelect) return;

    const placeholder = employeeSelect.options[0];

    function filterEmployees(reset = false) {
        const department = departmentSelect.value;
        if (reset) employeeSelect.value = '';

        let availableEmployees = 0;
        [...employeeSelect.options].slice(1).forEach(option => {
            const matches = department !== '' && option.dataset.department === department;
            option.hidden = !matches;
            option.disabled = !matches;
            if (matches) availableEmployees += 1;
        });

        if (!department) {
            placeholder.textContent = 'Select a department first';
            employeeSelect.value = '';
            employeeSelect.disabled = true;
            return;
        }

        if (employeeSelect.selectedOptions[0]?.disabled) employeeSelect.value = '';
        placeholder.textContent = availableEmployees ? 'Select employee' : 'No employees in this department';
        employeeSelect.disabled = availableEmployees === 0;
    }

    departmentSelect.addEventListener('change', () => filterEmployees(true));
    filterEmployees();
});
