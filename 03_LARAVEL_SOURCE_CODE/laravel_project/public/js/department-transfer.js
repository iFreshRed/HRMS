const departmentTransferDialog = document.getElementById('employeeDepartmentTransferDialog');
const departmentTransferForm = document.getElementById('employeeDepartmentTransferForm');

if (departmentTransferDialog && departmentTransferForm) {
    const employeeIdInput = departmentTransferForm.querySelector('#departmentTransferEmployeeId');
    const employeeNameInput = departmentTransferForm.querySelector('#departmentTransferEmployeeName');
    const currentDepartmentInput = departmentTransferForm.querySelector('#departmentTransferCurrentDepartment');
    const employeeName = departmentTransferDialog.querySelector('[data-transfer-employee-name]');
    const currentDepartment = departmentTransferDialog.querySelector('[data-transfer-current-department]');
    const departmentSelect = departmentTransferForm.querySelector('select[name="department"]');
    const updateUrlTemplate = departmentTransferForm.dataset.departmentUpdateUrlTemplate;
    let activeTransferTrigger = null;

    const configureTransferForm = (employeeId, name, sourceDepartment) => {
        departmentTransferForm.action = updateUrlTemplate.replace('__EMPLOYEE_ID__', encodeURIComponent(employeeId));
        employeeIdInput.value = employeeId;
        employeeNameInput.value = name;
        currentDepartmentInput.value = sourceDepartment;
        employeeName.textContent = name;
        currentDepartment.textContent = sourceDepartment || 'Unassigned';
        Array.from(departmentSelect.options).forEach(option => {
            option.disabled = option.value === '' || option.value === sourceDepartment;
        });
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-open-department-transfer]');

        if (trigger) {
            activeTransferTrigger = trigger;
            configureTransferForm(
                trigger.dataset.employeeId,
                trigger.dataset.employeeName,
                trigger.dataset.currentDepartment,
            );
            departmentSelect.value = '';
            departmentTransferDialog.showModal();
            departmentSelect.focus();

            return;
        }

        if (event.target.closest('[data-close-department-transfer]')) {
            departmentTransferDialog.close();
        }
    });

    departmentTransferDialog.addEventListener('click', event => {
        if (event.target === departmentTransferDialog) departmentTransferDialog.close();
    });

    departmentTransferDialog.addEventListener('close', () => {
        departmentTransferForm.reset();
        employeeIdInput.value = '';
        employeeNameInput.value = '';
        currentDepartmentInput.value = '';
        activeTransferTrigger?.focus();
        activeTransferTrigger = null;
    });

    if (departmentTransferDialog.dataset.openOnLoad === 'true' && employeeIdInput.value) {
        const selectedDepartment = departmentSelect.value;
        configureTransferForm(
            employeeIdInput.value,
            employeeNameInput.value,
            currentDepartmentInput.value,
        );
        departmentSelect.value = selectedDepartment;
        departmentTransferDialog.showModal();
        departmentSelect.focus();
    }
}
