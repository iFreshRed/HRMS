const accountPasswordDialog = document.getElementById('accountPasswordDialog');
const accountPasswordForm = document.getElementById('accountPasswordForm');

if (accountPasswordDialog && accountPasswordForm) {
    const employeeName = accountPasswordDialog.querySelector('[data-account-reset-name]');
    const passwordInput = accountPasswordForm.querySelector('input[name="password"]');
    let activeResetTrigger = null;

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-open-account-reset]');

        if (trigger) {
            activeResetTrigger = trigger;
            accountPasswordForm.action = trigger.dataset.passwordResetUrl;
            employeeName.textContent = trigger.dataset.employeeName;
            accountPasswordDialog.showModal();
            passwordInput.focus();

            return;
        }

        if (event.target.closest('[data-close-account-reset]')) {
            accountPasswordDialog.close();
        }
    });

    accountPasswordDialog.addEventListener('click', event => {
        if (event.target === accountPasswordDialog) accountPasswordDialog.close();
    });

    accountPasswordDialog.addEventListener('close', () => {
        accountPasswordForm.reset();
        activeResetTrigger?.focus();
        activeResetTrigger = null;
    });
}

const accountPositionDialog = document.getElementById('accountPositionDialog');
const accountPositionForm = document.getElementById('accountPositionForm');

if (accountPositionDialog && accountPositionForm) {
    const employeeIdInput = accountPositionForm.querySelector('#accountPositionEmployeeId');
    const employeeNameInput = accountPositionForm.querySelector('#accountPositionEmployeeName');
    const employeeName = accountPositionDialog.querySelector('[data-position-employee-name]');
    const positionInput = accountPositionForm.querySelector('input[name="position"]');
    const updateUrlTemplate = accountPositionForm.dataset.positionUpdateUrlTemplate;
    let activePositionTrigger = null;

    const configurePositionForm = (employeeId, name, position) => {
        accountPositionForm.action = updateUrlTemplate.replace('__EMPLOYEE_ID__', encodeURIComponent(employeeId));
        employeeIdInput.value = employeeId;
        employeeNameInput.value = name;
        employeeName.textContent = name;
        positionInput.value = position;
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-open-position-edit]');

        if (trigger) {
            activePositionTrigger = trigger;
            configurePositionForm(
                trigger.dataset.employeeId,
                trigger.dataset.employeeName,
                trigger.dataset.currentPosition,
            );
            accountPositionDialog.showModal();
            positionInput.focus();

            return;
        }

        if (event.target.closest('[data-close-position-edit]')) {
            accountPositionDialog.close();
        }
    });

    accountPositionDialog.addEventListener('click', event => {
        if (event.target === accountPositionDialog) accountPositionDialog.close();
    });

    accountPositionDialog.addEventListener('close', () => {
        accountPositionForm.reset();
        activePositionTrigger?.focus();
        activePositionTrigger = null;
    });

    if (accountPositionDialog.dataset.openOnLoad === 'true' && employeeIdInput.value) {
        configurePositionForm(employeeIdInput.value, employeeNameInput.value, positionInput.value);
        accountPositionDialog.showModal();
        positionInput.focus();
    }
}

const accountPayrollGroupDialog = document.getElementById('accountPayrollGroupDialog');
const accountPayrollGroupForm = document.getElementById('accountPayrollGroupForm');

if (accountPayrollGroupDialog && accountPayrollGroupForm) {
    const accountIdInput = accountPayrollGroupForm.querySelector('input[name="payroll_group_account_id"]');
    const accountNameInput = accountPayrollGroupForm.querySelector('input[name="payroll_group_account_name"]');
    const accountName = accountPayrollGroupDialog.querySelector('[data-payroll-group-account-name]');
    const payrollGroupSelect = accountPayrollGroupForm.querySelector('select[name="payroll_group_id"]');
    const updateUrlTemplate = accountPayrollGroupForm.dataset.payrollGroupUpdateUrlTemplate;
    let activePayrollGroupTrigger = null;

    const configurePayrollGroupForm = (accountId, name, payrollGroupId) => {
        accountPayrollGroupForm.action = updateUrlTemplate.replace('__ACCOUNT_ID__', encodeURIComponent(accountId));
        accountIdInput.value = accountId;
        accountNameInput.value = name;
        accountName.textContent = name;
        payrollGroupSelect.value = payrollGroupId || '';
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-open-payroll-group-edit]');

        if (trigger) {
            activePayrollGroupTrigger = trigger;
            configurePayrollGroupForm(
                trigger.dataset.accountId,
                trigger.dataset.accountName,
                trigger.dataset.currentPayrollGroup,
            );
            accountPayrollGroupDialog.showModal();
            payrollGroupSelect.focus();

            return;
        }

        if (event.target.closest('[data-close-payroll-group-edit]')) {
            accountPayrollGroupDialog.close();
        }
    });

    accountPayrollGroupDialog.addEventListener('click', event => {
        if (event.target === accountPayrollGroupDialog) accountPayrollGroupDialog.close();
    });

    accountPayrollGroupDialog.addEventListener('close', () => {
        accountPayrollGroupForm.reset();
        activePayrollGroupTrigger?.focus();
        activePayrollGroupTrigger = null;
    });

    if (accountPayrollGroupDialog.dataset.openOnLoad === 'true' && accountIdInput.value) {
        configurePayrollGroupForm(
            accountIdInput.value,
            accountNameInput.value,
            payrollGroupSelect.value,
        );
        accountPayrollGroupDialog.showModal();
        payrollGroupSelect.focus();
    }
}
