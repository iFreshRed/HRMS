const reviewModal = document.getElementById('reviewModal');
const leaveDetailModal = document.getElementById('leaveDetailModal');
const payrollDetailModal = document.getElementById('payrollDetailModal');
const reportPreviewModal = document.getElementById('reportPreviewModal');
const toast = document.getElementById('toast');
const workspaceContent = document.getElementById('workspaceContent');
const dashboardContent = workspaceContent.innerHTML;
const pageTitle = document.getElementById('pageTitle');
const pageSubtitle = document.getElementById('pageSubtitle');
const pageBackLink = document.getElementById('pageBackLink');
const headerActions = document.getElementById('headerActions');
const mainContent = document.querySelector('.main');
let toastTimer;
let activeWorkspace = 'dashboard';
let activeLeaveTab = 'Pending';
let activeDashboardLeaveRequest = null;
let nextEmployeeNumber = 33;
const WORKSPACE_PAGE_SIZE = 20;
let currentWorkspacePage = 1;
let activeReportPreview = null;
let currentReportPreviewPage = 1;
let employeePhotoDataUrl = '';
let employeeDepartmentBackLink = false;
let editingEmployeeIndex = null;
let departmentDialog = null;
let departmentDialogTrigger = null;
let nextFilterControlId = 0;

const employeeRows = [
    { name: 'Mary Faith Alicaway', department: 'CUSTOMS', role: 'Teaching' },
    { name: 'Nathaniel Rolando Castellano', department: 'TOURISM', role: 'Teaching' },
    { name: 'John Christian Lopez', department: 'CTE', role: 'Teaching' },
    { name: 'Manuelito Pada', department: 'TOURISM', role: 'Teaching' },
    { name: 'Charlie Pagapong', department: 'CTE', role: 'Teaching' },
    { name: 'Keith Enjambre', department: 'NURSING', role: 'Teaching' },
    { name: 'Marjorie Gomez', department: 'CRIMINOLOGY', role: 'Teaching' },
    { name: 'Geoffrey Cabotaje', department: 'CRIMINOLOGY', role: 'Dean' },
    { name: 'Phillip Simone Ponce', department: 'CTE', role: 'Teaching' },
    { name: 'Elisha De Los Reyes', department: 'CCS', role: 'Teaching' },
    { name: 'Jyan Patrick Sanchez', department: 'CCS', role: 'Teaching' },
    { name: 'Xavier Diaz', department: 'CCS', role: 'Teaching' },
    { name: 'Shyriel Arcala', department: 'CCS', role: 'Teaching' },
    { name: 'Mike Lindayao', department: 'CRIMINOLOGY', role: 'Teaching' },
    { name: 'Nifzel Jackaria', department: 'CCS', role: 'Teaching' },
    { name: 'Mharky Dayao', department: 'NURSING', role: 'Teaching' },
    { name: 'Christine Joy Dayagloan', department: 'CUSTOMS', role: 'Teaching' },
    { name: 'John Aaron Morales', department: 'NURSING', role: 'Teaching' },
    { name: 'Ken Cantos', department: 'CTE', role: 'Teaching' },
    { name: 'Mary Joy Paete', department: 'TOURISM', role: 'Teaching' },
    { name: 'Eumer Sonza', department: 'NURSING', role: 'Dean' },
    { name: 'Joerex Lumectin', department: 'CUSTOMS', role: 'Teaching' },
    { name: 'Denniel Cabrera', department: 'TOURISM', role: 'Dean' },
    { name: 'Dwight Dapit', department: 'CTE', role: 'Dean' },
    { name: 'Vincent Abdomen', department: 'CRIMINOLOGY', role: 'Teaching' },
    { name: 'Jann Vincent Aranas', department: 'NURSING', role: 'Teaching' },
    { name: 'Richard Segovia', department: 'CUSTOMS', role: 'Dean' },
    { name: 'Jean Lazarito', department: 'TOURISM', role: 'Teaching' },
    { name: 'Kashmir Jaz Siton', department: 'NURSING', role: 'Teaching' },
    { name: 'Tricia Jane Monterona', department: 'CUSTOMS', role: 'Teaching' },
    { name: 'Ashley Missy Paran', department: 'CCS', role: 'Dean' },
    { name: 'Levi Lloyd Liwagon', department: 'CRIMINOLOGY', role: 'Teaching' }
].map((employee, index) => ({
    ...employee,
    id: `EMP-${String(index + 1).padStart(4, '0')}`,
    initials: employeeInitials(employee.name),
    status: 'Active',
    email: ''
}));

const attendanceSamples = [
    { in: '08:02', out: '17:05', hours: '9h 03m', status: 'Present' },
    { in: '08:00', out: '17:00', hours: '9h 00m', status: 'Present' },
    { in: '08:41', out: '17:30', hours: '8h 49m', status: 'Present' },
    { in: '07:55', out: '17:00', hours: '9h 05m', status: 'Present' },
    { in: '08:20', out: '17:02', hours: '8h 42m', status: 'Late' },
    { in: '08:00', out: '17:02', hours: '9h 02m', status: 'Present' },
    { in: '—', out: '—', hours: '—', status: 'On leave' },
    { in: '08:03', out: '17:00', hours: '8h 57m', status: 'Present' }
];
const attendanceRows = employeeRows.map((employee, index) => ({
    name: employee.name,
    initials: employee.initials,
    department: employee.department,
    ...attendanceSamples[index % attendanceSamples.length]
}));

const leaveSamples = [
    { type: 'Vacation', dates: 'Dec 15–19', days: '5', status: 'Pending', reason: 'Family vacation; travel dates are already arranged.' },
    { type: 'Sick leave', dates: 'Dec 9', days: '1', status: 'Pending', reason: 'Fever and flu symptoms; needs time to recover.' },
    { type: 'Personal', dates: 'Dec 12', days: '1', status: 'Pending', reason: 'Personal appointment that cannot be rescheduled.' },
    { type: 'Vacation', dates: 'Dec 22–26', days: '3', status: 'Approved', reason: 'Visiting family during the requested dates.' },
    { type: 'Sick leave', dates: 'Dec 8', days: '1', status: 'Approved', reason: 'Medical checkup and recovery day.' },
    { type: 'Personal', dates: 'Dec 4', days: '1', status: 'Rejected', reason: 'Urgent family matter requiring a day off.' }
];
const leaveRows = employeeRows.slice(0, leaveSamples.length).map((employee, index) => ({
    name: employee.name,
    initials: employee.initials,
    department: employee.department,
    ...leaveSamples[index]
}));

const departmentNames = ['CCS', 'NURSING', 'CUSTOMS', 'TOURISM', 'CTE', 'CRIMINOLOGY'];
const departmentColors = ['mint', 'sand', 'lavender'];
const departments = departmentNames.map((name, index) => ({
    name,
    count: employeeRows.filter(employee => employee.department === name).length,
    description: 'Academic department',
    lead: employeeRows.find(employee => employee.department === name && employee.role === 'Dean')?.name || 'Not assigned',
    color: departmentColors[index % departmentColors.length]
}));

const payrollStatuses = ['Paid', 'Paid', 'Draft', 'Paid', 'Draft'];
const payrollRows = employeeRows.map((employee, index) => ({
    name: employee.name,
    initials: employee.initials,
    department: employee.department,
    basic: '[0.00]',
    deductions: '[0.00]',
    net: '[0.00]',
    status: payrollStatuses[index % payrollStatuses.length]
}));

function employeeInitials(name) {
    const nameParts = name.trim().split(/\s+/);
    return `${nameParts[0]?.[0] || ''}${nameParts[nameParts.length - 1]?.[0] || ''}`.toUpperCase();
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[character]);
}

function personCell(name, initials, extra, photo = '') {
    const avatar = photo
        ? `<img src="${escapeHtml(photo)}" alt="">`
        : escapeHtml(initials);
    return `<div class="person-cell"><span class="leave-avatar">${avatar}</span><span><strong>${escapeHtml(name)}</strong><small>${escapeHtml(extra)}</small></span></div>`;
}

function statusPill(status) {
    const tone = ['Late', 'Pending', 'Draft', 'Inactive'].includes(status) ? 'orange' :
        ['On leave'].includes(status) ? 'purple' :
        ['Absent', 'Rejected'].includes(status) ? 'gray' : '';
    return `<span class="pill ${tone}">${escapeHtml(status)}</span>`;
}

