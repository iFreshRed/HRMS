const staffData = window.departmentStaffData;
const staffEndpoints = window.departmentStaffEndpoints;
const staffReports = window.departmentStaffReports || {};
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function bindDashboardDialog(dialogSelector, openSelector, closeSelector) {
    const dialog = document.querySelector(dialogSelector);

    document.querySelector(openSelector)?.addEventListener('click', () => dialog?.showModal());
    document.querySelector(closeSelector)?.addEventListener('click', () => dialog?.close());
    dialog?.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
}

bindDashboardDialog('#staffUpcomingShiftsDialog', '[data-open-upcoming-shifts]', '[data-close-upcoming-shifts]');
bindDashboardDialog('#staffRecentTransactionsDialog', '[data-open-recent-transactions]', '[data-close-recent-transactions]');

function initializeStaffAttendanceClock() {
    const clock = document.querySelector('[data-staff-attendance-clock]');
    if (!clock) return;

    const serverTime = Date.parse(clock.dataset.serverNow);
    if (!Number.isFinite(serverTime)) return;

    const startedAt = performance.now();
    const formatter = new Intl.DateTimeFormat('en-PH', {
        timeZone: clock.dataset.timezone,
        hour: 'numeric',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
    });

    const updateClock = () => {
        const currentTime = new Date(serverTime + performance.now() - startedAt);
        clock.textContent = formatter.format(currentTime);
        clock.dateTime = currentTime.toISOString();
    };

    updateClock();
    window.setInterval(updateClock, 1000);
}

initializeStaffAttendanceClock();

document.querySelector('#staffSelfAttendanceShifts')?.addEventListener('click', async event => {
    const button = event.target.closest('[data-staff-attendance-action]');
    if (!button) return;

    const feedback = document.querySelector('#staffSelfAttendanceFeedback');
    const action = button.dataset.staffAttendanceAction === 'time-out'
        ? 'attendanceTimeOut'
        : 'attendanceTimeIn';
    const url = endpoint(staffEndpoints[action], button.dataset.shiftId);
    button.disabled = true;
    button.textContent = 'Saving attendance...';

    try {
        const result = await sendStaffRequest(url, 'POST');
        feedback.textContent = result.message;
        window.location.reload();
    } catch (error) {
        feedback.textContent = error.message;
        button.disabled = false;
        button.textContent = action === 'attendanceTimeIn' ? 'Time in' : 'Time out';
    }
});

async function sendStaffRequest(url, method, data = null) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: data ? JSON.stringify(data) : null,
    });
    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
        const validationMessage = result.errors
            ? Object.values(result.errors).flat().join(' ')
            : '';
        throw new Error(validationMessage || result.message || 'The request could not be completed.');
    }

    return result;
}

function endpoint(template, id) {
    return template.replace('__ID__', encodeURIComponent(id));
}

function values(form, fields) {
    return Object.fromEntries(fields.map(field => {
        const value = new FormData(form).get(field);
        return [field, value === '' ? null : value];
    }));
}

