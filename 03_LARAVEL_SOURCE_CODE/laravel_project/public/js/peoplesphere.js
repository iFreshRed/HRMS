const reviewModal = document.getElementById('reviewModal');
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
let nextEmployeeNumber = 7;
let employeePhotoDataUrl = '';

const employeeRows = [
    { id: 'EMP-0001', name: 'Maria Santos', initials: 'MS', department: 'Engineering', role: 'Software Engineer', status: 'Active', email: 'maria.santos@company.com' },
    { id: 'EMP-0002', name: 'Juan Dela Cruz', initials: 'JD', department: 'Operations', role: 'Operations Analyst', status: 'On leave', email: 'juan.delacruz@company.com' },
    { id: 'EMP-0003', name: 'Ana Reyes', initials: 'AR', department: 'Sales', role: 'Account Executive', status: 'Active', email: 'ana.reyes@company.com' },
    { id: 'EMP-0004', name: 'Pedro Garcia', initials: 'PG', department: 'Human Resources', role: 'HR Assistant', status: 'Active', email: 'pedro.garcia@company.com' },
    { id: 'EMP-0005', name: 'Liza Mendoza', initials: 'LM', department: 'Engineering', role: 'QA Engineer', status: 'Active', email: 'liza.mendoza@company.com' },
    { id: 'EMP-0006', name: 'Carlo Ramos', initials: 'CR', department: 'Operations', role: 'Logistics Officer', status: 'Inactive', email: 'carlo.ramos@company.com' }
];

const attendanceRows = [
    { name: 'Maria Santos', initials: 'MS', department: 'Engineering', in: '08:02', out: '17:05', hours: '9h 03m', status: 'Present' },
    { name: 'Juan Dela Cruz', initials: 'JD', department: 'Operations', in: '—', out: '—', hours: '—', status: 'On leave' },
    { name: 'Ana Reyes', initials: 'AR', department: 'Sales', in: '08:41', out: '17:30', hours: '8h 49m', status: 'Late' },
    { name: 'Pedro Garcia', initials: 'PG', department: 'Human Resources', in: '07:55', out: '17:00', hours: '9h 05m', status: 'Present' },
    { name: 'Liza Mendoza', initials: 'LM', department: 'Engineering', in: '08:00', out: '17:02', hours: '9h 02m', status: 'Present' },
    { name: 'Carlo Ramos', initials: 'CR', department: 'Operations', in: '—', out: '—', hours: '—', status: 'Absent' }
];

const leaveRows = [
    { name: 'Maria Santos', initials: 'MS', department: 'Engineering', type: 'Vacation', dates: 'Dec 15–19', days: '5', status: 'Pending' },
    { name: 'Juan Dela Cruz', initials: 'JD', department: 'Operations', type: 'Sick leave', dates: 'Dec 9', days: '1', status: 'Pending' },
    { name: 'Ana Reyes', initials: 'AR', department: 'Sales', type: 'Personal', dates: 'Dec 12', days: '1', status: 'Pending' },
    { name: 'Pedro Garcia', initials: 'PG', department: 'Human Resources', type: 'Vacation', dates: 'Dec 22–26', days: '3', status: 'Pending' },
    { name: 'Liza Mendoza', initials: 'LM', department: 'Engineering', type: 'Sick leave', dates: 'Dec 8', days: '1', status: 'Approved' },
    { name: 'Carlo Ramos', initials: 'CR', department: 'Operations', type: 'Personal', dates: 'Dec 4', days: '1', status: 'Rejected' }
];

const departments = [
    { name: 'Engineering', count: 72, description: 'Builds and maintains the systems our teams rely on.', lead: 'Maria Santos' },
    { name: 'Operations', count: 58, description: 'Keeps daily business operations running smoothly.', lead: 'Juan Dela Cruz' },
    { name: 'Sales', count: 41, description: 'Builds strong customer relationships and drives growth.', lead: 'Ana Reyes' },
    { name: 'Human Resources', count: 18, description: 'Supports people, culture and employee experience.', lead: 'Pedro Garcia' }
];