function employeeWorkspace() {
    return `
        <div class="filter-toolbar">
            <label class="workspace-search" aria-label="Search employees"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by name or employee no."></label>
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Active</option><option>On leave</option><option>Inactive</option></select>
        </div>
        <div class="table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table employee-table"><thead><tr><th>Employee</th><th>Department</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        ${employeeRows.map((employee, index) => `<tr data-searchable="${escapeHtml(`${employee.name} ${employee.id} ${employee.email} ${employee.department} ${employee.role}`.toLowerCase())}" data-department="${escapeHtml(employee.department)}" data-status="${escapeHtml(employee.status)}"><td>${personCell(employee.name, employee.initials, employee.id, employee.photo)}</td><td>${escapeHtml(employee.department)}</td><td>${escapeHtml(employee.role)}</td><td>${statusPill(employee.status)}</td><td class="employee-actions"><button class="icon-action" type="button" aria-label="Edit ${escapeHtml(employee.name)}" title="Edit employee" data-action="edit-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="edit" aria-hidden="true"></span></button><button class="icon-action danger" type="button" aria-label="Delete ${escapeHtml(employee.name)}" title="Delete employee" data-action="delete-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="delete" aria-hidden="true"></span></button></td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function attendanceWorkspace() {
    return `
        <div class="workspace-stats attendance-stats"><div class="summary-card mint"><span>Present</span><strong>[0]</strong></div><div class="summary-card sand"><span>Late</span><strong>[0]</strong></div><div class="summary-card lavender"><span>On leave</span><strong>[0]</strong></div><div class="summary-card rust"><span>Absent</span><strong>[0]</strong></div></div>
        <div class="filter-toolbar attendance-filters">
            <label class="workspace-search" aria-label="Search employees"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <input class="date-input" type="date" aria-label="Attendance date">
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Present</option><option>Late</option><option>On leave</option><option>Absent</option></select>
        </div>
        <div class="table-card attendance-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table attendance-table"><thead><tr><th>Employee</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Status</th></tr></thead><tbody>
        ${attendanceRows.map(row => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.status}`.toLowerCase())}" data-department="${escapeHtml(row.department)}" data-status="${escapeHtml(row.status)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${row.in}</td><td>${row.out}</td><td>${row.hours}</td><td>${statusPill(row.status)}</td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function leaveWorkspace() {
    const pendingCount = leaveRows.filter(row => row.status === 'Pending').length;
    return `
        <div class="status-tabs" role="tablist" aria-label="Leave request status">
            ${['Pending', 'Approved', 'Rejected', 'All'].map(tab => `<button class="status-tab ${activeLeaveTab === tab ? 'active' : ''}" type="button" role="tab" aria-selected="${activeLeaveTab === tab}" data-tab-status="${tab}">${tab}${tab === 'Pending' ? `<span class="status-count">[${pendingCount}]</span>` : ''}</button>`).join('')}
        </div>
        <div class="filter-toolbar leave-filters">
            <label class="workspace-search" aria-label="Search leave requests"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <select class="filter-select" data-filter="type" aria-label="Filter by leave type"><option value="">All leave types</option><option>Vacation</option><option>Sick leave</option><option>Personal</option></select>
        </div>
        <div class="table-card leave-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table leave-table"><thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Reason</th><th>Decision</th></tr></thead><tbody>
        ${leaveRows.map((row, index) => `<tr data-searchable="${escapeHtml(`${row.name} ${row.type} ${row.dates} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}" data-type="${escapeHtml(row.type)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${escapeHtml(row.type)}</td><td>${escapeHtml(row.dates)}</td><td>${row.days}</td><td>${statusPill(row.status)}</td><td><button class="table-action leave-view" type="button" data-action="view-leave" data-index="${index}">View</button></td><td>${row.status === 'Pending' ? `<button class="decision-button approve" type="button" data-action="approve-leave" data-index="${index}">Approve</button><button class="decision-button reject" type="button" data-action="decline-leave" data-index="${index}">Reject</button>` : '—'}</td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function departmentsWorkspace() {
    return `<div class="workspace-toolbar"><p>The teams that make up your company.</p><div class="filter-row"><span class="pill">${departments.length} departments</span></div></div><div class="department-grid">
        ${departments.map(department => `<article class="department-card color-${escapeHtml(department.color || 'mint')}" data-searchable="${escapeHtml(`${department.name} ${department.code || ''} ${department.lead}`.toLowerCase())}"><div class="card-heading"><h2>${escapeHtml(department.name)}</h2><div class="department-card-badges"><span class="pill">${department.count} people</span><span class="pill ${department.status === 'Inactive' ? 'gray' : ''}">${escapeHtml(department.status || 'Active')}</span></div></div><p>${escapeHtml(department.description)}</p><div class="dept-meta">${department.code ? `Department code: ${escapeHtml(department.code)} · ` : ''}Department lead: ${escapeHtml(department.lead)}</div><div class="card-buttons"><button class="secondary" data-action="view-department" data-name="${escapeHtml(department.name)}">View team</button><button class="secondary" data-action="edit-department" data-name="${escapeHtml(department.name)}"><span class="ui-icon" data-icon="edit" aria-hidden="true"></span>Edit</button></div></article>`).join('')}
    </div>`;
}

function payrollWorkspace() {
    return `<div class="workspace-stats payroll-stats"><div class="summary-card mint"><span>Total net pay</span><strong>[PHP 0.00]</strong></div><div class="summary-card sand"><span>Total deductions</span><strong>[PHP 0.00]</strong></div><div class="summary-card lavender"><span>Employees paid</span><strong>[0]</strong></div></div>
        <div class="filter-toolbar payroll-filters">
            <label class="workspace-search" aria-label="Search payroll records"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <select class="filter-select" aria-label="Pay period"><option>Dec 1 – Dec 15</option><option>Nov 16 – Nov 30</option></select>
            <select class="filter-select" data-filter="status" aria-label="Filter by payroll status"><option value="">All statuses</option><option>Paid</option><option>Draft</option></select>
        </div>
        <div class="table-card payroll-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table payroll-table"><thead><tr><th>Employee</th><th>Basic pay</th><th>Deductions</th><th>Net pay</th><th>Status</th><th>Payslip</th></tr></thead><tbody>
        ${payrollRows.map(row => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${row.basic}</td><td>${row.deductions}</td><td><strong>${row.net}</strong></td><td>${statusPill(row.status)}</td><td><button class="table-action payroll-view" data-action="payroll-view" data-name="${escapeHtml(row.name)}">View</button></td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function reportsWorkspace() {
    const reports = [
        ['Employee masterlist', 'Every employee with department, position, hire date and status.'],
        ['Attendance summary', 'Days present, late and absent for each employee in the period.'],
        ['Leave summary', 'Approved, pending and rejected leave by type and employee.'],
        ['Payroll summary', 'Basic pay, deductions and net pay per pay period.'],
        ['Headcount by department', 'Active employee counts for each department.'],
        ['New hires and exits', 'Who joined or left during the selected dates.']
    ];
    return `<div class="report-filters">
            <label>From<input class="date-input" type="date" aria-label="From date"></label>
            <label>To<input class="date-input" type="date" aria-label="To date"></label>
            <label>Department<select class="filter-select" aria-label="Report department"><option>All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select></label>
        </div>
        <div class="report-grid">
        ${reports.map(([name, description]) => `<article class="report-card" data-searchable="${escapeHtml(`${name} ${description}`.toLowerCase())}"><div class="report-icon"><span class="ui-icon" data-icon="reports" aria-hidden="true"></span></div><h2>${escapeHtml(name)}</h2><p>${escapeHtml(description)}</p><div class="card-buttons"><button class="primary" data-action="report-view" data-name="${escapeHtml(name)}">View</button><button class="secondary" data-action="print-report" data-name="${escapeHtml(name)}">Print</button><button class="secondary" data-action="export-report" data-name="${escapeHtml(name)}">Export CSV</button></div></article>`).join('')}
    </div>`;
}

function formatDateValue(value) {
    if (!value) return 'Choose date';
    const [year, month, day] = value.split('-').map(Number);
    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    }).format(new Date(year, month - 1, day));
}

function renderCalendar(picker, date) {
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const input = picker.querySelector('.date-input');
    const today = new Date();
    const todayValue = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
    const monthValue = `${year}-${String(month + 1).padStart(2, '0')}`;
    const cells = Array.from({ length: firstWeekday }, () => '<span class="date-calendar-empty" aria-hidden="true"></span>');

    for (let day = 1; day <= daysInMonth; day += 1) {
        const value = `${monthValue}-${String(day).padStart(2, '0')}`;
        const classes = [
            'date-calendar-day',
            value === input.value ? 'selected' : '',
            value === todayValue ? 'today' : ''
        ].filter(Boolean).join(' ');
        cells.push(`<button class="${classes}" type="button" data-calendar-date="${value}" aria-label="${formatDateValue(value)}" aria-pressed="${value === input.value}">${day}</button>`);
    }

    picker.dataset.calendarMonth = monthValue;
    picker.querySelector('[data-calendar-title]').textContent =
        new Intl.DateTimeFormat('en', { month: 'long', year: 'numeric' }).format(date);
    picker.querySelector('[data-calendar-days]').innerHTML = cells.join('');
}

function updateFilterSelect(wrapper) {
    const select = wrapper.querySelector('select.filter-select');
    const trigger = wrapper.querySelector('[data-select-toggle]');
    const selectedOption = select.selectedOptions[0];
    trigger.querySelector('[data-select-label]').textContent = selectedOption?.textContent || '';
    wrapper.querySelectorAll('[data-select-option]').forEach(option => {
        option.setAttribute('aria-selected', String(option.dataset.value === select.value));
    });
}

function enhanceWorkspaceControls(container) {
    container.querySelectorAll('.filter-toolbar .filter-select, .report-filters .filter-select').forEach(select => {
        const wrapper = document.createElement('div');
        const optionsId = `filter-options-${nextFilterControlId}`;
        nextFilterControlId += 1;
        wrapper.className = 'filter-select-wrap';
        wrapper.innerHTML = `
            <button class="filter-select-trigger" type="button" data-select-toggle aria-haspopup="listbox" aria-expanded="false" aria-controls="${optionsId}" aria-label="${escapeHtml(select.getAttribute('aria-label') || 'Choose an option')}">
                <span data-select-label></span>
                <svg class="filter-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"></path></svg>
            </button>
            <div class="filter-select-menu" id="${optionsId}" role="listbox" hidden>
                ${[...select.options].map(option => `<button class="filter-select-option" type="button" role="option" data-select-option data-value="${escapeHtml(option.value)}" aria-selected="${option.selected}">${escapeHtml(option.textContent)}</button>`).join('')}
            </div>`;
        select.classList.add('native-filter-select');
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        select.parentNode.insertBefore(wrapper, select);
        wrapper.prepend(select);
        select.addEventListener('change', () => updateFilterSelect(wrapper));
        updateFilterSelect(wrapper);
    });

    container.querySelectorAll('.filter-toolbar .date-input, .report-filters .date-input').forEach(input => {
        const picker = document.createElement('div');
        picker.className = 'date-picker';
        picker.innerHTML = `
            <button class="date-picker-trigger" type="button" data-date-toggle aria-haspopup="dialog" aria-expanded="false" aria-label="${escapeHtml(input.getAttribute('aria-label') || 'Choose a date')}">
                <span data-date-label>${formatDateValue(input.value)}</span>
                <svg class="date-picker-icon" viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="12" rx="2"></rect><path d="M7 3v4M13 3v4M3 9h14"></path></svg>
            </button>
            <div class="date-calendar" role="dialog" aria-label="Choose a date" hidden>
                <div class="date-calendar-header">
                    <button class="calendar-nav" type="button" data-calendar-step="-1" aria-label="Previous month">‹</button>
                    <strong data-calendar-title></strong>
                    <button class="calendar-nav" type="button" data-calendar-step="1" aria-label="Next month">›</button>
                </div>
                <div class="date-calendar-weekdays" aria-hidden="true"><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span><span>Su</span></div>
                <div class="date-calendar-days" data-calendar-days></div>
                <button class="date-calendar-clear" type="button" data-clear-date>Clear date</button>
            </div>`;
        input.classList.add('native-date-input');
        input.setAttribute('aria-hidden', 'true');
        input.tabIndex = -1;
        input.parentNode.insertBefore(picker, input);
        picker.prepend(input);
        input.addEventListener('change', () => {
            picker.querySelector('[data-date-label]').textContent = formatDateValue(input.value);
        });
    });
}

function closeWorkspaceControls(except = null, restoreFocus = false) {
    workspaceContent.querySelectorAll('.filter-select-wrap.is-open, .date-picker.is-open').forEach(control => {
        if (control === except) return;
        control.classList.remove('is-open');
        const trigger = control.querySelector('[data-select-toggle], [data-date-toggle]');
        const popup = control.querySelector('.filter-select-menu, .date-calendar');
        trigger.setAttribute('aria-expanded', 'false');
        popup.hidden = true;
        if (restoreFocus) trigger.focus();
    });
}

function getReportData(name) {
    switch (name) {
        case 'Employee masterlist':
            return {
                headers: ['Employee ID', 'Name', 'Department', 'Position', 'Email', 'Status'],
                rows: employeeRows.map(employee => [employee.id, employee.name, employee.department, employee.role, employee.email, employee.status])
            };
        case 'Attendance summary':
            return {
                headers: ['Employee', 'Department', 'Time in', 'Time out', 'Hours', 'Status'],
                rows: attendanceRows.map(row => [row.name, row.department, row.in, row.out, row.hours, row.status])
            };
        case 'Leave summary':
            return {
                headers: ['Employee', 'Department', 'Leave type', 'Dates', 'Days', 'Status', 'Reason'],
                rows: leaveRows.map(row => [row.name, row.department, row.type, row.dates, row.days, row.status, row.reason])
            };
        case 'Payroll summary':
            return {
                headers: ['Employee', 'Department', 'Basic pay', 'Deductions', 'Net pay', 'Status'],
                rows: payrollRows.map(row => [row.name, row.department, row.basic, row.deductions, row.net, row.status])
            };
        case 'Headcount by department':
            return {
                headers: ['Department', 'Headcount', 'Lead', 'Description'],
                rows: departments.map(department => [department.name, department.count, department.lead, department.description])
            };
        case 'New hires and exits':
            return {
                headers: ['Employee', 'Department', 'Position', 'Hire date', 'Status'],
                rows: employeeRows
                    .filter(employee => employee.hireDate || employee.status === 'Inactive')
                    .map(employee => [employee.name, employee.department, employee.role, employee.hireDate || '', employee.status])
            };
        default:
            return null;
    }
}

function getFilteredReportData(name) {
    const report = getReportData(name);
    if (!report) return null;

    const selectedDepartment = workspaceContent.querySelector('[aria-label="Report department"]')?.value;
    const departmentColumn = report.headers.indexOf('Department');
    if (!selectedDepartment || selectedDepartment === 'All departments' || departmentColumn === -1) return report;

    return {
        ...report,
        rows: report.rows.filter(row => row[departmentColumn] === selectedDepartment)
    };
}

function showReportPreview(name) {
    const report = getFilteredReportData(name);
    if (!report) {
        showToast('Could not load this report.');
        return;
    }

    activeReportPreview = report;
    currentReportPreviewPage = 1;
    document.getElementById('reportPreviewTitle').textContent = name;
    document.getElementById('reportPreviewSummary').textContent =
        `${report.rows.length} ${report.rows.length === 1 ? 'record' : 'records'}`;
    renderReportPreviewPage();
    openModal(reportPreviewModal);
}

function renderReportPreviewPage() {
    if (!activeReportPreview) return;

    const report = activeReportPreview;
    const totalPages = Math.max(1, Math.ceil(report.rows.length / WORKSPACE_PAGE_SIZE));
    currentReportPreviewPage = Math.min(Math.max(currentReportPreviewPage, 1), totalPages);
    const startIndex = (currentReportPreviewPage - 1) * WORKSPACE_PAGE_SIZE;
    const pageRows = report.rows.slice(startIndex, startIndex + WORKSPACE_PAGE_SIZE);
    document.getElementById('reportPreviewTable').innerHTML = `
        <table class="data-table">
            <thead><tr>${report.headers.map(header => `<th>${escapeHtml(header)}</th>`).join('')}</tr></thead>
            <tbody>${pageRows.length
                ? pageRows.map(row => `<tr>${row.map(value => `<td>${escapeHtml(value === '' || value === null || value === undefined ? '—' : value)}</td>`).join('')}</tr>`).join('')
                : `<tr><td colspan="${report.headers.length}">No records match this report.</td></tr>`}
            </tbody>
        </table>`;

    const footer = document.getElementById('reportPreviewFooter');
    const start = report.rows.length ? startIndex + 1 : 0;
    const end = Math.min(startIndex + pageRows.length, report.rows.length);
    footer.textContent = report.rows.length
        ? `Showing ${start} to ${end} of ${report.rows.length} records`
        : 'Showing 0 of 0 records';
    document.getElementById('reportPreviewPagination').innerHTML =
        Array.from({ length: totalPages }, (_, index) => {
            const page = index + 1;
            return `<button class="${page === currentReportPreviewPage ? 'active' : ''}" type="button" data-report-page="${page}" aria-current="${page === currentReportPreviewPage ? 'page' : 'false'}">${page}</button>`;
        }).join('');
}

function downloadCsv(filename, headers, rows) {
    const escapeCsvValue = value => {
        const text = String(value ?? '');
        const safeText = /^[\t\r\n=+\-@]/.test(text) ? `'${text}` : text;
        return `"${safeText.replace(/"/g, '""')}"`;
    };
    const csv = [headers, ...rows]
        .map(row => row.map(escapeCsvValue).join(','))
        .join('\r\n');
    const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.hidden = true;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function reportFilename(name) {
    return `${name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.csv`;
}

function exportReport(name) {
    const report = getFilteredReportData(name);
    if (!report) {
        showToast('Could not export this report.');
        return;
    }

    downloadCsv(reportFilename(name), report.headers, report.rows);
    showToast(`${name} exported as CSV.`);
}

function addEmployeeWorkspace(employee = null) {
    const nameParts = employee?.name.trim().split(/\s+/) || [];
    const firstName = nameParts.length > 1 ? nameParts.slice(0, -1).join(' ') : nameParts[0] || '';
    const lastName = nameParts.length > 1 ? nameParts[nameParts.length - 1] : '';
    const employeeId = employee?.id || `EMP-${String(nextEmployeeNumber).padStart(4, '0')}`;
    const photoPreview = employee?.photo
        ? `<img src="${escapeHtml(employee.photo)}" alt="">`
        : '<span class="employee-photo-plus" aria-hidden="true">+</span>';
    return `<section class="employee-form-card">
        <form class="employee-form" id="employeeForm" ${employee ? `data-employee-index="${employeeRows.indexOf(employee)}"` : ''}>
            <div class="employee-photo-field">
                <label class="employee-photo-trigger" for="employeePhoto" aria-label="Choose profile photo">
                    <span class="employee-photo-preview" id="employeePhotoPreview">${photoPreview}</span>
                </label>
                <div class="employee-photo-details">
                    <label for="employeePhoto">Profile photo</label>
                    <input id="employeePhoto" name="photo" type="file" accept=".png,image/png">
                    <small>PNG only, up to 2 MB.</small>
                    <p class="employee-photo-error" id="employeePhotoError" role="alert" hidden></p>
                </div>
            </div>
            <div class="employee-form-grid">
                <div class="employee-field"><label for="firstName">First name <span>*</span></label><input id="firstName" name="firstName" type="text" value="${escapeHtml(firstName)}" placeholder="Enter first name" autocomplete="given-name" required></div>
                <div class="employee-field"><label for="lastName">Last name <span>*</span></label><input id="lastName" name="lastName" type="text" value="${escapeHtml(lastName)}" placeholder="Enter last name" autocomplete="family-name" required></div>
                <div class="employee-field"><label for="email">Email ${employee ? '' : '<span>*</span>'}</label><input id="email" name="email" type="email" value="${escapeHtml(employee?.email || '')}" placeholder="name@company.com" autocomplete="email" ${employee ? '' : 'required'}></div>
                <div class="employee-field"><label for="employeeNo">Employee no. <span>*</span></label><input id="employeeNo" name="employeeNo" type="text" value="${employeeId}" readonly required></div>
                <div class="employee-field"><label for="department">Department <span>*</span></label><select id="department" name="department" required><option value="" ${employee ? '' : 'selected'} disabled>Select department</option>${departments.map(item => `<option value="${escapeHtml(item.name)}" ${employee?.department === item.name ? 'selected' : ''}>${escapeHtml(item.name)}</option>`).join('')}</select></div>
                <div class="employee-field"><label for="role">Position</label><input id="role" name="role" type="text" value="${escapeHtml(employee?.role || '')}" placeholder="Teaching"></div>
                <div class="employee-field"><label for="hireDate">Hire date</label><input id="hireDate" name="hireDate" type="date" value="${escapeHtml(employee?.hireDate || '')}"></div>
                <div class="employee-field"><label for="status">Status</label><select id="status" name="status"><option ${employee?.status === 'Active' || !employee ? 'selected' : ''}>Active</option><option ${employee?.status === 'On leave' ? 'selected' : ''}>On leave</option><option ${employee?.status === 'Inactive' ? 'selected' : ''}>Inactive</option></select></div>
            </div>
            <div class="employee-form-actions">
                <button class="employee-cancel secondary" type="button" data-action="cancel-add-employee">Cancel</button>
                <button class="employee-save primary" type="submit">${employee ? 'Update employee' : 'Save employee'}</button>
            </div>
        </form>
    </section>`;
}

function addDepartmentWorkspace() {
    return `<section class="employee-form-card department-form-card">
        <form class="employee-form department-form" id="departmentForm">
            <div class="employee-form-grid">
                <div class="employee-field department-field"><label for="departmentName">Department name <span>*</span></label><input id="departmentName" name="name" type="text" placeholder="Finance" maxlength="80" autocomplete="organization-title" required></div>
                <div class="employee-field department-field"><label for="departmentCode">Department code</label><input id="departmentCode" name="code" type="text" placeholder="FIN" maxlength="12" autocomplete="off"></div>
                <div class="employee-field department-field"><label>Department head</label><p class="department-head-note">Assign a head after adding employees to this department.</p></div>
                <div class="employee-field department-field"><label for="departmentStatus">Status</label><select id="departmentStatus" name="status"><option>Active</option><option>Inactive</option></select></div>
                <div class="employee-field department-field department-description-field"><label for="departmentDescription">Description</label><textarea id="departmentDescription" name="description" rows="4" maxlength="500" placeholder="What does this team do?"></textarea><small>A short summary shown on the department card.</small></div>
            </div>
            <fieldset class="department-color-field">
                <legend>Card color</legend>
                <div class="department-color-options">
                    <label class="department-color-option mint"><input type="radio" name="color" value="mint" checked><span>Mint</span></label>
                    <label class="department-color-option sand"><input type="radio" name="color" value="sand"><span>Sand</span></label>
                    <label class="department-color-option lavender"><input type="radio" name="color" value="lavender"><span>Lavender</span></label>
                </div>
            </fieldset>
            <div class="employee-form-actions">
                <button class="employee-cancel secondary" type="button" data-action="cancel-add-department">Cancel</button>
                <button class="employee-save primary" type="submit">Save department</button>
            </div>
        </form>
    </section>`;
}

const workspaceConfig = {
    dashboard: { title: pageTitle.textContent, subtitle: 'A calm look at your people today.' },
    'add-employee': { title: 'Add employee', subtitle: 'Fields marked with an asterisk are required.' },
    'edit-employee': { title: 'Edit employee', subtitle: 'Update this employee’s details.' },
    'add-department': { title: 'Add department', subtitle: 'Fields marked with an asterisk are required.' },
    employees: { title: 'Employees', subtitle: 'Everyone on the team, in one list.' },
    attendance: { title: 'Attendance', subtitle: 'Who is in, who is late, and who is away.' },
    leave: { title: 'Leave requests', subtitle: 'Review and decide on time off.' },
    departments: { title: 'Departments', subtitle: 'The teams that make up your company.' },
    payroll: { title: 'Payroll records', subtitle: 'Pay periods, deductions and net pay.' },
    reports: { title: 'Reports', subtitle: 'Preview printable reports and export your data.' }
};

function headerSearch(placeholder) {
    return `<label class="search" aria-label="${escapeHtml(placeholder)}"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="${escapeHtml(placeholder)}"></label>`;
}

function headerButton(label, action, style = 'primary') {
    return `<button class="${style} header-action" type="button" data-header-action="${action}">${escapeHtml(label)}</button>`;
}

function renderHeaderActions(section) {
    const actions = {
        dashboard: `${headerSearch('Search employees')}${headerButton('Add employee', 'add-employee')}`,
        'add-employee': '',
        'edit-employee': '',
        'add-department': '',
        employees: headerButton('Add employee', 'add-employee'),
        attendance: `${headerButton('Export CSV', 'export-attendance', 'secondary')}${headerButton('Record attendance', 'record-attendance')}`,
        leave: headerButton('New request', 'new-leave'),
        departments: `${headerSearch('Search departments')}${headerButton('Add department', 'add-department')}`,
        payroll: headerButton('Generate payroll', 'generate-payroll'),
        reports: ''
    };
    headerActions.innerHTML = actions[section];
}

function renderWorkspace(section) {
    const config = workspaceConfig[section] || workspaceConfig.dashboard;
    const nextWorkspace = section in workspaceConfig ? section : 'dashboard';
    if (activeWorkspace !== nextWorkspace) currentWorkspacePage = 1;
    activeWorkspace = nextWorkspace;
    if (activeWorkspace !== 'edit-employee') editingEmployeeIndex = null;
    mainContent.classList.toggle('employee-workspace', activeWorkspace === 'employees');
    const isEmployeeFormWorkspace = activeWorkspace === 'add-employee' || activeWorkspace === 'edit-employee';
    const isFormWorkspace = isEmployeeFormWorkspace || activeWorkspace === 'add-department';
    mainContent.classList.toggle('employee-form-workspace', isFormWorkspace);
    const showDepartmentBackLink = activeWorkspace === 'employees' && employeeDepartmentBackLink;
    pageBackLink.hidden = !isFormWorkspace && !showDepartmentBackLink;
    const backToDepartments = activeWorkspace === 'add-department' || showDepartmentBackLink;
    pageBackLink.href = backToDepartments ? '#departments' : '#employees';
    pageBackLink.textContent = backToDepartments ? '← Back to departments' : '← Back to employees';
    if (!isEmployeeFormWorkspace) employeePhotoDataUrl = '';
    pageTitle.textContent = config.title;
    pageSubtitle.textContent = config.subtitle;
    renderHeaderActions(activeWorkspace);
    const highlightedSection = isEmployeeFormWorkspace ? 'employees' :
        activeWorkspace === 'add-department' ? 'departments' : activeWorkspace;
    document.querySelectorAll('.nav a').forEach(link => {
        link.classList.toggle('active', link.dataset.section === highlightedSection);
    });

    if (activeWorkspace === 'dashboard') {
        workspaceContent.innerHTML = dashboardContent;
        return;
    }
    if (activeWorkspace === 'add-employee') {
        workspaceContent.innerHTML = addEmployeeWorkspace();
        return;
    }
    if (activeWorkspace === 'edit-employee') {
        const employee = employeeRows[editingEmployeeIndex];
        if (!employee) {
            showToast('Could not load this employee.');
            navigateToWorkspace('employees');
            return;
        }
        workspaceContent.innerHTML = addEmployeeWorkspace(employee);
        return;
    }
    if (activeWorkspace === 'add-department') {
        workspaceContent.innerHTML = addDepartmentWorkspace();
        return;
    }
    const renderers = {
        employees: employeeWorkspace,
        attendance: attendanceWorkspace,
        leave: leaveWorkspace,
        departments: departmentsWorkspace,
        payroll: payrollWorkspace,
        reports: reportsWorkspace
    };
    workspaceContent.innerHTML = renderers[activeWorkspace]();
    enhanceWorkspaceControls(workspaceContent);
    applyWorkspaceFilters();
}

function navigateToWorkspace(section) {
    if (section !== 'employees') employeeDepartmentBackLink = false;
    if (section !== 'edit-employee') editingEmployeeIndex = null;
    history.replaceState(null, '', section === 'dashboard' ? window.location.pathname : `#${section}`);
    activeLeaveTab = 'Pending';
    renderWorkspace(section);
}

function updateWorkspacePagination() {
    const rows = [...workspaceContent.querySelectorAll('.data-table tbody tr[data-searchable]')];
    if (!rows.length) return;

    const matchingRows = rows.filter(row => row.dataset.filterMatch !== 'false');
    const totalPages = Math.max(1, Math.ceil(matchingRows.length / WORKSPACE_PAGE_SIZE));
    currentWorkspacePage = Math.min(Math.max(currentWorkspacePage, 1), totalPages);
    const firstIndex = (currentWorkspacePage - 1) * WORKSPACE_PAGE_SIZE;
    const visibleRows = matchingRows.slice(firstIndex, firstIndex + WORKSPACE_PAGE_SIZE);

    rows.forEach(row => {
        row.hidden = !visibleRows.includes(row);
    });

    const pagination = workspaceContent.querySelector('[data-pagination]');
    if (pagination) {
        pagination.innerHTML = Array.from({ length: totalPages }, (_, index) => {
            const page = index + 1;
            return `<button class="${page === currentWorkspacePage ? 'active' : ''}" type="button" data-action="page" data-page="${page}" aria-current="${page === currentWorkspacePage ? 'page' : 'false'}">${page}</button>`;
        }).join('');
    }

    const footerSummary = workspaceContent.querySelector('.table-footer > span');
    if (footerSummary) {
        const noun = activeWorkspace === 'employees' ? 'employees' :
            activeWorkspace === 'leave' ? 'requests' : 'records';
        const start = matchingRows.length ? firstIndex + 1 : 0;
        const end = Math.min(firstIndex + visibleRows.length, matchingRows.length);
        footerSummary.textContent = matchingRows.length
            ? `Showing ${start} to ${end} of ${matchingRows.length} ${noun}`
            : `Showing 0 of 0 ${noun}`;
    }
}

function applyWorkspaceFilters() {
    currentWorkspacePage = 1;
    const searchInput = workspaceContent.querySelector('[data-workspace-search]') ||
        headerActions.querySelector('[data-workspace-search]');
    const query = searchInput?.value.trim().toLowerCase() || '';
    const departmentFilter = document.querySelector('[data-filter="department"]')?.value || '';
    const statusFilter = activeWorkspace === 'leave'
        ? (activeLeaveTab === 'All' ? '' : activeLeaveTab)
        : (document.querySelector('[data-filter="status"]')?.value || '');
    const typeFilter = document.querySelector('[data-filter="type"]')?.value || '';
    const searchableItems = [...workspaceContent.querySelectorAll('[data-searchable]')];
    searchableItems.forEach(row => {
        const matchesQuery = !query || row.dataset.searchable.includes(query);
        const matchesDepartment = !departmentFilter || row.dataset.department === departmentFilter;
        const matchesStatus = !statusFilter || row.dataset.status === statusFilter;
        const matchesType = !typeFilter || row.dataset.type === typeFilter;
        const matchesFilters = matchesQuery && matchesDepartment && matchesStatus && matchesType;
        row.dataset.filterMatch = String(matchesFilters);
        row.hidden = !matchesFilters;
    });

    updateWorkspacePagination();
}

function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
}

