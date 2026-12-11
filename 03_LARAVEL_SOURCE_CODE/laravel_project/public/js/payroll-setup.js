let activePayrollDialog = null;
let activePayrollTrigger = null;

const payrollSetupDialog = document.querySelector('[data-payroll-setup-dialog]');
const payrollSetupForm = payrollSetupDialog?.querySelector('[data-payroll-setup-form]');
const accountSelect = payrollSetupForm?.querySelector('select[name="user_id"]');
const departmentSelect = payrollSetupForm?.querySelector('[data-department-filter]');

function filterPayrollAccountsByDepartment() {
    if (!(accountSelect instanceof HTMLSelectElement) || !(departmentSelect instanceof HTMLSelectElement)) return;

    const department = departmentSelect.value;
    const selectedAccount = accountSelect.value;
    let selectedAccountVisible = true;

    [...accountSelect.options].forEach(option => {
        if (!option.value) {
            option.hidden = false;
            option.disabled = false;

            return;
        }

        const visible = !department || option.dataset.department === department;
        option.hidden = !visible;
        option.disabled = !visible;

        if (option.value === selectedAccount && !visible) selectedAccountVisible = false;
    });

    if (!selectedAccountVisible) {
        accountSelect.value = '';
        syncPayrollSetupAccount();
    }
}

function syncPayrollSetupAccount(populateFields = true) {
    if (!(payrollSetupForm instanceof HTMLFormElement) || !(accountSelect instanceof HTMLSelectElement)) return;

    const option = accountSelect.selectedOptions[0];
    const template = payrollSetupForm.dataset.updateUrlTemplate;
    const accountName = payrollSetupForm.querySelector('[data-selected-account-name]');
    const positionField = payrollSetupForm.querySelector('input[name="position"]');
    const salaryRateField = payrollSetupForm.querySelector('input[name="salary_rate"]');
    const rateBasis = payrollSetupForm.querySelector('[data-payroll-setup-rate-basis]');

    if (!option?.value || !template) {
        payrollSetupForm.removeAttribute('action');
        if (populateFields) {
            if (positionField instanceof HTMLInputElement) positionField.value = '';
            if (salaryRateField instanceof HTMLInputElement) salaryRateField.value = '';
        }

        if (accountName) accountName.textContent = 'the selected account';

        return;
    }

    payrollSetupForm.action = template.replace('ACCOUNT_ID_PLACEHOLDER', encodeURIComponent(option.value));

    if (populateFields) {
        if (positionField instanceof HTMLInputElement) positionField.value = option.dataset.position || '';
        if (salaryRateField instanceof HTMLInputElement) salaryRateField.value = option.dataset.salaryRate || '';
    }

    if (accountName) accountName.textContent = option.dataset.accountName || option.textContent.trim();
    if (rateBasis) {
        rateBasis.textContent = (option.dataset.salaryRateBasis || 'monthly')
            .replace(/\b\w/g, character => character.toUpperCase());
    }
}

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-open-payroll-setup]');

    if (trigger) {
        const dialog = document.getElementById(trigger.dataset.openPayrollSetup);

        if (dialog instanceof HTMLDialogElement) {
            activePayrollDialog = dialog;
            activePayrollTrigger = trigger;
            dialog.showModal();
            accountSelect?.focus();
        }

        return;
    }

    const closeTrigger = event.target.closest('[data-close-payroll-setup]');
    closeTrigger?.closest('dialog')?.close();
});

if (payrollSetupDialog instanceof HTMLDialogElement) {
    accountSelect?.addEventListener('change', () => syncPayrollSetupAccount());
    departmentSelect?.addEventListener('change', filterPayrollAccountsByDepartment);
    filterPayrollAccountsByDepartment();
    syncPayrollSetupAccount(payrollSetupDialog.dataset.openOnLoad !== 'true');

    payrollSetupDialog.addEventListener('click', event => {
        if (event.target === payrollSetupDialog) payrollSetupDialog.close();
    });

    payrollSetupDialog.addEventListener('close', () => {
        if (activePayrollDialog === payrollSetupDialog) {
            activePayrollTrigger?.focus();
            activePayrollDialog = null;
            activePayrollTrigger = null;
        }
    });

    if (payrollSetupDialog.dataset.openOnLoad === 'true') {
        activePayrollDialog = payrollSetupDialog;
        payrollSetupDialog.showModal();
        accountSelect?.focus();
    }
}