const payrollRows = [
    { name: 'Maria Santos', initials: 'MS', department: 'Engineering', basic: '[0.00]', allowance: '[0.00]', deductions: '[0.00]', net: '[0.00]', status: 'Paid' },
    { name: 'Juan Dela Cruz', initials: 'JD', department: 'Operations', basic: '[0.00]', allowance: '[0.00]', deductions: '[0.00]', net: '[0.00]', status: 'Paid' },
    { name: 'Ana Reyes', initials: 'AR', department: 'Sales', basic: '[0.00]', allowance: '[0.00]', deductions: '[0.00]', net: '[0.00]', status: 'Draft' },
    { name: 'Pedro Garcia', initials: 'PG', department: 'Human Resources', basic: '[0.00]', allowance: '[0.00]', deductions: '[0.00]', net: '[0.00]', status: 'Paid' },
    { name: 'Liza Mendoza', initials: 'LM', department: 'Engineering', basic: '[0.00]', allowance: '[0.00]', deductions: '[0.00]', net: '[0.00]', status: 'Draft' }
];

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
            <button class="apply-filter" data-action="apply-filters" type="button">Apply</button>
        </div>
        <div class="table-card"><div class="table-scroll"><table class="data-table employee-table"><thead><tr><th>Employee</th><th>Department</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        ${employeeRows.map((employee, index) => `<tr data-searchable="${escapeHtml(`${employee.name} ${employee.id} ${employee.email} ${employee.department} ${employee.role}`.toLowerCase())}" data-department="${escapeHtml(employee.department)}" data-status="${escapeHtml(employee.status)}"><td>${personCell(employee.name, employee.initials, employee.id, employee.photo)}</td><td>${escapeHtml(employee.department)}</td><td>${escapeHtml(employee.role)}</td><td>${statusPill(employee.status)}</td><td class="employee-actions"><button class="icon-action" type="button" aria-label="Edit ${escapeHtml(employee.name)}" title="Edit employee" data-action="edit-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="edit" aria-hidden="true"></span></button><button class="icon-action danger" type="button" aria-label="Delete ${escapeHtml(employee.name)}" title="Delete employee" data-action="delete-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="delete" aria-hidden="true"></span></button></td></tr>`).join('')}
        </tbody></table></div><div class="table-footer"><span>Showing 1 to ${employeeRows.length} of [TOTAL] employees</span><div class="pagination"><button class="active">1</button><button data-action="page">2</button><button data-action="page">3</button></div></div></div>`;
}

function attendanceWorkspace() {
    return `
        <div class="workspace-stats attendance-stats"><div class="summary-card mint"><span>Present</span><strong>[0]</strong></div><div class="summary-card sand"><span>Late</span><strong>[0]</strong></div><div class="summary-card lavender"><span>On leave</span><strong>[0]</strong></div><div class="summary-card rust"><span>Absent</span><strong>[0]</strong></div></div>
        <div class="filter-toolbar attendance-filters">
            <label class="workspace-search" aria-label="Search employees"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <input class="date-input" type="date" aria-label="Attendance date">
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Present</option><option>Late</option><option>On leave</option><option>Absent</option></select>
            <button class="apply-filter" data-action="apply-filters" type="button">Apply</button>
        </div>
        <div class="table-card attendance-table-card"><div class="table-scroll"><table class="data-table attendance-table"><thead><tr><th>Employee</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Status</th></tr></thead><tbody>
        ${attendanceRows.map(row => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.status}`.toLowerCase())}" data-department="${escapeHtml(row.department)}" data-status="${escapeHtml(row.status)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${row.in}</td><td>${row.out}</td><td>${row.hours}</td><td>${statusPill(row.status)}</td></tr>`).join('')}
        </tbody></table></div><div class="table-footer"><span>Showing 1 to ${attendanceRows.length} of [TOTAL] records</span><div class="pagination"><button class="active">1</button><button data-action="page">2</button><button data-action="page">3</button></div></div></div>`;
}

function leaveWorkspace() {
    const pendingCount = 6;
    return `
        <div class="status-tabs" role="tablist" aria-label="Leave request status">
            ${['Pending', 'Approved', 'Rejected', 'All'].map(tab => `<button class="status-tab ${activeLeaveTab === tab ? 'active' : ''}" type="button" role="tab" aria-selected="${activeLeaveTab === tab}" data-tab-status="${tab}">${tab}${tab === 'Pending' ? `<span class="status-count">[${pendingCount}]</span>` : ''}</button>`).join('')}
        </div>
        <div class="filter-toolbar leave-filters">
            <label class="workspace-search" aria-label="Search leave requests"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <select class="filter-select" data-filter="type" aria-label="Filter by leave type"><option value="">All leave types</option><option>Vacation</option><option>Sick leave</option><option>Personal</option></select>
            <button class="apply-filter" data-action="apply-filters" type="button">Apply</button>
        </div>
        <div class="table-card leave-table-card"><div class="table-scroll"><table class="data-table leave-table"><thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Decision</th></tr></thead><tbody>
        ${leaveRows.map((row, index) => `<tr data-searchable="${escapeHtml(`${row.name} ${row.type} ${row.dates} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}" data-type="${escapeHtml(row.type)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${escapeHtml(row.type)}</td><td>${escapeHtml(row.dates)}</td><td>${row.days}</td><td>${statusPill(row.status)}</td><td>${row.status === 'Pending' ? `<button class="decision-button approve" type="button" data-action="approve-leave" data-index="${index}">Approve</button><button class="decision-button reject" type="button" data-action="decline-leave" data-index="${index}">Reject</button>` : '—'}</td></tr>`).join('')}
        </tbody></table></div><div class="table-footer"><span>Showing 1 to ${Math.min(leaveRows.filter(row => activeLeaveTab === 'All' || row.status === activeLeaveTab).length, 4)} of [TOTAL] requests</span><div class="pagination"><button class="active">1</button><button data-action="page">2</button></div></div></div>`;
}

function departmentsWorkspace() {
    return `<div class="workspace-toolbar"><p>The teams that make up your company.</p><div class="filter-row"><span class="pill">4 departments</span></div></div><div class="department-grid">
        ${departments.map(department => `<article class="department-card" data-searchable="${escapeHtml(`${department.name} ${department.lead}`.toLowerCase())}"><div class="card-heading"><h2>${escapeHtml(department.name)}</h2><span class="pill">${department.count} people</span></div><p>${escapeHtml(department.description)}</p><div class="dept-meta">Department lead: ${escapeHtml(department.lead)}</div><div class="card-buttons"><button class="secondary" data-action="view-department" data-name="${escapeHtml(department.name)}">View team</button><button class="secondary" data-action="edit-department" data-name="${escapeHtml(department.name)}"><span class="ui-icon" data-icon="edit" aria-hidden="true"></span>Edit</button></div></article>`).join('')}
    </div>`;
}

function payrollWorkspace() {
    return `<div class="workspace-stats payroll-stats"><div class="summary-card mint"><span>Total net pay</span><strong>[PHP 0.00]</strong></div><div class="summary-card sand"><span>Total deductions</span><strong>[PHP 0.00]</strong></div><div class="summary-card lavender"><span>Employees paid</span><strong>[0]</strong></div></div>
        <div class="filter-toolbar payroll-filters">
            <label class="workspace-search" aria-label="Search payroll records"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <select class="filter-select" aria-label="Pay period"><option>Dec 1 – Dec 15</option><option>Nov 16 – Nov 30</option></select>
            <select class="filter-select" data-filter="status" aria-label="Filter by payroll status"><option value="">All statuses</option><option>Paid</option><option>Draft</option></select>
            <button class="apply-filter" data-action="apply-filters" type="button">Apply</button>
        </div>
        <div class="table-card payroll-table-card"><div class="table-scroll"><table class="data-table payroll-table"><thead><tr><th>Employee</th><th>Basic pay</th><th>Allowances</th><th>Deductions</th><th>Net pay</th><th>Status</th><th>Payslip</th></tr></thead><tbody>
        ${payrollRows.map(row => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${row.basic}</td><td>${row.allowance}</td><td>${row.deductions}</td><td><strong>${row.net}</strong></td><td>${statusPill(row.status)}</td><td><button class="table-action payroll-view" data-action="payroll-view" data-name="${escapeHtml(row.name)}">View</button></td></tr>`).join('')}
        </tbody></table></div><div class="table-footer"><span>Showing 1 to ${payrollRows.length} of [TOTAL] records</span><div class="pagination"><button class="active">1</button><button data-action="page">2</button><button data-action="page">3</button></div></div></div>`;
}

function reportsWorkspace() {
    const reports = [
        ['Employee masterlist', 'Every employee with department, position, hire date and status.'],
        ['Attendance summary', 'Days present, late and absent for each employee in the period.'],
        ['Leave summary', 'Approved, pending and rejected leave by type and employee.'],
        ['Payroll summary', 'Basic pay, allowances, deductions and net pay per pay period.'],
        ['Headcount by department', 'Active employee counts for each department.'],
        ['New hires and exits', 'Who joined or left during the selected dates.']
    ];
    return `<div class="report-filters">
            <label>From<input class="date-input" type="date" aria-label="From date"></label>
            <label>To<input class="date-input" type="date" aria-label="To date"></label>
            <label>Department<select class="filter-select" aria-label="Report department"><option>All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select></label>
        </div>
        <div class="report-grid">
        ${reports.map(([name, description]) => `<article class="report-card" data-searchable="${escapeHtml(`${name} ${description}`.toLowerCase())}"><div class="report-icon"><span class="ui-icon" data-icon="reports" aria-hidden="true"></span></div><h2>${escapeHtml(name)}</h2><p>${escapeHtml(description)}</p><div class="card-buttons"><button class="primary" data-action="generate-report" data-name="${escapeHtml(name)}">Generate</button><button class="secondary" data-action="print-report" data-name="${escapeHtml(name)}">Print</button><button class="secondary" data-action="export-report" data-name="${escapeHtml(name)}">Export CSV</button></div></article>`).join('')}
    </div>`;
}

function addEmployeeWorkspace() {
    const employeeId = `EMP-${String(nextEmployeeNumber).padStart(4, '0')}`;
    return `<section class="employee-form-card">
        <form class="employee-form" id="employeeForm">
            <div class="employee-photo-field">
                <label class="employee-photo-trigger" for="employeePhoto" aria-label="Choose profile photo">
                    <span class="employee-photo-preview" id="employeePhotoPreview"><span class="employee-photo-plus" aria-hidden="true">+</span></span>
                </label>
                <div class="employee-photo-details">
                    <label for="employeePhoto">Profile photo</label>
                    <input id="employeePhoto" name="photo" type="file" accept="image/png,image/jpeg">
                    <small>JPG or PNG, up to 2 MB.</small>
                    <p class="employee-photo-error" id="employeePhotoError" role="alert" hidden></p>
                </div>
            </div>
            <div class="employee-form-grid">
                <div class="employee-field"><label for="firstName">First name <span>*</span></label><input id="firstName" name="firstName" type="text" placeholder="Juan" autocomplete="given-name" required></div>
                <div class="employee-field"><label for="lastName">Last name <span>*</span></label><input id="lastName" name="lastName" type="text" placeholder="Dela Cruz" autocomplete="family-name" required></div>
                <div class="employee-field"><label for="email">Email <span>*</span></label><input id="email" name="email" type="email" placeholder="name@company.com" autocomplete="email" required></div>
                <div class="employee-field"><label for="employeeNo">Employee no. <span>*</span></label><input id="employeeNo" name="employeeNo" type="text" value="${employeeId}" readonly required></div>
                <div class="employee-field"><label for="department">Department <span>*</span></label><select id="department" name="department" required><option value="" selected disabled>Select department</option>${departments.map(item => `<option value="${escapeHtml(item.name)}">${escapeHtml(item.name)}</option>`).join('')}</select></div>
                <div class="employee-field"><label for="role">Position</label><input id="role" name="role" type="text" placeholder="Software Engineer"></div>
                <div class="employee-field"><label for="hireDate">Hire date</label><input id="hireDate" name="hireDate" type="date"></div>
                <div class="employee-field"><label for="status">Status</label><select id="status" name="status"><option>Active</option><option>On leave</option><option>Inactive</option></select></div>
            </div>
            <div class="employee-form-actions">
                <button class="employee-cancel secondary" type="button" data-action="cancel-add-employee">Cancel</button>
                <button class="employee-save primary" type="submit">Save employee</button>
            </div>
        </form>
    </section>`;
}

const workspaceConfig = {
    dashboard: { title: pageTitle.textContent, subtitle: 'A calm look at your people today.' },
    'add-employee': { title: 'Add employee', subtitle: 'Fields marked with an asterisk are required.' },
    employees: { title: 'Employees', subtitle: 'Everyone on the team, in one list.' },
    attendance: { title: 'Attendance', subtitle: 'Who is in, who is late, and who is away.' },
    leave: { title: 'Leave requests', subtitle: 'Review and decide on time off.' },
    departments: { title: 'Departments', subtitle: 'The teams that make up your company.' },
    payroll: { title: 'Payroll records', subtitle: 'Pay periods, deductions and net pay.' },
    reports: { title: 'Reports', subtitle: 'Generate printable reports and export your data.' }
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
        employees: headerButton('Add employee', 'add-employee'),
        attendance: `${headerButton('Export CSV', 'export-attendance', 'secondary')}${headerButton('Record attendance', 'record-attendance')}`,
        leave: headerButton('New request', 'new-leave'),
        departments: `${headerSearch('Search departments')}${headerButton('Add department', 'add-department')}`,
        payroll: `${headerButton('Export CSV', 'export-payroll', 'secondary')}${headerButton('Generate payroll', 'generate-payroll')}`,
        reports: ''
    };
    headerActions.innerHTML = actions[section];
}

function renderWorkspace(section) {
    const config = workspaceConfig[section] || workspaceConfig.dashboard;
    activeWorkspace = section in workspaceConfig ? section : 'dashboard';
    mainContent.classList.toggle('employee-workspace', activeWorkspace === 'employees');
    mainContent.classList.toggle('employee-form-workspace', activeWorkspace === 'add-employee');
    pageBackLink.hidden = activeWorkspace !== 'add-employee';
    if (activeWorkspace !== 'add-employee') employeePhotoDataUrl = '';
    pageTitle.textContent = config.title;
    pageSubtitle.textContent = config.subtitle;
    renderHeaderActions(activeWorkspace);
    const highlightedSection = activeWorkspace === 'add-employee' ? 'employees' : activeWorkspace;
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
    const renderers = {
        employees: employeeWorkspace,
        attendance: attendanceWorkspace,
        leave: leaveWorkspace,
        departments: departmentsWorkspace,
        payroll: payrollWorkspace,
        reports: reportsWorkspace
    };
    workspaceContent.innerHTML = renderers[activeWorkspace]();
    applyWorkspaceFilters();
}

function navigateToWorkspace(section) {
    history.replaceState(null, '', section === 'dashboard' ? window.location.pathname : `#${section}`);
    activeLeaveTab = 'Pending';
    renderWorkspace(section);
}