function openModal(target) {
    target.classList.add('open');
    const focusTarget = target.querySelector('input, .close-modal');
    if (focusTarget) setTimeout(() => focusTarget.focus(), 50);
}

function closeModal(target) {
    target.classList.remove('open');
}

function showPayrollRecord(row, payPeriod) {
    document.getElementById('payrollDetailEmployee').textContent = `${row.name} · ${row.department}`;
    document.getElementById('payrollDetailFields').innerHTML = [
        ['Pay period', payPeriod],
        ['Basic pay', row.basic],
        ['Deductions', row.deductions],
        ['Net pay', row.net],
        ['Status', row.status]
    ].map(([label, value]) => `
        <div class="payroll-detail-field">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value)}</strong>
        </div>
    `).join('');
    openModal(payrollDetailModal);
}

function showLeaveRequestDetails(request) {
    document.getElementById('leaveDetailEmployee').textContent = `${request.name} · ${request.department}`;
    document.getElementById('leaveDetailFields').innerHTML = [
        ['Leave type', request.type],
        ['Dates', request.dates],
        ['Days', request.days],
        ['Status', request.status],
        ['Reason', request.reason || 'No reason provided.']
    ].map(([label, value]) => `
        <div class="leave-detail-field${label === 'Reason' ? ' full' : ''}">
            <span>${escapeHtml(label)}</span>
            ${label === 'Reason'
                ? `<p>${escapeHtml(value)}</p>`
                : `<strong>${escapeHtml(value)}</strong>`}
        </div>
    `).join('');
    openModal(leaveDetailModal);
}