function fillForm(form, record, fields) {
    for (const [field, source] of Object.entries(fields)) {
        form.elements.namedItem(field).value = record[source] ?? '';
    }
    form.elements.namedItem('id').value = record.id;
    form.querySelector('[type="submit"]').textContent = 'Update';
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.querySelectorAll('.staff-entry-form').forEach(form => {
    form.addEventListener('reset', () => {
        window.setTimeout(() => {
            const idField = form.elements.namedItem('id');
            if (idField) idField.value = '';
            form.querySelector('[type="submit"]').textContent = form.id === 'staffShiftForm'
                ? 'Save shift'
                : form.id === 'staffRecurringShiftForm' ? 'Assign monthly schedule'
                : form.id === 'staffAttendanceForm' ? 'Save attendance'
                : form.id === 'staffPayrollForm' ? 'Save payroll record' : 'Save transaction';
        }, 0);
    });
});

document.querySelector('#staffLeaveRows')?.addEventListener('click', async event => {
    const button = event.target.closest('[data-leave-id]');
    if (!button) return;

    button.disabled = true;
    try {
        await sendStaffRequest(
            endpoint(staffEndpoints.leaveUpdate, button.dataset.leaveId),
            'PATCH',
            { status: button.dataset.leaveStatus },
        );
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
        button.disabled = false;
    }
});

const attendanceBody = document.querySelector('#staffAttendanceRows');
const attendanceNotice = document.querySelector('#staffAttendanceNotice');
const knownAttendance = new Map((staffData.attendance || []).map(record => [
    String(record.id),
    JSON.stringify(record),
]));

function renderAttendanceRows(records) {
    if (!records.length) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 10;
        cell.textContent = 'Department employee and staff attendance records will appear here.';
        row.dataset.filterEmpty = '';
        const noResults = document.createElement('tr');
        const noResultsCell = document.createElement('td');
        noResultsCell.colSpan = 10;
        noResultsCell.textContent = 'No attendance records match those filters.';
        noResults.dataset.filterNoResults = '';
        noResults.hidden = true;
        row.append(cell);
        noResults.append(noResultsCell);
        attendanceBody.replaceChildren(row, noResults);
        attendanceBody.dispatchEvent(new Event('workspace-filter-update'));
        return;
    }

    const rows = records.map(record => {
        const row = document.createElement('tr');
        row.dataset.filterRow = '';
        row.dataset.status = String(record.status || '').toLowerCase();
        row.dataset.employee = String(record.employee || '').toLowerCase();
        row.dataset.date = record.date || '';
        row.dataset.attendanceId = record.id;
        row.dataset.updatedAt = record.updated_at || '';

        [
            record.employee,
            record.department,
            record.type,
            record.work,
            record.scheduled,
            new Date(`${record.date}T00:00:00`).toLocaleDateString(undefined, {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            }),
            record.time_in,
            record.time_out,
            record.hours,
            record.status,
        ].forEach(value => {
            const cell = document.createElement('td');
            cell.textContent = value || '—';
            row.append(cell);
        });

        return row;
    });

    const noResults = document.createElement('tr');
    const noResultsCell = document.createElement('td');
    noResultsCell.colSpan = 10;
    noResultsCell.textContent = 'No attendance records match those filters.';
    noResults.dataset.filterNoResults = '';
    noResults.hidden = true;
    noResults.append(noResultsCell);
    attendanceBody.replaceChildren(...rows, noResults);
    attendanceBody.dispatchEvent(new Event('workspace-filter-update'));
}

async function refreshAttendance() {
    if (!attendanceBody || !attendanceNotice) return;

    try {
        const response = await fetch(staffEndpoints.attendanceUpdates, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.message || 'Attendance updates could not be loaded.');
        }

        const records = result.records;
        const changed = records.filter(record => (
            !knownAttendance.has(String(record.id))
            || knownAttendance.get(String(record.id)) !== JSON.stringify(record)
        ));

        if (changed.length) {
            const names = [...new Set(changed.map(record => record.employee))];
            attendanceNotice.textContent = `Attendance saved or updated: ${names.join(', ')}.`;
            attendanceNotice.classList.remove('is-error');
            renderAttendanceRows(records);
        }

        knownAttendance.clear();
        records.forEach(record => knownAttendance.set(String(record.id), JSON.stringify(record)));
    } catch (error) {
        attendanceNotice.textContent = `${error.message} The list will retry automatically.`;
        attendanceNotice.classList.add('is-error');
    }
}

if (attendanceBody && attendanceNotice) {
    window.setInterval(refreshAttendance, 15000);
}