function applyWorkspaceFilters() {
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
        row.hidden = !(matchesQuery && matchesDepartment && matchesStatus && matchesType);
    });

    const footerSummary = workspaceContent.querySelector('.table-footer > span');
    const visibleCount = searchableItems.filter(item => !item.hidden).length;
    if (footerSummary && activeWorkspace !== 'reports') {
        const noun = activeWorkspace === 'employees' ? 'employees' :
            activeWorkspace === 'leave' ? 'requests' :
                activeWorkspace === 'payroll' ? 'records' : 'records';
        footerSummary.textContent = visibleCount
            ? `Showing 1 to ${visibleCount} of [TOTAL] ${noun}`
            : `Showing 0 of [TOTAL] ${noun}`;
    }
}

function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
}

function openModal(target) {
    target.classList.add('open');
    const firstInput = target.querySelector('input');
    if (firstInput) setTimeout(() => firstInput.focus(), 50);
}

function closeModal(target) {
    target.classList.remove('open');
}

headerActions.addEventListener('click', event => {
    const button = event.target.closest('[data-header-action]');
    if (!button) return;

    const messages = {
        'export-attendance': 'Attendance CSV export is ready.',
        'record-attendance': 'Attendance entry is ready.',
        'new-leave': 'Leave request form is ready.',
        'add-department': 'Department form is ready.',
        'export-payroll': 'Payroll CSV export is ready.',
        'generate-payroll': 'Payroll generation is ready.'
    };

    if (button.dataset.headerAction === 'add-employee') {
        navigateToWorkspace('add-employee');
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

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeModal(reviewModal);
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

    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        input.value = '';
        employeePhotoDataUrl = '';
        resetEmployeePhotoPreview();
        setEmployeePhotoError('Choose a JPG or PNG image.');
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
    employeeRows.unshift({
        id: employeeId,
        name,
        initials: `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase(),
        department,
        role: role || 'Team member',
        email,
        status: String(formData.get('status') || 'Active'),
        hireDate: String(formData.get('hireDate') || ''),
        photo: employeePhotoDataUrl
    });
    nextEmployeeNumber += 1;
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
        const name = button.dataset.request;
        document.getElementById('reviewMessage').textContent =
            `You are reviewing ${name}'s leave request. Choose whether to approve or decline it.`;
        openModal(reviewModal);
    }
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

workspaceContent.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (!button) return;
    const { action, name } = button.dataset;

    if (action === 'cancel-add-employee') {
        navigateToWorkspace('employees');
        return;
    }

    if (action === 'apply-filters') {
        applyWorkspaceFilters();
        return;
    }

    if (action === 'delete-employee') {
        const employee = employeeRows[Number(button.dataset.index)];
        if (!employee || !window.confirm(`Delete ${employee.name} from this preview?`)) return;
        employeeRows.splice(Number(button.dataset.index), 1);
        renderWorkspace('employees');
        showToast(`${employee.name} was removed from this preview.`);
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

    const messages = {
        'view-employee': `Opening ${name}'s employee profile.`,
        'edit-employee': `Editing ${name}'s profile.`,
        'view-department': `Opening the ${name} team.`,
        'edit-department': `Editing the ${name} department.`,
        'payroll-view': `Opening ${name}'s payroll record.`,
        'generate-report': `Generating ${name} report.`,
        'print-report': `Preparing ${name} for printing.`,
        'export-report': `Exporting ${name} as CSV.`,
        page: 'This page is ready to view.'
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