function refreshDepartmentSummaries() {
    departments.forEach(department => {
        department.count = employeeRows.filter(employee => employee.department === department.name).length;
        department.lead = employeeRows.find(employee =>
            employee.department === department.name && employee.role === 'Dean'
        )?.name || 'Not assigned';
    });
}

function updateEmployeeReferences(previousName, employee) {
    [attendanceRows, leaveRows, payrollRows].forEach(rows => {
        rows.forEach(row => {
            if (row.name !== previousName) return;
            row.name = employee.name;
            row.initials = employee.initials;
            row.department = employee.department;
        });
    });
    refreshDepartmentSummaries();
}

function closeDepartmentDialog() {
    if (!departmentDialog) return;
    departmentDialog.remove();
    departmentDialog = null;
    if (departmentDialogTrigger?.isConnected) departmentDialogTrigger.focus();
    departmentDialogTrigger = null;
}

function updateDepartmentHeadDropdown(dropdown) {
    const select = dropdown.querySelector('select');
    const selectedOption = select.selectedOptions[0];
    const toggle = dropdown.querySelector('[data-department-head-toggle]');
    const label = selectedOption?.textContent || 'Not assigned';
    toggle.querySelector('[data-department-head-label]').textContent = label;
    toggle.setAttribute('aria-label', `Department head: ${label}`);
    dropdown.querySelectorAll('[data-department-head-option]').forEach(option => {
        option.setAttribute('aria-selected', String(option.dataset.value === select.value));
    });
}