const shiftForm = document.querySelector('#staffShiftForm');
shiftForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const id = shiftForm.elements.namedItem('id').value;
    const payload = values(shiftForm, [
        'user_id', 'shift_date', 'start_time', 'end_time',
        'break_start_time', 'break_end_time', 'work', 'notes',
    ]);
    if (!payload.start_time || !payload.end_time) {
        window.alert('Choose both a start and end time.');
        return;
    }

    try {
        await sendStaffRequest(
            id ? endpoint(staffEndpoints.shiftUpdate, id) : staffEndpoints.shiftStore,
            id ? 'PATCH' : 'POST',
            payload,
        );
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

const recurringShiftForm = document.querySelector('#staffRecurringShiftForm');
recurringShiftForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const payload = values(recurringShiftForm, [
        'user_id', 'start_date', 'end_date', 'morning_start', 'morning_end',
        'afternoon_start', 'afternoon_end', 'work', 'notes',
    ]);
    const times = [
        payload.morning_start,
        payload.morning_end,
        payload.afternoon_start,
        payload.afternoon_end,
    ];

    if (times.some(time => !time)) {
        window.alert('Choose all four times for the morning and afternoon work periods.');
        return;
    }

    try {
        const result = await sendStaffRequest(
            staffEndpoints.recurringShiftStore,
            'POST',
            payload,
        );
        window.alert(result.message);
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

document.querySelector('#staffShiftRows')?.addEventListener('click', async event => {
    const edit = event.target.closest('[data-edit-shift]');
    if (edit) {
        const record = staffData.shifts.find(item => String(item.id) === edit.dataset.editShift);
        if (record) {
            shiftForm.closest('details').open = true;
            fillForm(shiftForm, record, {
                user_id: 'user_id',
                shift_date: 'date',
                start_time: 'start_time',
                end_time: 'end_time',
                break_start_time: 'break_start_time',
                break_end_time: 'break_end_time',
                work: 'work',
                notes: 'notes',
            });
            shiftForm.querySelectorAll('[data-time-picker-display]').forEach(display => {
                display.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
        return;
    }

    const remove = event.target.closest('[data-delete-shift]');
    if (!remove || !window.confirm('Delete this shift?')) return;
    try {
        await sendStaffRequest(endpoint(staffEndpoints.shiftDelete, remove.dataset.deleteShift), 'DELETE');
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

const transactionForm = document.querySelector('#staffTransactionForm');
transactionForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const id = transactionForm.elements.namedItem('id').value;
    const payload = values(transactionForm, [
        'transaction_date', 'type', 'category', 'payee', 'amount', 'reference', 'notes', 'status',
    ]);

    try {
        await sendStaffRequest(
            id ? endpoint(staffEndpoints.transactionUpdate, id) : staffEndpoints.transactionStore,
            id ? 'PATCH' : 'POST',
            payload,
        );
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

document.querySelector('#staffTransactionRows')?.addEventListener('click', async event => {
    const edit = event.target.closest('[data-edit-transaction]');
    if (edit) {
        const record = staffData.transactions.find(item => String(item.id) === edit.dataset.editTransaction);
        if (record) fillForm(transactionForm, record, {
            transaction_date: 'date',
            type: 'type',
            category: 'category',
            payee: 'payee',
            amount: 'amount',
            reference: 'reference',
            notes: 'notes',
            status: 'status',
        });
        return;
    }

    const remove = event.target.closest('[data-delete-transaction]');
    if (!remove || !window.confirm('Delete this transaction?')) return;
    try {
        await sendStaffRequest(endpoint(staffEndpoints.transactionDelete, remove.dataset.deleteTransaction), 'DELETE');
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

const payrollForm = document.querySelector('#staffPayrollForm');
const payrollNetPay = document.querySelector('#staffPayrollNetPay');

function updatePayrollNetPay() {
    if (!payrollForm || !payrollNetPay) return;

    const toMinorUnits = field => Math.round(Number(payrollForm.elements.namedItem(field).value || 0) * 100);
    const netPay = toMinorUnits('basic_pay')
        - toMinorUnits('deductions')
        - toMinorUnits('phic')
        - toMinorUnits('hdmf');
    payrollNetPay.textContent = `PHP ${(netPay / 100).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

payrollForm?.addEventListener('input', updatePayrollNetPay);
payrollForm?.addEventListener('reset', () => window.setTimeout(updatePayrollNetPay, 0));
payrollForm?.addEventListener('submit', async event => {
    event.preventDefault();
    const id = payrollForm.elements.namedItem('id').value;
    const payload = values(payrollForm, [
        'user_id', 'period_start', 'period_end', 'basic_pay', 'deductions', 'phic', 'hdmf', 'status',
    ]);

    try {
        await sendStaffRequest(
            id ? endpoint(staffEndpoints.payrollUpdate, id) : staffEndpoints.payrollStore,
            id ? 'PATCH' : 'POST',
            payload,
        );
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

document.querySelector('#staffPayrollRows')?.addEventListener('click', async event => {
    const edit = event.target.closest('[data-edit-payroll]');
    if (edit) {
        const record = staffData.payrollRecords.find(item => String(item.id) === edit.dataset.editPayroll);
        if (record) fillForm(payrollForm, record, {
            user_id: 'employeeId',
            period_start: 'periodStart',
            period_end: 'periodEnd',
            basic_pay: 'basic',
            deductions: 'deductions',
            phic: 'phic',
            hdmf: 'hdmf',
            status: 'status',
        });
        updatePayrollNetPay();
        return;
    }

    const remove = event.target.closest('[data-delete-payroll]');
    if (!remove || !window.confirm('Delete this payroll record?')) return;
    try {
        await sendStaffRequest(endpoint(staffEndpoints.payrollDelete, remove.dataset.deletePayroll), 'DELETE');
        window.location.reload();
    } catch (error) {
        window.alert(error.message);
    }
});

const staffReportWorkspace = document.querySelector('#staffReports');
if (staffReportWorkspace) {
    const reportModal = document.querySelector('#reportPreviewModal');
    const reportTable = document.querySelector('#reportPreviewTable');
    const reportPagination = document.querySelector('#reportPreviewPagination');
    const reportFooter = document.querySelector('#reportPreviewFooter');
    const reportSummary = document.querySelector('#reportPreviewSummary');
    let activeReport = null;
    let activeReportPage = 1;
    let activeReportTrigger = null;
    const reportPageSize = 10;

    function filteredStaffReport(key) {
        const report = staffReports[key];
        if (!report) return null;

        const fromDate = staffReportWorkspace.querySelector('[aria-label="Staff report from date"]').value;
        const toDate = staffReportWorkspace.querySelector('[aria-label="Staff report to date"]').value;
        if (fromDate && toDate && fromDate > toDate) {
            window.alert('The start date must be on or before the end date.');
            return null;
        }

        const rows = report.rows.filter(row => {
            if ((!fromDate && !toDate) || !Number.isInteger(report.dateColumn)) return true;

            const startDate = String(row[report.dateColumn] || '');
            const endDate = String(row[report.rangeEndColumn ?? report.dateColumn] || startDate);
            if (!startDate) return false;
            return (!fromDate || endDate >= fromDate) && (!toDate || startDate <= toDate);
        });

        return { ...report, rows };
    }

    function renderStaffReportPage() {
        if (!activeReport) return;

        const totalPages = Math.max(1, Math.ceil(activeReport.rows.length / reportPageSize));
        activeReportPage = Math.min(Math.max(activeReportPage, 1), totalPages);
        const startIndex = (activeReportPage - 1) * reportPageSize;
        const pageRows = activeReport.rows.slice(startIndex, startIndex + reportPageSize);
        const table = document.createElement('table');
        table.className = 'data-table';
        const head = document.createElement('thead');
        const headingRow = document.createElement('tr');

        activeReport.headers.forEach(header => {
            const cell = document.createElement('th');
            cell.textContent = header;
            headingRow.append(cell);
        });
        head.append(headingRow);

        const body = document.createElement('tbody');
        if (pageRows.length) {
            pageRows.forEach(row => {
                const tableRow = document.createElement('tr');
                row.forEach(value => {
                    const cell = document.createElement('td');
                    cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
                    tableRow.append(cell);
                });
                body.append(tableRow);
            });
        } else {
            const tableRow = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = activeReport.headers.length;
            cell.textContent = 'No records match the selected date range.';
            tableRow.append(cell);
            body.append(tableRow);
        }

        table.append(head, body);
        reportTable.replaceChildren(table);
        reportFooter.textContent = activeReport.rows.length
            ? `Showing ${startIndex + 1} to ${startIndex + pageRows.length} of ${activeReport.rows.length} records`
            : 'Showing 0 of 0 records';
        reportPagination.innerHTML = window.peopleSpherePaginationMarkup(
            activeReportPage,
            totalPages,
            'data-staff-report-page',
        );
    }

    function showStaffReport(key, trigger, shouldPrint = false) {
        const report = filteredStaffReport(key);
        if (!report) return;

        activeReport = report;
        activeReportPage = 1;
        activeReportTrigger = trigger;
        document.querySelector('#reportPreviewTitle').textContent = trigger.dataset.reportName;
        reportSummary.textContent = `${report.rows.length} ${report.rows.length === 1 ? 'record' : 'records'}`;
        renderStaffReportPage();
        reportModal.classList.add('open');
        reportModal.querySelector('.close-modal').focus();

        if (shouldPrint) window.setTimeout(() => window.print(), 50);
    }

    function exportStaffReport(key) {
        const report = filteredStaffReport(key);
        if (!report) return;

        const csvValue = value => {
            let text = String(value ?? '');
            if (/^\s*[=+\-@]/.test(text)) text = `'${text}`;
            return `"${text.replaceAll('"', '""')}"`;
        };
        const csv = [report.headers, ...report.rows]
            .map(row => row.map(csvValue).join(','))
            .join('\r\n');
        const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${key}.csv`;
        link.hidden = true;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    staffReportWorkspace.addEventListener('click', event => {
        const button = event.target.closest('[data-staff-report-action]');
        if (!button) return;

        const action = button.dataset.staffReportAction;
        if (action === 'export') {
            exportStaffReport(button.dataset.reportKey);
            return;
        }

        showStaffReport(
            button.dataset.reportKey,
            button,
            action === 'print',
        );
    });

    reportModal.addEventListener('click', event => {
        const pageButton = event.target.closest('[data-staff-report-page]');
        if (pageButton) {
            activeReportPage = Number(pageButton.dataset.staffReportPage);
            renderStaffReportPage();
            return;
        }

        if (event.target === reportModal || event.target.closest('.close-modal')) {
            reportModal.classList.remove('open');
            activeReportTrigger?.focus();
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && reportModal.classList.contains('open')) {
            reportModal.classList.remove('open');
            activeReportTrigger?.focus();
        }
    });
}