function enhanceDepartmentHeadDropdown(select) {
    const dropdown = document.createElement('div');
    dropdown.className = 'department-head-dropdown';
    dropdown.innerHTML = `
        <button class="department-head-toggle" type="button" data-department-head-toggle aria-haspopup="listbox" aria-expanded="false" aria-controls="department-head-options">
            <span data-department-head-label></span>
            <svg class="department-head-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"></path></svg>
        </button>
        <div class="department-head-menu" id="department-head-options" role="listbox" hidden>
            ${[...select.options].map(option => `<button class="department-head-option" type="button" role="option" data-department-head-option data-value="${escapeHtml(option.value)}" aria-selected="${option.selected}">${escapeHtml(option.textContent)}</button>`).join('')}
        </div>`;
    select.classList.add('department-head-native');
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;
    select.parentNode.insertBefore(dropdown, select);
    dropdown.prepend(select);
    select.addEventListener('change', () => updateDepartmentHeadDropdown(dropdown));
    updateDepartmentHeadDropdown(dropdown);
}

function openDepartmentDialog(content, className, firstFocusableSelector) {
    closeDepartmentDialog();
    departmentDialogTrigger = document.activeElement;
    departmentDialog = document.createElement('div');
    departmentDialog.className = 'modal-backdrop open department-modal-backdrop';
    departmentDialog.innerHTML = `<section class="modal department-modal ${className}" role="dialog" aria-modal="true" aria-labelledby="departmentDialogTitle">${content}</section>`;
    document.body.append(departmentDialog);

    departmentDialog.addEventListener('click', event => {
        const toggle = event.target.closest('[data-department-head-toggle]');
        if (toggle) {
            const dropdown = toggle.closest('.department-head-dropdown');
            const menu = dropdown.querySelector('.department-head-menu');
            const isOpen = !menu.hidden;
            menu.hidden = isOpen;
            dropdown.classList.toggle('is-open', !isOpen);
            toggle.setAttribute('aria-expanded', String(!isOpen));
            return;
        }

        const option = event.target.closest('[data-department-head-option]');
        if (option) {
            const dropdown = option.closest('.department-head-dropdown');
            const select = dropdown.querySelector('select');
            select.value = option.dataset.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            dropdown.querySelector('.department-head-menu').hidden = true;
            dropdown.classList.remove('is-open');
            dropdown.querySelector('[data-department-head-toggle]').setAttribute('aria-expanded', 'false');
            dropdown.querySelector('[data-department-head-toggle]').focus();
            return;
        }

        const openDropdown = departmentDialog.querySelector('.department-head-dropdown.is-open');
        if (openDropdown && !event.target.closest('.department-head-dropdown')) {
            openDropdown.querySelector('.department-head-menu').hidden = true;
            openDropdown.classList.remove('is-open');
            openDropdown.querySelector('[data-department-head-toggle]').setAttribute('aria-expanded', 'false');
        }

        if (event.target === departmentDialog || event.target.closest('[data-close-department-dialog]')) {
            closeDepartmentDialog();
        }
    });

    departmentDialog.addEventListener('keydown', event => {
        const dropdown = event.target.closest('.department-head-dropdown');
        if (event.key === 'Escape' && dropdown?.classList.contains('is-open')) {
            event.preventDefault();
            dropdown.querySelector('.department-head-menu').hidden = true;
            dropdown.classList.remove('is-open');
            const toggle = dropdown.querySelector('[data-department-head-toggle]');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
            return;
        }

        const option = event.target.closest('[data-department-head-option]');
        if (option) {
            const options = [...option.closest('[role="listbox"]').querySelectorAll('[data-department-head-option]')];
            const index = options.indexOf(option);
            const nextIndex = event.key === 'ArrowDown' ? index + 1 : event.key === 'ArrowUp' ? index - 1 : -1;
            if (nextIndex !== -1) {
                event.preventDefault();
                options[(nextIndex + options.length) % options.length].focus();
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                options[event.key === 'Home' ? 0 : options.length - 1].focus();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                const dropdown = option.closest('.department-head-dropdown');
                dropdown.querySelector('.department-head-menu').hidden = true;
                dropdown.classList.remove('is-open');
                const toggle = dropdown.querySelector('[data-department-head-toggle]');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
            return;
        }

        const toggle = event.target.closest('[data-department-head-toggle]');
        if (toggle && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            if (toggle.getAttribute('aria-expanded') !== 'true') toggle.click();
            const options = [...toggle.closest('.department-head-dropdown').querySelectorAll('[data-department-head-option]')];
            options[event.key === 'ArrowDown' ? 0 : options.length - 1]?.focus();
        }
    });

    departmentDialog.addEventListener('focusout', event => {
        const dropdown = event.target.closest('.department-head-dropdown');
        if (!dropdown || dropdown.contains(event.relatedTarget)) return;
        dropdown.querySelector('.department-head-menu').hidden = true;
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-department-head-toggle]').setAttribute('aria-expanded', 'false');
    });

    const firstFocusable = departmentDialog.querySelector(firstFocusableSelector);
    if (firstFocusable) setTimeout(() => firstFocusable.focus(), 50);
}

function showEditDepartmentDialog(index) {
    const department = departments[index];
    if (!department) return;

    const departmentEmployees = employeeRows.filter(employee => employee.department === department.name);
    const selectedLead = departmentEmployees.some(employee => employee.name === department.lead) ? department.lead : '';
    const employeeOptions = departmentEmployees.map(employee =>
        `<option value="${escapeHtml(employee.name)}" ${selectedLead === employee.name ? 'selected' : ''}>${escapeHtml(employee.name)}</option>`
    ).join('');
    openDepartmentDialog(`
        <div class="modal-header">
            <div><h2 id="departmentDialogTitle">Edit department</h2><p class="department-dialog-subtitle">Update the details for ${escapeHtml(department.name)}.</p></div>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-department-dialog>&times;</button>
        </div>
        <form class="modal-form department-edit-form" data-department-index="${index}">
            <div class="field full"><label for="editDepartmentName">Department name <span>*</span></label><input id="editDepartmentName" name="name" type="text" value="${escapeHtml(department.name)}" maxlength="80" required></div>
            <div class="field full"><label for="editDepartmentLead">Department head</label><select id="editDepartmentLead" name="lead"><option value="" ${!selectedLead ? 'selected' : ''}>Not assigned</option>${employeeOptions}</select></div>
            <div class="field full"><label for="editDepartmentDescription">Description</label><textarea id="editDepartmentDescription" name="description" rows="3" maxlength="500">${escapeHtml(department.description)}</textarea></div>
            <div class="modal-actions"><button class="secondary" type="button" data-close-department-dialog>Cancel</button><button class="primary" type="submit">Save changes</button></div>
        </form>
    `, 'department-edit-modal', '#editDepartmentName');

    enhanceDepartmentHeadDropdown(departmentDialog.querySelector('#editDepartmentLead'));

    departmentDialog.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        const formData = new FormData(event.currentTarget);
        const name = String(formData.get('name') || '').trim();
        const departmentHead = String(formData.get('lead') || '').trim();
        const currentDepartment = departments[index];
        if (!name) {
            showToast('Enter a department name.');
            event.currentTarget.querySelector('#editDepartmentName').focus();
            return;
        }
        if (departments.some((item, itemIndex) => itemIndex !== index && item.name.toLowerCase() === name.toLowerCase())) {
            showToast('A department with this name already exists.');
            event.currentTarget.querySelector('#editDepartmentName').focus();
            return;
        }

        if (departmentHead && !employeeRows.some(employee =>
            employee.name === departmentHead && employee.department === currentDepartment.name
        )) {
            showToast('Choose a department head from this department.');
            return;
        }

        const previousName = currentDepartment.name;
        if (previousName !== name) {
            [employeeRows, attendanceRows, leaveRows, payrollRows].forEach(rows => {
                rows.forEach(row => {
                    if (row.department === previousName) row.department = name;
                });
            });
        }
        currentDepartment.name = name;
        currentDepartment.lead = departmentHead || 'Not assigned';
        currentDepartment.description = String(formData.get('description') || '').trim() || 'No description provided.';
        closeDepartmentDialog();
        renderWorkspace('departments');
        showToast(`${name} department was updated.`);
    });
}

function showDepartmentTeamDialog(index) {
    const department = departments[index];
    if (!department) return;
    const members = employeeRows.filter(employee => employee.department === department.name).slice(0, 5);
    const memberRows = members.map((employee, memberIndex) => `
        <div class="department-team-member">
            <span class="department-team-avatar tone-${memberIndex % 3}">${escapeHtml(employee.initials)}</span>
            <span><strong>${escapeHtml(employee.name)}</strong><small>${escapeHtml(employee.role || 'Team member')}</small></span>
        </div>
    `).join('');

    openDepartmentDialog(`
        <div class="modal-header">
            <div><h2 id="departmentDialogTitle">${escapeHtml(department.name)} team</h2><p class="department-dialog-subtitle">${department.count} people · led by ${escapeHtml(department.lead)}</p></div>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-department-dialog>&times;</button>
        </div>
        <div class="department-team-list">${memberRows || '<p class="department-team-empty">No employees are assigned to this department yet.</p>'}</div>
        <div class="department-team-footer">
            <span>Showing ${members.length} of ${department.count} people.</span>
            <div class="department-team-actions">
                <button class="secondary" type="button" data-close-department-dialog>Close</button>
                <button class="primary" type="button" data-see-department-employees="${index}">See all employees</button>
            </div>
        </div>
    `, 'department-team-modal', '[data-close-department-dialog]');

    departmentDialog.querySelector('[data-see-department-employees]').addEventListener('click', () => {
        const departmentName = department.name;
        closeDepartmentDialog();
        employeeDepartmentBackLink = true;
        navigateToWorkspace('employees');
        const departmentFilter = workspaceContent.querySelector('[data-filter="department"]');
        if (departmentFilter) {
            departmentFilter.value = departmentName;
            applyWorkspaceFilters();
        }
    });
}

headerActions.addEventListener('click', event => {
    const button = event.target.closest('[data-header-action]');
    if (!button) return;

    const messages = {
        'export-attendance': 'Attendance CSV export is ready.',
        'record-attendance': 'Attendance entry is ready.',
        'new-leave': 'Leave request form is ready.',
        'generate-payroll': 'Payroll generation is ready.'
    };

    if (button.dataset.headerAction === 'add-employee') {
        navigateToWorkspace('add-employee');
        return;
    }
    if (button.dataset.headerAction === 'add-department') {
        navigateToWorkspace('add-department');
        return;
    }
    showToast(messages[button.dataset.headerAction] || 'This action is ready.');
});

document.querySelectorAll('.close-modal').forEach(button => {
    button.addEventListener('click', () => closeModal(button.closest('.modal-backdrop')));
});

document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', event => {
        if (event.target === backdrop) closeModal(backdrop);
    });
});

reportPreviewModal.addEventListener('click', event => {
    const button = event.target.closest('[data-report-page]');
    if (!button) return;
    const page = Number(button.dataset.reportPage);
    if (!Number.isInteger(page) || page < 1) return;
    currentReportPreviewPage = page;
    renderReportPreviewPage();
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        closeModal(reviewModal);
        closeModal(leaveDetailModal);
        closeModal(payrollDetailModal);
        closeModal(reportPreviewModal);
        closeDepartmentDialog();
    }
});

function resetEmployeePhotoPreview() {
    const preview = workspaceContent.querySelector('#employeePhotoPreview');
    if (!preview) return;
    const plus = document.createElement('span');
    plus.className = 'employee-photo-plus';
    plus.textContent = '+';
    plus.setAttribute('aria-hidden', 'true');
    preview.replaceChildren(plus);
}

function setEmployeePhotoError(message) {
    const error = workspaceContent.querySelector('#employeePhotoError');
    if (!error) return;
    error.textContent = message;
    error.hidden = !message;
}

function handleEmployeePhotoChange(input) {
    const file = input.files?.[0];
    if (!file) return;

    if (file.type !== 'image/png' || !file.name.toLowerCase().endsWith('.png')) {
        input.value = '';
        employeePhotoDataUrl = '';
        resetEmployeePhotoPreview();
        setEmployeePhotoError('Choose a PNG image (.png).');
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        input.value = '';
        employeePhotoDataUrl = '';
        resetEmployeePhotoPreview();
        setEmployeePhotoError('The photo must be 2 MB or smaller.');
        return;
    }

    setEmployeePhotoError('');
    const reader = new FileReader();
    reader.addEventListener('load', () => {
        if (!input.isConnected || typeof reader.result !== 'string') return;
        employeePhotoDataUrl = reader.result;
        const preview = workspaceContent.querySelector('#employeePhotoPreview');
        if (!preview) return;
        const image = document.createElement('img');
        image.src = employeePhotoDataUrl;
        image.alt = '';
        preview.replaceChildren(image);
    });
    reader.addEventListener('error', () => {
        if (!input.isConnected) return;
        setEmployeePhotoError('The selected photo could not be read. Please choose another file.');
        showToast('Unable to read the selected photo.');
    });
    reader.readAsDataURL(file);
}

workspaceContent.addEventListener('submit', event => {
    if (event.target.matches('#departmentForm')) {
        event.preventDefault();
        const formData = new FormData(event.target);
        const name = String(formData.get('name') || '').trim();
        if (!name) {
            showToast('Enter a department name.');
            workspaceContent.querySelector('#departmentName').focus();
            return;
        }
        if (departments.some(department => department.name.toLowerCase() === name.toLowerCase())) {
            showToast('A department with this name already exists.');
            workspaceContent.querySelector('#departmentName').focus();
            return;
        }

        departments.push({
            name,
            code: String(formData.get('code') || '').trim().toUpperCase(),
            count: 0,
            description: String(formData.get('description') || '').trim() || 'No description provided.',
            lead: String(formData.get('lead') || '').trim() || 'Not assigned',
            status: String(formData.get('status') || 'Active'),
            color: String(formData.get('color') || 'mint')
        });
        navigateToWorkspace('departments');
        showToast(`${name} department was added successfully.`);
        return;
    }
    if (!event.target.matches('#employeeForm')) return;
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const firstName = String(formData.get('firstName') || '').trim();
    const lastName = String(formData.get('lastName') || '').trim();
    const name = `${firstName} ${lastName}`.trim();
    const department = String(formData.get('department') || '').trim();
    const role = String(formData.get('role') || '').trim();
    const email = String(formData.get('email') || '').trim();
    const employeeId = String(formData.get('employeeNo') || '').trim();

    if (form.dataset.employeeIndex !== undefined) {
        const employee = employeeRows[Number(form.dataset.employeeIndex)];
        if (!employee) {
            showToast('Could not update this employee.');
            navigateToWorkspace('employees');
            return;
        }

        const previousName = employee.name;
        Object.assign(employee, {
            name,
            initials: employeeInitials(name),
            department,
            role: role || 'Team member',
            email,
            status: String(formData.get('status') || 'Active'),
            hireDate: String(formData.get('hireDate') || ''),
            photo: employeePhotoDataUrl || employee.photo || ''
        });
        updateEmployeeReferences(previousName, employee);
        navigateToWorkspace('employees');
        showToast(`${name} was updated successfully.`);
        return;
    }

    employeeRows.unshift({
        id: employeeId,
        name,
        initials: employeeInitials(name),
        department,
        role: role || 'Team member',
        email,
        status: String(formData.get('status') || 'Active'),
        hireDate: String(formData.get('hireDate') || ''),
        photo: employeePhotoDataUrl
    });
    nextEmployeeNumber += 1;
    refreshDepartmentSummaries();
    navigateToWorkspace('employees');
    showToast(name ? `${name} was added successfully.` : 'Employee was added successfully.');
});

workspaceContent.addEventListener('click', event => {
    const tabButton = event.target.closest('[data-tab-status]');
    if (tabButton) {
        activeLeaveTab = tabButton.dataset.tabStatus;
        workspaceContent.querySelectorAll('[data-tab-status]').forEach(tab => {
            const selected = tab === tabButton;
            tab.classList.toggle('active', selected);
            tab.setAttribute('aria-selected', String(selected));
        });
        applyWorkspaceFilters();
        return;
    }

    const button = event.target.closest('.review');
    if (button) {
        activeDashboardLeaveRequest = leaveRows.find(request => request.name === button.dataset.request);
        if (!activeDashboardLeaveRequest) {
            showToast('Could not load this leave request.');
            return;
        }
        const name = activeDashboardLeaveRequest.name;
        document.getElementById('reviewMessage').textContent =
            `You are reviewing ${name}'s leave request. Choose whether to approve or decline it.`;
        openModal(reviewModal);
    }
});

document.getElementById('viewDashboardLeaveReason').addEventListener('click', () => {
    if (!activeDashboardLeaveRequest) {
        showToast('Could not load this leave request.');
        return;
    }

    closeModal(reviewModal);
    showLeaveRequestDetails(activeDashboardLeaveRequest);
});

document.getElementById('approveRequest').addEventListener('click', () => {
    closeModal(reviewModal);
    showToast('Leave request approved.');
});

document.getElementById('declineRequest').addEventListener('click', () => {
    closeModal(reviewModal);
    showToast('Leave request declined.');
});

pageBackLink.addEventListener('click', event => {
    event.preventDefault();
    if (activeWorkspace === 'add-department' || (activeWorkspace === 'employees' && employeeDepartmentBackLink)) {
        employeeDepartmentBackLink = false;
        navigateToWorkspace('departments');
        return;
    }
    navigateToWorkspace('employees');
});

document.querySelectorAll('.nav a').forEach(link => {
    link.addEventListener('click', event => {
        event.preventDefault();
        navigateToWorkspace(link.dataset.section);
    });
});

headerActions.addEventListener('input', event => {
    if (!event.target.matches('[data-workspace-search]')) return;
    if (activeWorkspace === 'dashboard') {
        const query = event.target.value.trim();
        if (query) showToast(`Searching employees for "${query}"`);
        return;
    }
    applyWorkspaceFilters();
});

workspaceContent.addEventListener('input', event => {
    if (event.target.matches('[data-workspace-search]')) applyWorkspaceFilters();
});

workspaceContent.addEventListener('change', event => {
    if (event.target.matches('#employeePhoto')) {
        handleEmployeePhotoChange(event.target);
        return;
    }
    if (event.target.matches('[data-filter]')) applyWorkspaceFilters();
});

document.addEventListener('click', event => {
    if (!workspaceContent.contains(event.target)) closeWorkspaceControls();
});

workspaceContent.addEventListener('keydown', event => {
    const option = event.target.closest('[data-select-option]');
    if (option) {
        const options = [...option.closest('[role="listbox"]').querySelectorAll('[data-select-option]')];
        const index = options.indexOf(option);
        const nextIndex = event.key === 'ArrowDown' ? index + 1 : event.key === 'ArrowUp' ? index - 1 : -1;
        if (nextIndex !== -1) {
            event.preventDefault();
            options[(nextIndex + options.length) % options.length].focus();
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            options[event.key === 'Home' ? 0 : options.length - 1].focus();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeWorkspaceControls(null, true);
        }
        return;
    }

    const selectTrigger = event.target.closest('[data-select-toggle]');
    if (selectTrigger && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
        event.preventDefault();
        const wrapper = selectTrigger.closest('.filter-select-wrap');
        if (!wrapper.classList.contains('is-open')) selectTrigger.click();
        const options = [...wrapper.querySelectorAll('[data-select-option]')];
        options[event.key === 'ArrowDown' ? 0 : options.length - 1]?.focus();
        return;
    }

    const dateButton = event.target.closest('[data-calendar-date]');
    if (dateButton && ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
        event.preventDefault();
        const [year, month, day] = dateButton.dataset.calendarDate.split('-').map(Number);
        const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        const nextDate = new Date(year, month - 1, day + offsets[event.key]);
        const picker = dateButton.closest('.date-picker');
        renderCalendar(picker, nextDate);
        const nextValue = `${nextDate.getFullYear()}-${String(nextDate.getMonth() + 1).padStart(2, '0')}-${String(nextDate.getDate()).padStart(2, '0')}`;
        picker.querySelector(`[data-calendar-date="${nextValue}"]`)?.focus();
        return;
    }

    if (event.key === 'Escape' && event.target.closest('.date-picker')) {
        event.preventDefault();
        closeWorkspaceControls(null, true);
    }
});

workspaceContent.addEventListener('focusout', event => {
    const control = event.target.closest('.filter-select-wrap, .date-picker');
    if (control && !control.contains(event.relatedTarget)) closeWorkspaceControls();
});

workspaceContent.addEventListener('click', event => {
    const selectTrigger = event.target.closest('[data-select-toggle]');
    if (selectTrigger) {
        const wrapper = selectTrigger.closest('.filter-select-wrap');
        if (wrapper.classList.contains('is-open')) {
            closeWorkspaceControls();
        } else {
            closeWorkspaceControls(wrapper);
            wrapper.classList.add('is-open');
            wrapper.querySelector('.filter-select-menu').hidden = false;
            selectTrigger.setAttribute('aria-expanded', 'true');
        }
        return;
    }

    const selectOption = event.target.closest('[data-select-option]');
    if (selectOption) {
        const wrapper = selectOption.closest('.filter-select-wrap');
        const select = wrapper.querySelector('select.filter-select');
        select.value = selectOption.dataset.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closeWorkspaceControls(null, true);
        return;
    }

    const dateTrigger = event.target.closest('[data-date-toggle]');
    if (dateTrigger) {
        const picker = dateTrigger.closest('.date-picker');
        if (picker.classList.contains('is-open')) {
            closeWorkspaceControls();
        } else {
            closeWorkspaceControls(picker);
            const input = picker.querySelector('.date-input');
            const [year, month, day] = input.value ? input.value.split('-').map(Number) : [];
            renderCalendar(picker, input.value ? new Date(year, month - 1, day) : new Date());
            picker.classList.add('is-open');
            picker.querySelector('.date-calendar').hidden = false;
            dateTrigger.setAttribute('aria-expanded', 'true');
            const focusDate = input.value || (() => {
                const today = new Date();
                return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
            })();
            picker.querySelector(`[data-calendar-date="${focusDate}"]`)?.focus();
        }
        return;
    }

    const calendarStep = event.target.closest('[data-calendar-step]');
    if (calendarStep) {
        const picker = calendarStep.closest('.date-picker');
        const [year, month] = picker.dataset.calendarMonth.split('-').map(Number);
        renderCalendar(picker, new Date(year, month - 1 + Number(calendarStep.dataset.calendarStep), 1));
        return;
    }

    const clearDate = event.target.closest('[data-clear-date]');
    if (clearDate) {
        const picker = clearDate.closest('.date-picker');
        const input = picker.querySelector('.date-input');
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        closeWorkspaceControls(null, true);
        return;
    }

    const calendarDate = event.target.closest('[data-calendar-date]');
    if (calendarDate) {
        const picker = calendarDate.closest('.date-picker');
        const input = picker.querySelector('.date-input');
        input.value = calendarDate.dataset.calendarDate;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        closeWorkspaceControls(null, true);
        return;
    }

    if (!event.target.closest('.filter-select-wrap, .date-picker')) closeWorkspaceControls();

    const button = event.target.closest('[data-action]');
    if (!button) return;
    const { action, name } = button.dataset;

    if (action === 'cancel-add-employee') {
        navigateToWorkspace('employees');
        return;
    }

    if (action === 'cancel-add-department') {
        navigateToWorkspace('departments');
        return;
    }

    if (action === 'page') {
        const page = Number(button.dataset.page);
        if (!Number.isInteger(page) || page < 1) return;
        currentWorkspacePage = page;
        updateWorkspacePagination();
        return;
    }

    if (action === 'delete-employee') {
        const employee = employeeRows[Number(button.dataset.index)];
        if (!employee || !window.confirm(`Delete ${employee.name} from this preview?`)) return;
        employeeRows.splice(Number(button.dataset.index), 1);
        refreshDepartmentSummaries();
        renderWorkspace('employees');
        showToast(`${employee.name} was removed from this preview.`);
        return;
    }

    if (action === 'edit-employee') {
        const index = Number(button.dataset.index);
        const employee = employeeRows[index];
        if (!employee) {
            showToast('Could not load this employee.');
            return;
        }
        editingEmployeeIndex = index;
        employeePhotoDataUrl = employee.photo || '';
        navigateToWorkspace('edit-employee');
        return;
    }

    if (action === 'approve-leave' || action === 'decline-leave') {
        const request = leaveRows[Number(button.dataset.index)];
        if (!request) return;
        request.status = action === 'approve-leave' ? 'Approved' : 'Rejected';
        renderWorkspace('leave');
        showToast(`${request.name}'s request ${request.status.toLowerCase()}.`);
        return;
    }

    if (action === 'view-leave') {
        const request = leaveRows[Number(button.dataset.index)];
        if (!request) {
            showToast('Could not load this leave request.');
            return;
        }
        showLeaveRequestDetails(request);
        return;
    }

    if (action === 'edit-department' || action === 'view-department') {
        const departmentIndex = departments.findIndex(department => department.name === name);
        if (action === 'edit-department') {
            showEditDepartmentDialog(departmentIndex);
        } else {
            showDepartmentTeamDialog(departmentIndex);
        }
        return;
    }

    if (action === 'payroll-view') {
        const row = payrollRows.find(payrollRow => payrollRow.name === name);
        const payPeriod = workspaceContent.querySelector('[aria-label="Pay period"]')?.selectedOptions[0]?.textContent.trim();
        if (!row || !payPeriod) {
            showToast('Could not load this payroll record.');
            return;
        }
        showPayrollRecord(row, payPeriod);
        return;
    }

    if (action === 'report-view') {
        showReportPreview(name);
        return;
    }

    if (action === 'export-report') {
        exportReport(name);
        return;
    }

    const messages = {
        'view-employee': `Opening ${name}'s employee profile.`,
        'print-report': `Preparing ${name} for printing.`,
    };
    if (messages[action]) showToast(messages[action]);
});

window.addEventListener('hashchange', () => {
    const section = window.location.hash.slice(1) || 'dashboard';
    activeLeaveTab = 'Pending';
    renderWorkspace(section);
});

const requestedWorkspace = window.location.hash.slice(1) || 'dashboard';
renderWorkspace(requestedWorkspace);
