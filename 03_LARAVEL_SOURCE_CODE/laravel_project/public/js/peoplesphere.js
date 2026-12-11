const reviewModal = document.getElementById('reviewModal');
const leaveDetailModal = document.getElementById('leaveDetailModal');
const employeeProfileModal = document.getElementById('employeeProfileModal');
const reportPreviewModal = document.getElementById('reportPreviewModal');
const toast = document.getElementById('toast');
const workspaceContent = document.getElementById('workspaceContent');
let dashboardContent = workspaceContent.innerHTML;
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
let employeeDepartmentBackLink = false;
let departmentDialog = null;
let departmentDialogTrigger = null;
let adminDataDialog = null;
let nextFilterControlId = 0;

const employeeRows = [
    { name: 'Mary Faith Alicaway', department: 'CUSTOMS', role: 'Teaching', email: 'alicaway@gmail.com', hireDate: '2022-01-15' },
    { name: 'Nathaniel Rolando Castellano', department: 'TOURISM', role: 'Teaching', email: 'castellano@gmail.com', hireDate: '2021-02-07' },
    { name: 'John Christian Lopez', department: 'CTE', role: 'Teaching', email: 'lopez@gmail.com', hireDate: '2023-03-01' },
    { name: 'Manuelito Pada', department: 'TOURISM', role: 'Teaching', email: 'pada@gmail.com', hireDate: '2022-04-12' },
    { name: 'Charlie Pagapong', department: 'CTE', role: 'Teaching', email: 'pagapong@gmail.com', hireDate: '2024-05-23' },
    { name: 'Keith Enjambre', department: 'NURSING', role: 'Teaching', email: 'enjambre@gmail.com', hireDate: '2021-06-03' },
    { name: 'Marjorie Gomez', department: 'CRIMINOLOGY', role: 'Teaching', email: 'gomez@gmail.com', hireDate: '2023-07-17' },
    { name: 'Geoffrey Cabotaje', department: 'CRIMINOLOGY', role: 'Dean', email: 'cabotaje@gmail.com', hireDate: '2020-08-09' },
    { name: 'Phillip Simone Ponce', department: 'CTE', role: 'Teaching', email: 'ponce@gmail.com', hireDate: '2024-09-05' },
    { name: 'Elisha De Los Reyes', department: 'CCS', role: 'Teaching', email: 'delosreyes@gmail.com', hireDate: '2022-10-21' },
    { name: 'Jyan Patrick Sanchez', department: 'CCS', role: 'Teaching', email: 'sanchez@gmail.com', hireDate: '2021-11-14' },
    { name: 'Xavier Diaz', department: 'CCS', role: 'Teaching', email: 'diaz@gmail.com', hireDate: '2023-12-01' },
    { name: 'Shyriel Arcala', department: 'CCS', role: 'Teaching', email: 'arcala@gmail.com', hireDate: '2025-01-08' },
    { name: 'Mike Lindayao', department: 'CRIMINOLOGY', role: 'Teaching', email: 'lindayao@gmail.com', hireDate: '2022-02-19' },
    { name: 'Nifzel Jackaria', department: 'CCS', role: 'Teaching', email: 'jackaria@gmail.com', hireDate: '2024-03-11' },
    { name: 'Mharky Dayao', department: 'NURSING', role: 'Teaching', email: 'dayao@gmail.com', hireDate: '2021-04-02' },
    { name: 'Christine Joy Dayagloan', department: 'CUSTOMS', role: 'Teaching', email: 'dayagloan@gmail.com', hireDate: '2023-05-16' },
    { name: 'John Aaron Morales', department: 'NURSING', role: 'Teaching', email: 'morales@gmail.com', hireDate: '2022-06-27' },
    { name: 'Ken Cantos', department: 'CTE', role: 'Teaching', email: 'cantos@gmail.com', hireDate: '2025-07-04' },
    { name: 'Mary Joy Paete', department: 'TOURISM', role: 'Teaching', email: 'paete@gmail.com', hireDate: '2021-08-22' },
    { name: 'Eumer Sonza', department: 'NURSING', role: 'Dean', email: 'sonza@gmail.com', hireDate: '2023-09-13' },
    { name: 'Joerex Lumectin', department: 'CUSTOMS', role: 'Teaching', email: 'lumectin@gmail.com', hireDate: '2024-10-30' },
    { name: 'Denniel Cabrera', department: 'TOURISM', role: 'Dean', email: 'cabrera@gmail.com', hireDate: '2022-11-06' },
    { name: 'Dwight Dapit', department: 'CTE', role: 'Dean', email: 'dapit@gmail.com', hireDate: '2020-12-18' },
    { name: 'Vincent Abdomen', department: 'CRIMINOLOGY', role: 'Teaching', email: 'abdomen@gmail.com', hireDate: '2024-01-25' },
    { name: 'Jann Vincent Aranas', department: 'NURSING', role: 'Teaching', email: 'aranas@gmail.com', hireDate: '2023-02-10' },
    { name: 'Richard Segovia', department: 'CUSTOMS', role: 'Dean', email: 'segovia@gmail.com', hireDate: '2021-03-28' },
    { name: 'Jean Lazarito', department: 'TOURISM', role: 'Teaching', email: 'lazarito@gmail.com', hireDate: '2025-04-07' },
    { name: 'Kashmir Jaz Siton', department: 'NURSING', role: 'Teaching', email: 'siton@gmail.com', hireDate: '2022-05-30' },
    { name: 'Tricia Jane Monterona', department: 'CUSTOMS', role: 'Teaching', email: 'monterona@gmail.com', hireDate: '2024-06-12' },
    { name: 'Ashley Missy Paran', department: 'CCS', role: 'Dean', email: 'paran@gmail.com', hireDate: '2023-07-19' },
    { name: 'Levi Lloyd Liwagon', department: 'CRIMINOLOGY', role: 'Teaching', email: 'liwagon@gmail.com', hireDate: '2025-08-03' }
].map((employee, index) => ({
    ...employee,
    id: `EMP-${String(index + 1).padStart(4, '0')}`,
    initials: employeeInitials(employee.name),
    status: 'Active'
}));

const additionalEmployeeRows = [];
const persistedDemoEmployeeRows = [];
(window.peopleSphereEmployeeAccounts || []).forEach(account => {
    const employeeNumber = String(account.employee_number || '').trim();
    const email = String(account.email || '').trim();
    const existingEmployee = employeeRows.find(employee =>
        (employeeNumber && employee.id.toLowerCase() === employeeNumber.toLowerCase()) ||
        (email && employee.email.toLowerCase() === email.toLowerCase())
    );

    if (existingEmployee) {
        existingEmployee.accountId = String(account.id);
        existingEmployee.id = employeeNumber || existingEmployee.id;
        existingEmployee.name = account.name;
        existingEmployee.initials = employeeInitials(account.name);
        existingEmployee.email = email || existingEmployee.email;
        existingEmployee.department = account.department || existingEmployee.department;
        persistedDemoEmployeeRows.push(existingEmployee);
        return;
    }

    additionalEmployeeRows.push({
        accountId: String(account.id),
        id: employeeNumber || 'Not assigned',
        name: account.name,
        initials: employeeInitials(account.name),
        department: account.department || 'Unassigned',
        role: 'Employee',
        email,
        hireDate: '',
        status: 'Active',
        isDatabaseAccount: true
    });
});
employeeRows.splice(0, employeeRows.length, ...additionalEmployeeRows, ...persistedDemoEmployeeRows);
nextEmployeeNumber = employeeRows.reduce((nextNumber, employee) => {
    const match = /^EMP-(\d+)$/i.exec(employee.id);
    return match ? Math.max(nextNumber, Number(match[1]) + 1) : nextNumber;
}, nextEmployeeNumber);
employeeRows.splice(0, employeeRows.length, ...(window.peopleSphereEmployeeAccounts || []).map(account => ({
    accountId: String(account.id),
    id: String(account.employee_number || 'Not assigned'),
    name: account.name,
    initials: employeeInitials(account.name),
    department: account.department || 'Unassigned',
    role: account.position || account.job_title || 'Team member',
    email: account.email,
    secondaryEmail: account.secondary_email || '',
    secondaryEmailVerified: Boolean(account.secondary_email_verified),
    hireDate: String(account.hire_date || '').slice(0, 10),
    status: account.employment_status || 'Active',
    photo: account.photo || '',
    firstName: account.first_name || '',
    middleName: account.middle_name || '',
    lastName: account.last_name || '',
    contactNumber: account.contact_number || '',
    address: account.address || '',
    gender: account.gender || '',
    salaryRate: account.salary_rate || '',
    salaryRateBasis: account.salary_rate_basis || 'monthly',
    payrollGroup: account.payroll_group || '',
    isDatabaseAccount: true
})));
nextEmployeeNumber = employeeRows.reduce((nextNumber, employee) => {
    const match = /^EMP-(\d+)$/i.exec(employee.id);
    return match ? Math.max(nextNumber, Number(match[1]) + 1) : nextNumber;
}, nextEmployeeNumber);

const staffRows = (window.peopleSphereStaffAccounts || []).map(account => ({
    accountId: String(account.id),
    id: String(account.employee_number || 'Not assigned'),
    name: account.name,
    initials: employeeInitials(account.name),
    department: account.department || 'Unassigned',
    position: account.position?.name || account.job_title || 'Team member',
    payrollGroup: account.payroll_group?.name || 'Not assigned',
    email: account.email,
    secondaryEmail: account.secondary_email || '',
    secondaryEmailVerified: Boolean(account.secondary_email_verified_at),
    hireDate: account.hire_date || '',
    salaryRate: account.salary_rate || '',
    contactNumber: account.contact_number || '',
    address: account.address || '',
    gender: account.gender || '',
    status: account.employment_status || 'Active'
}));

const totalEmployeeCount = workspaceContent.querySelector('[data-total-employee-count]');
if (totalEmployeeCount) {
    totalEmployeeCount.textContent = String(employeeRows.length);
    dashboardContent = workspaceContent.innerHTML;
}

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
const currentDate = new Date();
const currentAttendanceDate = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}-${String(currentDate.getDate()).padStart(2, '0')}`;
const attendanceRows = (window.peopleSphereAttendanceRecords || []).map(row => ({ ...row }));
const weeklyAttendanceStatuses = ['Present', 'Late', 'On leave', 'Absent'];
const weeklyAttendanceColors = {
    Present: 'var(--weekly-present)',
    Late: 'var(--weekly-late)',
    'On leave': 'var(--weekly-leave)',
    Absent: 'var(--weekly-absent)'
};
const weekStartDate = new Date(
    currentDate.getFullYear(),
    currentDate.getMonth(),
    currentDate.getDate() - ((currentDate.getDay() + 6) % 7)
);
const weekEndDate = new Date(weekStartDate.getFullYear(), weekStartDate.getMonth(), weekStartDate.getDate() + 4);
const weeklyAttendanceRows = attendanceRows;

const leaveSamples = [
    { type: 'Vacation', dates: 'Dec 15–19', days: '5', status: 'Pending', reason: 'Family vacation; travel dates are already arranged.' },
    { type: 'Sick leave', dates: 'Dec 9', days: '1', status: 'Pending', reason: 'Fever and flu symptoms; needs time to recover.' },
    { type: 'Personal', dates: 'Dec 12', days: '1', status: 'Pending', reason: 'Personal appointment that cannot be rescheduled.' },
    { type: 'Vacation', dates: 'Dec 22–26', days: '3', status: 'Approved', reason: 'Visiting family during the requested dates.' },
    { type: 'Sick leave', dates: 'Dec 8', days: '1', status: 'Approved', reason: 'Medical checkup and recovery day.' },
    { type: 'Personal', dates: 'Dec 4', days: '1', status: 'Rejected', reason: 'Urgent family matter requiring a day off.' }
];
const leaveRows = [
    ...(window.peopleSphereLeaveRequests || []).map(request => ({
        id: request.id,
        source: 'database',
        employeeId: request.employeeId,
        name: request.name,
        initials: employeeInitials(request.name),
        department: request.department || 'Employee',
        type: request.type,
        dates: request.startDate === request.endDate
            ? request.startDate
            : `${request.startDate} – ${request.endDate}`,
        days: String(request.days),
        status: request.status,
        reason: request.reason
    })),
    ...employeeRows.filter(employee => !employee.isDatabaseAccount).slice(0, leaveSamples.length).map((employee, index) => ({
        employeeId: employee.accountId,
        name: employee.name,
        initials: employee.initials,
        department: employee.department,
        ...leaveSamples[index]
    }))
];
leaveRows.splice(0, leaveRows.length, ...(window.peopleSphereLeaveRequests || []).map(request => ({
    id: request.id,
    source: 'database',
    name: request.name,
    initials: employeeInitials(request.name),
    department: request.department || 'Employee',
    type: request.type || 'Leave',
    startDate: request.startDateValue || '',
    endDate: request.endDateValue || '',
    dates: request.startDate === request.endDate
        ? request.startDate || '—'
        : `${request.startDate || '—'} – ${request.endDate || '—'}`,
    days: String(request.days ?? ''),
    status: request.status,
    reason: request.reason || ''
})));

const departments = (window.peopleSphereDepartments || []).map(department => ({ ...department }));
const departmentStaffCandidates = (window.peopleSphereDepartmentStaffCandidates || []).map(candidate => ({ ...candidate }));

function staffCandidateOptions(department = null) {
    const candidates = departmentStaffCandidates.filter(candidate =>
        candidate.role === 'employee' || String(candidate.id) === String(department?.staff_user_id)
    );

    return `<option value="" disabled ${department?.staff_user_id ? '' : 'selected'}>Choose an employee</option>${candidates.map(candidate =>
        `<option value="${escapeHtml(candidate.id)}" ${String(candidate.id) === String(department?.staff_user_id) ? 'selected' : ''}>${escapeHtml(candidate.name)}${candidate.role === 'staff' ? ' · Current staff' : ''}</option>`
    ).join('')}`;
}

function updateDashboardDepartmentHeadcounts(container) {
    const departmentList = container.querySelector('[data-dashboard-headcounts]');
    if (!departmentList) return;

    const largestDepartment = Math.max(1, ...departments.map(department => department.count));
    departmentList.innerHTML = departments.map(department => `
        <div class="dept">
            <span class="dept-name" title="${escapeHtml(department.name)}">${escapeHtml(department.name)}</span>
            <div class="track"><div class="fill" style="width:${Math.round(department.count / largestDepartment * 100)}%"></div></div>
            <strong class="dept-count">${department.count}</strong>
        </div>
    `).join('');
}

function updateDashboardStats(container) {
    const todayAttendance = attendanceRows.filter(row => row.date === currentAttendanceDate);
    const employeesOnLeave = new Set(leaveRows.filter(row =>
        row.status === 'Approved' && row.startDate && row.endDate &&
        row.startDate <= currentAttendanceDate && row.endDate >= currentAttendanceDate
    ).map(row => String(row.employeeId)));
    todayAttendance.filter(row => row.status === 'On leave')
        .forEach(row => employeesOnLeave.add(String(row.employeeId)));
    const values = {
        employees: employeeRows.length,
        present: todayAttendance.filter(row => ['Present', 'Late'].includes(row.status)).length,
        onLeave: employeesOnLeave.size,
        pending: leaveRows.filter(row => row.status === 'Pending').length
    };

    container.querySelectorAll('[data-dashboard-stat]').forEach(element => {
        element.textContent = String(values[element.dataset.dashboardStat] ?? 0);
    });
}

function updateDashboardLeaveRequests(container) {
    const leaveList = container.querySelector('.leave-list');
    if (!leaveList) return;

    const pending = leaveRows.filter(request => request.status === 'Pending').slice(0, 3);
    leaveList.innerHTML = pending.length ? pending.map(request => `
        <div class="leave">
            <div class="leave-avatar">${escapeHtml(request.initials)}</div>
            <div><div class="leave-name">${escapeHtml(request.name)}</div><div class="leave-detail">${escapeHtml(request.type)} · ${escapeHtml(request.dates)}</div></div>
            <button class="review" type="button" data-request-id="${escapeHtml(request.id)}">Review</button>
        </div>
    `).join('') : '<p class="employee-home-empty">No pending leave requests.</p>';
}

function refreshDashboardContent() {
    const container = document.createElement('div');
    container.innerHTML = dashboardContent;
    updateDashboardStats(container);
    updateDashboardLeaveRequests(container);
    updateDashboardDepartmentHeadcounts(container);
    updateWeeklyAttendanceChart(container);
    dashboardContent = container.innerHTML;
}

updateDashboardDepartmentHeadcounts(workspaceContent);
updateDashboardStats(workspaceContent);
updateDashboardLeaveRequests(workspaceContent);
dashboardContent = workspaceContent.innerHTML;

const payrollRows = (window.peopleSpherePayrollRecords || []).map(row => ({ ...row }));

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

async function updateStoredLeaveRequestStatus(request, status, button) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const updateUrl = window.peopleSphereLeaveUpdateUrl?.replace(
        '__REQUEST_ID__',
        encodeURIComponent(String(request.id))
    );

    if (!csrfToken || !updateUrl) {
        showToast('Could not update this leave request. Reload the page and try again.');
        return;
    }

    button.disabled = true;
    try {
        const response = await fetch(updateUrl, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ status })
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Could not update this leave request.');
        }

        request.status = result.status;
        refreshDashboardContent();
        renderWorkspace('leave');
        showToast(`${request.name}'s request ${status.toLowerCase()}.`);
    } catch (error) {
        button.disabled = false;
        showToast(error instanceof Error ? error.message : 'Could not update this leave request.');
    }
}

function employeeWorkspace() {
    return `
        <div class="filter-toolbar">
            <label class="workspace-search" aria-label="Search employees"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by name, employee no., or payroll group"></label>
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Active</option><option>On leave</option><option>Inactive</option></select>
        </div>
        <div class="table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table employee-table"><thead><tr><th>Employee</th><th>Department</th><th>Position</th><th>Payroll group</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        ${employeeRows.map((employee, index) => `<tr data-searchable="${escapeHtml(`${employee.name} ${employee.id} ${employee.email} ${employee.department} ${employee.role} ${employee.payrollGroup}`.toLowerCase())}" data-department="${escapeHtml(employee.department)}" data-status="${escapeHtml(employee.status)}"><td>${personCell(employee.name, employee.initials, employee.id, employee.photo)}</td><td data-label="Department">${escapeHtml(employee.department)}</td><td data-label="Position">${escapeHtml(employee.role)}</td><td data-label="Payroll group">${escapeHtml(employee.payrollGroup || 'Not assigned')}</td><td data-label="Status">${statusPill(employee.status)}</td><td class="employee-actions" data-label="Actions"><button class="icon-action" type="button" aria-label="View ${escapeHtml(employee.name)}" title="View employee profile" data-action="view-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="view" aria-hidden="true"></span></button><button class="icon-action danger" type="button" aria-label="Delete ${escapeHtml(employee.name)}" title="Delete employee" data-action="delete-employee" data-name="${escapeHtml(employee.name)}" data-index="${index}"><span class="ui-icon" data-icon="delete" aria-hidden="true"></span></button></td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function staffAccountsWorkspace() {
    return `
        <div class="filter-toolbar">
            <label class="workspace-search" aria-label="Search staff accounts"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by name, employee no., email, or payroll group"></label>
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Active</option><option>On leave</option><option>Inactive</option></select>
        </div>
        <div class="table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table employee-table staff-account-table"><thead><tr><th>Staff member</th><th>Employee no.</th><th>Department</th><th>Position</th><th>Email</th><th>Status</th><th>Payroll group</th><th>Actions</th></tr></thead><tbody>
        ${staffRows.length ? staffRows.map((staff, index) => `<tr data-searchable="${escapeHtml(`${staff.name} ${staff.id} ${staff.department} ${staff.position} ${staff.email} ${staff.payrollGroup}`.toLowerCase())}" data-department="${escapeHtml(staff.department)}" data-status="${escapeHtml(staff.status)}"><td>${personCell(staff.name, staff.initials, 'Staff account')}</td><td data-label="Employee no.">${escapeHtml(staff.id)}</td><td data-label="Department">${escapeHtml(staff.department)}</td><td data-label="Position">${escapeHtml(staff.position)}</td><td data-label="Email">${escapeHtml(staff.email)}</td><td data-label="Status">${statusPill(staff.status)}</td><td data-label="Payroll group">${escapeHtml(staff.payrollGroup)}</td><td class="employee-actions" data-label="Actions"><button class="icon-action" type="button" aria-label="View ${escapeHtml(staff.name)}" title="View staff profile" data-action="view-staff" data-index="${index}"><span class="ui-icon" data-icon="view" aria-hidden="true"></span></button></td></tr>`).join('') : '<tr><td colspan="8">No staff accounts are currently assigned.</td></tr>'}
        </tbody></table></div></div>`;
}

function attendanceWorkspace() {
    return `
        <div class="workspace-stats attendance-stats"><div class="summary-card mint"><span>Present</span><strong data-attendance-count="Present">[0]</strong></div><div class="summary-card sand"><span>Late</span><strong data-attendance-count="Late">[0]</strong></div><div class="summary-card lavender"><span>On leave</span><strong data-attendance-count="On leave">[0]</strong></div><div class="summary-card rust"><span>Absent</span><strong data-attendance-count="Absent">[0]</strong></div></div>
        <div class="filter-toolbar attendance-filters">
            <label class="workspace-search" aria-label="Search employees"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <input class="date-input" type="date" aria-label="Attendance date" value="${currentAttendanceDate}">
            <select class="filter-select" data-filter="department" aria-label="Filter by department"><option value="">All departments</option>${departments.map(item => `<option>${escapeHtml(item.name)}</option>`).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option>Present</option><option>Late</option><option>On leave</option><option>Absent</option><option>Not recorded</option></select>
        </div>
        <div class="table-card attendance-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table attendance-table"><thead><tr><th>Employee</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        ${attendanceRows.length ? attendanceRows.map((row, index) => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.status}`.toLowerCase())}" data-department="${escapeHtml(row.department)}" data-status="${escapeHtml(row.status)}" data-date="${escapeHtml(row.date)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${escapeHtml(row.in)}</td><td>${escapeHtml(row.out)}</td><td>${escapeHtml(row.hours)}</td><td>${statusPill(row.status)}</td><td><button class="table-action" type="button" data-action="edit-attendance" data-index="${index}">Edit</button><button class="table-action" type="button" data-action="delete-attendance" data-index="${index}">Delete</button></td></tr>`).join('') : '<tr><td colspan="6">No attendance records have been saved.</td></tr>'}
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
        <div class="table-card leave-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table leave-table"><thead><tr><th>Employee</th><th>Department</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Reason</th><th>Decision</th></tr></thead><tbody>
        ${leaveRows.map((row, index) => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.type} ${row.dates} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}" data-type="${escapeHtml(row.type)}"><td>${personCell(row.name, row.initials, row.department)}</td><td>${escapeHtml(row.department || 'Unassigned')}</td><td>${escapeHtml(row.type)}</td><td>${escapeHtml(row.dates)}</td><td>${row.days}</td><td>${statusPill(row.status)}</td><td><button class="table-action leave-view" type="button" data-action="view-leave" data-index="${index}">View</button></td><td>${row.status === 'Pending' ? `<button class="decision-button approve" type="button" data-action="approve-leave" data-index="${index}">Approve</button><button class="decision-button reject" type="button" data-action="decline-leave" data-index="${index}">Reject</button>` : '—'}</td></tr>`).join('')}
        </tbody></table></div></div>`;
}

function departmentsWorkspace() {
    return `<div class="workspace-toolbar"><p>The teams that make up your company.</p><div class="filter-row"><span class="pill">${departments.length} departments</span></div></div><div class="department-grid">
        ${departments.length ? departments.map(department => `<article class="department-card color-${escapeHtml(department.color || 'mint')}" data-searchable="${escapeHtml(`${department.name} ${department.code || ''} ${department.lead}`.toLowerCase())}"><div class="card-heading"><h2>${escapeHtml(department.name)}</h2><div class="department-card-badges"><span class="pill">${department.count} people</span><span class="pill ${department.status === 'Inactive' ? 'gray' : ''}">${escapeHtml(department.status || 'Active')}</span></div></div><p>${escapeHtml(department.description || '')}</p><div class="dept-meta">${department.code ? `Department code: ${escapeHtml(department.code)} · ` : ''}Department staff account: ${escapeHtml(department.lead)}</div><div class="card-buttons"><button class="secondary" data-action="view-department" data-name="${escapeHtml(department.name)}">View team</button><button class="secondary" data-action="edit-department" data-name="${escapeHtml(department.name)}"><span class="ui-icon" data-icon="edit" aria-hidden="true"></span>Edit</button><button class="secondary" data-action="delete-department" data-name="${escapeHtml(department.name)}">Delete</button></div></article>`).join('') : '<p class="employee-home-empty">No departments have been saved.</p>'}
    </div>`;
}

function payrollWorkspace() {
    const periods = [...new Set(payrollRows.map(row => `${row.periodStart}|${row.periodEnd}`))];
    return `<div class="workspace-stats payroll-stats"><div class="summary-card mint"><span>Total net pay</span><strong data-payroll-summary="net">[PHP 0.00]</strong></div><div class="summary-card sand"><span>Total deductions</span><strong data-payroll-summary="deductions">[PHP 0.00]</strong></div><div class="summary-card lavender"><span>Employees paid</span><strong data-payroll-summary="paid">[0]</strong></div></div>
        <div class="filter-toolbar payroll-filters">
            <label class="workspace-search" aria-label="Search payroll records"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="Search by employee name"></label>
            <select class="filter-select" data-filter="period" aria-label="Pay period"><option value="">All pay periods</option>${periods.map(period => {
                const [start, end] = period.split('|');
                return `<option value="${escapeHtml(period)}">${escapeHtml(formatDateValue(start))} – ${escapeHtml(formatDateValue(end))}</option>`;
            }).join('')}</select>
            <select class="filter-select" data-filter="status" aria-label="Filter by payroll status"><option value="">All statuses</option><option>Paid</option><option>Draft</option></select>
        </div>
        <div class="table-card payroll-table-card"><div class="table-footer"><span></span><div class="pagination" data-pagination></div></div><div class="table-scroll"><table class="data-table payroll-table"><thead><tr><th>Account</th><th>Pay period</th><th>Department</th><th>Payroll group</th><th>Gross pay</th><th>Other deductions</th><th>PHIC</th><th>HDMF</th><th>Net pay</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        ${payrollRows.length ? payrollRows.map((row, index) => `<tr data-searchable="${escapeHtml(`${row.name} ${row.department} ${row.payrollGroup || ''} ${row.status}`.toLowerCase())}" data-status="${escapeHtml(row.status)}" data-employee-id="${escapeHtml(row.employeeId)}" data-period="${escapeHtml(`${row.periodStart}|${row.periodEnd}`)}" data-net="${escapeHtml(row.net)}" data-deductions="${escapeHtml(String(payrollAmount(row.deductions) + payrollAmount(row.phic) + payrollAmount(row.hdmf)))}"><td>${personCell(row.name, row.initials, row.role === 'staff' ? 'Staff account' : 'Employee')}</td><td>${escapeHtml(formatDateValue(row.periodStart))} – ${escapeHtml(formatDateValue(row.periodEnd))}</td><td>${escapeHtml(row.department)}</td><td>${escapeHtml(row.payrollGroup || 'Not assigned')}</td><td>PHP ${escapeHtml(row.basic)}</td><td>PHP ${escapeHtml(row.deductions)}</td><td>PHP ${escapeHtml(row.phic)}</td><td>PHP ${escapeHtml(row.hdmf)}</td><td><strong>PHP ${escapeHtml(row.net)}</strong></td><td>${statusPill(row.status)}</td><td><button class="table-action" type="button" data-action="edit-payroll" data-index="${index}">Edit</button><button class="table-action" type="button" data-action="delete-payroll" data-index="${index}">Delete</button></td></tr>`).join('') : '<tr><td colspan="11">No payroll records have been saved.</td></tr>'}
        </tbody></table></div></div>`;
}

function reportsWorkspace() {
    const reports = [
        ['Employee masterlist', 'Every employee with department, position, contact details, hire date and status.'],
        ['Attendance summary', 'Days present, late and absent for each employee in the period.'],
        ['Leave summary', 'Approved, pending and rejected leave by type and employee.'],
        ['Payroll summary', 'Gross pay, other deductions, PHIC, HDMF and net pay per pay period.'],
        ['Department headcount', 'Current employee count and department lead.'],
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

function formatDateFieldValue(value) {
    if (!value) return 'Choose date';
    const [year, month, day] = value.split('-');
    return `${month}/${day}/${year}`;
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
    container.querySelectorAll('.filter-toolbar .filter-select, .report-filters .filter-select, .employee-form .employee-select').forEach(select => {
        const wrapper = document.createElement('div');
        const optionsId = `filter-options-${nextFilterControlId}`;
        nextFilterControlId += 1;
        const label = select.labels?.[0]?.textContent.replace('*', '').trim();
        const accessibleLabel = select.getAttribute('aria-label') || label || 'Choose an option';
        const required = select.required;
        wrapper.className = 'filter-select-wrap';
        wrapper.innerHTML = `
            <button class="filter-select-trigger" type="button" role="combobox" data-select-toggle aria-haspopup="listbox" aria-expanded="false" aria-controls="${optionsId}" aria-label="${escapeHtml(accessibleLabel)}" aria-required="${required}">
                <span data-select-label></span>
                <svg class="filter-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"></path></svg>
            </button>
            <div class="filter-select-menu" id="${optionsId}" role="listbox" hidden>
                ${[...select.options].filter(option => !option.disabled).map(option => `<button class="filter-select-option" type="button" role="option" data-select-option data-value="${escapeHtml(option.value)}" aria-selected="${option.selected}">${escapeHtml(option.textContent)}</button>`).join('')}
            </div>`;
        select.classList.add('native-filter-select');
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        if (select.matches('.employee-select')) select.required = false;
        select.parentNode.insertBefore(wrapper, select);
        wrapper.prepend(select);
        select.addEventListener('change', () => updateFilterSelect(wrapper));
        updateFilterSelect(wrapper);
    });

    container.querySelectorAll('.filter-toolbar .date-input, .report-filters .date-input').forEach(input => {
        const picker = document.createElement('div');
        picker.className = 'date-picker';
        picker.innerHTML = `
            <div class="date-picker-field">
                <input class="date-picker-trigger" type="text" data-date-toggle data-date-label readonly value="${escapeHtml(formatDateFieldValue(input.value))}" aria-haspopup="dialog" aria-expanded="false" aria-label="${escapeHtml(input.getAttribute('aria-label') || 'Choose a date')}">
                <svg class="date-picker-icon" viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="12" rx="2"></rect><path d="M7 3v4M13 3v4M3 9h14"></path></svg>
            </div>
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
            picker.querySelector('[data-date-label]').value = formatDateFieldValue(input.value);
            if (activeWorkspace === 'attendance') applyWorkspaceFilters();
        });
        picker.addEventListener('click', event => {
            const dateButton = event.target.closest('[data-calendar-date]');
            if (!dateButton) return;

            input.value = dateButton.dataset.calendarDate;
            picker.querySelector('[data-date-label]').value = formatDateFieldValue(input.value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
            closeWorkspaceControls(null, true);
        });
    });

    container.querySelectorAll('.filter-toolbar').forEach(toolbar => {
        if (!toolbar.querySelector('[data-workspace-search]') || toolbar.querySelector('[data-workspace-search-submit]')) return;

        const actions = document.createElement('div');
        actions.className = 'workspace-filter-actions';
        actions.innerHTML = '<button class="primary workspace-filter-submit" type="button" data-workspace-search-submit>Search</button><button class="secondary workspace-filter-clear" type="button" data-workspace-clear hidden>Clear</button>';
        toolbar.append(actions);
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
                headers: ['Employee ID', 'Name', 'Department', 'Position', 'Email', 'Contact number', 'Status', 'Hire date'],
                rows: employeeRows.map(employee => [
                    employee.id,
                    employee.name,
                    employee.department,
                    employee.role,
                    employee.email,
                    employee.contactNumber,
                    employee.status,
                    employee.hireDate,
                ])
            };
        case 'Attendance summary':
            return {
                headers: ['Employee', 'Department', 'Date', 'Time in', 'Time out', 'Hours', 'Status'],
                rows: attendanceRows.map(row => [row.name, row.department, row.date, row.in, row.out, row.hours, row.status])
            };
        case 'Leave summary':
            return {
                headers: ['Employee', 'Department', 'Leave type', 'Start date', 'End date', 'Days', 'Status', 'Reason'],
                rows: leaveRows.map(row => [row.name, row.department, row.type, row.startDate, row.endDate, row.days, row.status, row.reason])
            };
        case 'Payroll summary':
            return {
                headers: ['Employee', 'Department', 'Period start', 'Period end', 'Gross pay', 'Other deductions', 'PHIC', 'HDMF', 'Net pay', 'Status'],
                rows: payrollRows.map(row => [row.name, row.department, row.periodStart, row.periodEnd, row.basic, row.deductions, row.phic, row.hdmf, row.net, row.status])
            };
        case 'Department headcount':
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
    let rows = report.rows;
    if (selectedDepartment && selectedDepartment !== 'All departments' && departmentColumn !== -1) {
        rows = rows.filter(row => row[departmentColumn] === selectedDepartment);
    }

    const fromDate = workspaceContent.querySelector('[aria-label="From date"]')?.value || '';
    const toDate = workspaceContent.querySelector('[aria-label="To date"]')?.value || '';
    const dateColumn = report.headers.findIndex(header => ['Date', 'Hire date', 'Start date', 'Period start'].includes(header));
    if ((fromDate || toDate) && dateColumn !== -1) {
        rows = rows.filter(row => {
            const date = String(row[dateColumn] || '');
            return date && (!fromDate || date >= fromDate) && (!toDate || date <= toDate);
        });
    }

    return rows === report.rows ? report : { ...report, rows };
}

function showReportPreview(name) {
    const report = getFilteredReportData(name);
    if (!report) {
        showToast('Could not load this report.');
        return false;
    }

    activeReportPreview = report;
    currentReportPreviewPage = 1;
    document.getElementById('reportPreviewTitle').textContent = name;
    document.getElementById('reportPreviewSummary').textContent =
        `${report.rows.length} ${report.rows.length === 1 ? 'record' : 'records'}`;
    renderReportPreviewPage();
    openModal(reportPreviewModal);
    return true;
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
        window.peopleSpherePaginationMarkup(currentReportPreviewPage, totalPages, 'data-report-page');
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

function addEmployeeWorkspace() {
    const employeeId = `EMP-${String(nextEmployeeNumber).padStart(4, '0')}`;
    return `<section class="employee-form-card">
        <form class="employee-form" id="employeeForm">
            <div class="employee-form-grid">
                <div class="employee-field"><label for="firstName">First name <span>*</span></label><input id="firstName" name="firstName" type="text" placeholder="Enter first name" autocomplete="given-name" required></div>
                <div class="employee-field"><label for="lastName">Last name <span>*</span></label><input id="lastName" name="lastName" type="text" placeholder="Enter last name" autocomplete="family-name" required></div>
                <div class="employee-field"><label for="email">Email <span>*</span></label><input id="email" name="email" type="email" placeholder="name@company.com" autocomplete="email" required></div>
                <div class="employee-field"><label for="employeeNo">ID <span>*</span></label><input id="employeeNo" name="employeeNo" type="text" value="${employeeId}" readonly required></div>
                <div class="employee-field"><label for="department">Department <span>*</span></label><select class="filter-select employee-select" id="department" name="department" required><option value="" selected disabled>Select department</option>${departments.map(item => `<option value="${escapeHtml(item.name)}">${escapeHtml(item.name)}</option>`).join('')}</select></div>
                <div class="employee-field"><label for="role">Position</label><input id="role" name="role" type="text" placeholder="Teaching"></div>
                <div class="employee-field"><label for="hireDate">Hire date</label><input id="hireDate" name="hireDate" type="date"></div>
                <div class="employee-field"><label for="status">Status</label><select class="filter-select employee-select" id="status" name="status"><option selected>Active</option><option>On leave</option><option>Inactive</option></select></div>
            </div>
            <div class="employee-form-actions">
                <button class="employee-cancel secondary" type="button" data-action="cancel-add-employee">Cancel</button>
                <button class="employee-save primary" type="submit">Save employee</button>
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
                <div class="employee-field department-field"><label for="departmentStaff">Department staff account <span>*</span></label><select id="departmentStaff" name="staff_user_id" required>${staffCandidateOptions()}</select><small>The selected employee account will become staff for this department.</small></div>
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
    'add-department': { title: 'Add department', subtitle: 'Fields marked with an asterisk are required.' },
    employees: { title: 'Employees', subtitle: 'Everyone on the team, in one list.' },
    'staff-accounts': { title: 'Staff accounts', subtitle: 'Department staff accounts, in one list.' },
    attendance: { title: 'Attendance', subtitle: 'Who is in, who is late, and who is away.' },
    leave: { title: 'Leave requests', subtitle: 'Review and decide on time off.' },
    departments: { title: 'Departments', subtitle: 'The teams that make up your company.' },
    payroll: { title: 'Payroll records', subtitle: 'Pay periods, deductions and net pay.' },
    reports: { title: 'Reports', subtitle: 'Preview printable reports and export your data.' }
};

function headerSearch(placeholder) {
    return `<label class="search" aria-label="${escapeHtml(placeholder)}"><span class="ui-icon" data-icon="search" aria-hidden="true"></span><input type="search" data-workspace-search placeholder="${escapeHtml(placeholder)}"></label>`;
}

function headerSearchActions() {
    return `<div class="header-search-actions"><button class="primary header-action" type="button" data-workspace-search-submit>Search</button><button class="secondary header-action" type="button" data-header-search-clear hidden>Clear</button></div>`;
}

function headerButton(label, action, style = 'primary') {
    return `<button class="${style} header-action" type="button" data-header-action="${action}">${escapeHtml(label)}</button>`;
}

function renderHeaderActions(section) {
    const actions = {
        dashboard: `${headerSearch('Search employees')}${headerSearchActions()}${headerButton('Add employee', 'add-employee')}`,
        'add-employee': '',
        'add-department': '',
        employees: headerButton('Add employee', 'add-employee'),
        'staff-accounts': '',
        attendance: `${headerButton('Export CSV', 'export-attendance', 'secondary')}${headerButton('Record attendance', 'record-attendance')}`,
        leave: '',
        departments: `${headerSearch('Search departments')}${headerSearchActions()}${headerButton('Add department', 'add-department')}`,
        payroll: '',
        reports: ''
    };
    headerActions.innerHTML = actions[section];
    updateHeaderSearchClear();
}

function updateHeaderSearchClear() {
    const searchInput = headerActions.querySelector('[data-workspace-search]');
    const clearButton = headerActions.querySelector('[data-header-search-clear]');
    if (clearButton) clearButton.hidden = !searchInput?.value.trim();
}

function renderWorkspace(section) {
    const config = workspaceConfig[section] || workspaceConfig.dashboard;
    const nextWorkspace = section in workspaceConfig ? section : 'dashboard';
    if (activeWorkspace !== nextWorkspace) currentWorkspacePage = 1;
    activeWorkspace = nextWorkspace;
    mainContent.classList.toggle('employee-workspace', ['employees', 'staff-accounts'].includes(activeWorkspace));
    const isEmployeeFormWorkspace = activeWorkspace === 'add-employee';
    const isFormWorkspace = isEmployeeFormWorkspace || activeWorkspace === 'add-department';
    mainContent.classList.toggle('employee-form-workspace', isFormWorkspace);
    const showDepartmentBackLink = activeWorkspace === 'employees' && employeeDepartmentBackLink;
    pageBackLink.hidden = !isFormWorkspace && !showDepartmentBackLink;
    const backToDepartments = activeWorkspace === 'add-department' || showDepartmentBackLink;
    pageBackLink.href = backToDepartments ? '#departments' : '#employees';
    pageBackLink.textContent = backToDepartments ? '← Back to departments' : '← Back to employees';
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
        const totalEmployeeCount = workspaceContent.querySelector('[data-total-employee-count]');
        if (totalEmployeeCount) totalEmployeeCount.textContent = String(employeeRows.length);
        updateDashboardStats(workspaceContent);
        updateDashboardLeaveRequests(workspaceContent);
        updateDashboardDepartmentHeadcounts(workspaceContent);
        animateDashboardNumbers(workspaceContent);
        updateWeeklyAttendanceChart(workspaceContent);
        dashboardContent = workspaceContent.innerHTML;
        return;
    }
    if (activeWorkspace === 'add-employee') {
        workspaceContent.innerHTML = addEmployeeWorkspace();
        enhanceWorkspaceControls(workspaceContent);
        return;
    }
    if (activeWorkspace === 'add-department') {
        workspaceContent.innerHTML = addDepartmentWorkspace();
        return;
    }
    const renderers = {
        employees: employeeWorkspace,
        'staff-accounts': staffAccountsWorkspace,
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
    history.replaceState(null, '', section === 'dashboard' ? window.location.pathname : `#${section}`);
    activeLeaveTab = 'Pending';
    renderWorkspace(section);
}

function updateWorkspacePagination() {
    const rows = [...workspaceContent.querySelectorAll('.data-table tbody tr[data-searchable]')];
    const pagination = workspaceContent.querySelector('[data-pagination]');
    const footerSummary = workspaceContent.querySelector('.table-footer > span');
    const noun = activeWorkspace === 'employees' ? 'employees' :
        activeWorkspace === 'staff-accounts' ? 'staff accounts' :
            activeWorkspace === 'leave' ? 'requests' : 'records';
    if (!rows.length) {
        if (footerSummary) footerSummary.textContent = 'Showing 0 of 0 '+noun;
        pagination?.replaceChildren();
        return;
    }

    const matchingRows = rows.filter(row => row.dataset.filterMatch !== 'false');
    const totalPages = Math.max(1, Math.ceil(matchingRows.length / WORKSPACE_PAGE_SIZE));
    currentWorkspacePage = Math.min(Math.max(currentWorkspacePage, 1), totalPages);
    const firstIndex = (currentWorkspacePage - 1) * WORKSPACE_PAGE_SIZE;
    const visibleRows = matchingRows.slice(firstIndex, firstIndex + WORKSPACE_PAGE_SIZE);

    rows.forEach(row => {
        row.hidden = !visibleRows.includes(row);
    });

    if (pagination) {
        pagination.innerHTML = window.peopleSpherePaginationMarkup(
            currentWorkspacePage,
            totalPages,
            'data-page',
            'page',
        );
    }

    if (footerSummary) {
        const start = matchingRows.length ? firstIndex + 1 : 0;
        const end = Math.min(firstIndex + visibleRows.length, matchingRows.length);
        footerSummary.textContent = matchingRows.length
            ? `Showing ${start} to ${end} of ${matchingRows.length} ${noun}`
            : `Showing 0 of 0 ${noun}`;
    }
}

function animateCount(element, target, formatter) {
    window.peopleSphereCountUp.animateCount(element, target, formatter);
}

function animateDashboardNumbers(container) {
    container.querySelectorAll('.stat-value').forEach(element => {
        const target = Number(element.textContent.replace(/[^\d.-]/g, ''));
        animateCount(element, target, value => Math.round(value).toLocaleString());
    });
}

function updateWeeklyAttendanceChart(container) {
    const chart = container.querySelector('[data-weekly-attendance-chart]');
    if (!chart) return;

    const weekStart = `${weekStartDate.getFullYear()}-${String(weekStartDate.getMonth() + 1).padStart(2, '0')}-${String(weekStartDate.getDate()).padStart(2, '0')}`;
    const weekEnd = `${weekEndDate.getFullYear()}-${String(weekEndDate.getMonth() + 1).padStart(2, '0')}-${String(weekEndDate.getDate()).padStart(2, '0')}`;
    const counts = new Map(weeklyAttendanceStatuses.map(status => [status, 0]));
    attendanceRows.filter(row => row.date >= weekStart && row.date <= weekEnd).forEach(row => {
        if (counts.has(row.status)) counts.set(row.status, counts.get(row.status) + 1);
    });

    const total = [...counts.values()].reduce((sum, count) => sum + count, 0);
    let progress = 0;
    const segments = weeklyAttendanceStatuses.flatMap(status => {
        const count = counts.get(status);
        if (!total || !count) return [];
        const end = progress + count / total * 100;
        const segment = `${weeklyAttendanceColors[status]} ${progress}% ${end}%`;
        progress = end;
        return [segment];
    });
    chart.querySelector('[data-weekly-attendance-ring]').style.setProperty(
        '--weekly-attendance-gradient',
        segments.length ? segments.join(', ') : 'var(--line) 0% 100%'
    );

    const weekRange = new Intl.DateTimeFormat('en', { weekday: 'short', month: 'short', day: 'numeric' });
    container.querySelector('[data-weekly-attendance-range]').textContent =
        `${weekRange.format(weekStartDate)} – ${weekRange.format(weekEndDate)}`;
    animateCount(chart.querySelector('[data-weekly-attendance-total]'), total, value => Math.round(value).toLocaleString());

    const percentFormat = new Intl.NumberFormat('en', { maximumFractionDigits: 1 });
    weeklyAttendanceStatuses.forEach(status => {
        const count = counts.get(status);
        const percent = total ? count / total * 100 : 0;
        animateCount(
            chart.querySelector(`[data-weekly-attendance-count="${status}"]`),
            count,
            value => Math.round(value).toLocaleString()
        );
        animateCount(
            chart.querySelector(`[data-weekly-attendance-percent="${status}"]`),
            percent,
            value => `${percentFormat.format(value)}%`
        );
    });
    chart.classList.add('is-animated');
}

function updateAttendanceSummary() {
    const counts = new Map([['Present', 0], ['Late', 0], ['On leave', 0], ['Absent', 0]]);
    workspaceContent.querySelectorAll('.attendance-table tbody tr').forEach(row => {
        if (row.dataset.filterMatch === 'false' || !counts.has(row.dataset.status)) return;
        counts.set(row.dataset.status, counts.get(row.dataset.status) + 1);
    });

    workspaceContent.querySelectorAll('[data-attendance-count]').forEach(element => {
        const count = counts.get(element.dataset.attendanceCount) || 0;
        animateCount(element, count, value => `[${Math.round(value)}]`);
    });
}

function payrollAmount(value) {
    const amount = Number(String(value).replace(/[^\d.-]/g, ''));
    return Number.isFinite(amount) ? amount : 0;
}

function updatePayrollSummary() {
    const rows = [...workspaceContent.querySelectorAll('.payroll-table tbody tr')]
        .filter(row => row.dataset.filterMatch !== 'false');
    const netPay = rows.reduce((total, row) => total + payrollAmount(row.dataset.net), 0);
    const deductions = rows.reduce((total, row) => total + payrollAmount(row.dataset.deductions), 0);
    const employeesPaid = new Set(rows
        .filter(row => row.dataset.status === 'Paid')
        .map(row => row.dataset.employeeId)).size;
    const currencyFormat = value =>
        `[PHP ${value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}]`;

    const netPayElement = workspaceContent.querySelector('[data-payroll-summary="net"]');
    const deductionsElement = workspaceContent.querySelector('[data-payroll-summary="deductions"]');
    const employeesPaidElement = workspaceContent.querySelector('[data-payroll-summary="paid"]');
    if (netPayElement) animateCount(netPayElement, netPay, currencyFormat);
    if (deductionsElement) animateCount(deductionsElement, deductions, currencyFormat);
    if (employeesPaidElement) {
        animateCount(employeesPaidElement, employeesPaid, value => `[${Math.round(value)}]`);
    }
}

function applyWorkspaceFilters() {
    currentWorkspacePage = 1;
    const searchInput = workspaceContent.querySelector('[data-workspace-search]') ||
        headerActions.querySelector('[data-workspace-search]');
    const query = searchInput?.value.trim().toLowerCase() || '';
    const departmentFilter = document.querySelector('[data-filter="department"]')?.value || '';
    const attendanceDate = activeWorkspace === 'attendance'
        ? workspaceContent.querySelector('[aria-label="Attendance date"]')?.value || ''
        : '';
    const statusFilter = activeWorkspace === 'leave'
        ? (activeLeaveTab === 'All' ? '' : activeLeaveTab)
        : (document.querySelector('[data-filter="status"]')?.value || '');
    const typeFilter = document.querySelector('[data-filter="type"]')?.value || '';
    const periodFilter = activeWorkspace === 'payroll'
        ? workspaceContent.querySelector('[data-filter="period"]')?.value || ''
        : '';
    const hasActiveFilters = Boolean(
        query
        || departmentFilter
        || (activeWorkspace !== 'leave' && statusFilter)
        || typeFilter
        || periodFilter
        || attendanceDate
    );
    const searchableItems = [...workspaceContent.querySelectorAll('[data-searchable]')];
    searchableItems.forEach(row => {
        const matchesQuery = !query || row.dataset.searchable.includes(query);
        const matchesDepartment = !departmentFilter || row.dataset.department === departmentFilter;
        const matchesStatus = !statusFilter || row.dataset.status === statusFilter;
        const matchesType = !typeFilter || row.dataset.type === typeFilter;
        const matchesPeriod = !periodFilter || row.dataset.period === periodFilter;
        const matchesDate = !attendanceDate || row.dataset.date === attendanceDate;
        const matchesFilters = matchesQuery && matchesDepartment && matchesStatus && matchesType && matchesPeriod && matchesDate;
        row.dataset.filterMatch = String(matchesFilters);
        row.hidden = !matchesFilters;
    });

    if (activeWorkspace === 'attendance') updateAttendanceSummary();
    if (activeWorkspace === 'payroll') updatePayrollSummary();
    updateWorkspacePagination();
    workspaceContent.querySelectorAll('[data-workspace-clear]').forEach(button => {
        button.hidden = !hasActiveFilters;
    });
    updateHeaderSearchClear();
}

function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
}

async function sendAdminRequest(url, method, body = null) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrfToken || !url) {
        throw new Error('Your session has expired. Reload the page and try again.');
    }

    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken
    };
    const options = { method, headers };
    if (body instanceof FormData) {
        options.body = body;
    } else if (body !== null) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);
    let result;
    try {
        result = await response.json();
    } catch {
        throw new Error(`The server returned an unexpected response (${response.status}).`);
    }
    if (!response.ok) {
        const validationMessage = result.errors
            ? Object.values(result.errors).flat().join(' ')
            : '';
        throw new Error(validationMessage || result.message || `The request failed (${response.status}).`);
    }
    return result;
}

function endpointUrl(key, id, placeholder = '__RECORD_ID__') {
    const url = window.peopleSphereEndpoints?.[key];
    return id === undefined ? url : url?.replace(placeholder, encodeURIComponent(String(id)));
}

function openAdminDialog(content, onSubmit) {
    closeAdminDialog();
    adminDataDialog = document.createElement('div');
    adminDataDialog.className = 'modal-backdrop open';
    adminDataDialog.innerHTML = `<section class="modal" role="dialog" aria-modal="true">${content}</section>`;
    document.body.append(adminDataDialog);

    adminDataDialog.addEventListener('click', event => {
        if (event.target === adminDataDialog || event.target.closest('[data-close-admin-dialog]')) {
            closeAdminDialog();
        }
    });
    adminDataDialog.addEventListener('submit', async event => {
        if (!event.target.matches('[data-admin-data-form]')) return;
        event.preventDefault();
        const submitButton = event.target.querySelector('[type="submit"]');
        submitButton.disabled = true;
        try {
            await onSubmit(new FormData(event.target));
            closeAdminDialog();
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'The record could not be saved.');
        } finally {
            if (submitButton.isConnected) submitButton.disabled = false;
        }
    });
    const focusTarget = adminDataDialog.querySelector('input, select, button');
    focusTarget?.focus();
}

function closeAdminDialog() {
    adminDataDialog?.remove();
    adminDataDialog = null;
}

function employeeOptions(selectedId = '') {
    return employeeRows.map(employee => `
        <option value="${escapeHtml(employee.accountId)}" ${String(employee.accountId) === String(selectedId) ? 'selected' : ''}>
            ${escapeHtml(employee.name)}${employee.id !== 'Not assigned' ? ` · ${escapeHtml(employee.id)}` : ''}
        </option>
    `).join('');
}

function openAttendanceDialog(record = null) {
    const title = record ? 'Edit attendance' : 'Record attendance';
    const statusOptions = ['Present', 'Late', 'On leave', 'Absent']
        .map(status => `<option ${record?.status === status ? 'selected' : ''}>${status}</option>`)
        .join('');
    openAdminDialog(`
        <div class="modal-header">
            <h2>${title}</h2>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-admin-dialog>&times;</button>
        </div>
        <form class="modal-form" data-admin-data-form>
            <label class="field full">Employee<select name="user_id" required>${employeeOptions(record?.employeeId)}</select></label>
            <label class="field full">Date<input name="attendance_date" type="date" value="${escapeHtml(record?.date || currentAttendanceDate)}" required></label>
            <label class="field">Time in<input name="time_in" type="time" value="${escapeHtml(record?.in === '—' ? '' : record?.in || '')}"></label>
            <label class="field">Time out<input name="time_out" type="time" value="${escapeHtml(record?.out === '—' ? '' : record?.out || '')}"></label>
            <label class="field full">Status<select name="status" required>${statusOptions || '<option>Present</option><option>Late</option><option>On leave</option><option>Absent</option>'}</select></label>
            <label class="field full">Notes<textarea name="notes" rows="3" maxlength="1000">${escapeHtml(record?.notes || '')}</textarea></label>
            <div class="modal-actions"><button class="secondary" type="button" data-close-admin-dialog>Cancel</button><button class="primary" type="submit">Save record</button></div>
        </form>
    `, async formData => {
        const payload = Object.fromEntries(formData.entries());
        payload.user_id = Number(payload.user_id);
        const result = await sendAdminRequest(
            record ? endpointUrl('attendanceUpdate', record.id) : endpointUrl('attendanceStore'),
            record ? 'PATCH' : 'POST',
            payload,
        );
        const employee = employeeRows.find(item => String(item.accountId) === String(result.employeeId));
        if (employee && result.employment_status) employee.status = result.employment_status;
        const index = attendanceRows.findIndex(row => row.id === result.id);
        if (index >= 0) attendanceRows.splice(index, 1, result);
        else attendanceRows.push(result);
        refreshDashboardContent();
        renderWorkspace('attendance');
        showToast(result.employment_status_changed
            ? `${result.name} was marked inactive after three consecutive scheduled absences.`
            : 'Attendance record saved.');
    });
}

function openPayrollDialog(record = null) {
    const title = record ? 'Edit payroll record' : 'Add payroll record';
    const statusOptions = ['Draft', 'Paid']
        .map(status => `<option ${record?.status === status ? 'selected' : ''}>${status}</option>`)
        .join('');
    const today = currentAttendanceDate;
    openAdminDialog(`
        <div class="modal-header">
            <h2>${title}</h2>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-admin-dialog>&times;</button>
        </div>
        <form class="modal-form" data-admin-data-form>
            <label class="field full">Employee<select name="user_id" required>${employeeOptions(record?.employeeId)}</select></label>
            <label class="field">Period start<input name="period_start" type="date" value="${escapeHtml(record?.periodStart || today)}" required></label>
            <label class="field">Period end<input name="period_end" type="date" value="${escapeHtml(record?.periodEnd || today)}" required></label>
            <label class="field">Gross pay<input name="basic_pay" type="number" min="0" step="0.01" value="${escapeHtml(record?.basic || '')}" required></label>
            <label class="field">Other deductions<input name="deductions" type="number" min="0" step="0.01" value="${escapeHtml(record?.deductions || '0.00')}" required></label>
            <label class="field">PHIC<input name="phic" type="number" min="0" step="0.01" value="${escapeHtml(record?.phic || '0.00')}" required></label>
            <label class="field">HDMF<input name="hdmf" type="number" min="0" step="0.01" value="${escapeHtml(record?.hdmf || '0.00')}" required></label>
            <label class="field full">Status<select name="status" required>${statusOptions}</select></label>
            <div class="modal-actions"><button class="secondary" type="button" data-close-admin-dialog>Cancel</button><button class="primary" type="submit">Save record</button></div>
        </form>
    `, async formData => {
        const payload = Object.fromEntries(formData.entries());
        payload.user_id = Number(payload.user_id);
        const result = await sendAdminRequest(
            record ? endpointUrl('payrollUpdate', record.id) : endpointUrl('payrollStore'),
            record ? 'PATCH' : 'POST',
            payload,
        );
        const index = payrollRows.findIndex(row => row.id === result.id);
        if (index >= 0) payrollRows.splice(index, 1, result);
        else payrollRows.push(result);
        renderWorkspace('payroll');
        showToast('Payroll record saved.');
    });
}

function openModal(target) {
    target.classList.add('open');
    const focusTarget = target.querySelector('input, .close-modal');
    if (focusTarget) setTimeout(() => focusTarget.focus(), 50);
}

function closeModal(target) {
    target.classList.remove('open');
}

function showEmployeeProfile(employee, staffProfile = false) {
    const avatar = document.getElementById('employeeProfileAvatar');
    avatar.innerHTML = employee.photo
        ? `<img src="${escapeHtml(employee.photo)}" alt="">`
        : escapeHtml(employee.initials);
    document.getElementById('employeeProfileTitle').textContent = employee.name;
    document.getElementById('employeeProfileSubtitle').textContent = `ID ${employee.id}`;
    document.getElementById('employeeProfileFields').innerHTML = [
        ['Department', employee.department],
        ['Position', employee.role || 'Team member'],
        ['Email', employee.email || 'Not provided'],
        ['Secondary sign-in email', employee.secondaryEmail
            ? `${employee.secondaryEmail}${employee.secondaryEmailVerified ? '' : ' (verification pending)'}`
            : 'Not set'],
        ['Payroll group', employee.payrollGroup || 'Not assigned'],
        ['Monthly salary rate', employee.salaryRate ? `PHP ${Number(employee.salaryRate).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : 'Not recorded'],
        ['Contact number', employee.contactNumber || 'Not provided'],
        ['Gender', employee.gender || 'Not provided'],
        ['Address', employee.address || 'Not provided'],
        ['Status', employee.status],
        ['Hire date', employee.hireDate ? formatDateFieldValue(employee.hireDate) : 'Not provided']
    ].map(([label, value]) => `<div class="employee-profile-field"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></div>`).join('');
    const secondaryEmailButton = employeeProfileModal.querySelector('[data-action="edit-secondary-email"]');
    secondaryEmailButton.closest('.employee-profile-actions').hidden = staffProfile;
    secondaryEmailButton.disabled = !employee.accountId || staffProfile;
    secondaryEmailButton.title = employee.accountId ? '' : 'Save this employee account before adding a secondary email.';
    secondaryEmailButton.dataset.employeeId = employee.accountId || '';
    employeeProfileModal.querySelector('.close-modal').setAttribute(
        'aria-label',
        staffProfile ? 'Close staff profile' : 'Close employee profile',
    );
    openModal(employeeProfileModal);
}

function openEmployeeSecondaryEmailDialog(employee) {
    if (!employee.accountId) return;

    openAdminDialog(`
        <div class="modal-header">
            <div><h2>Secondary sign-in email</h2><p class="department-dialog-subtitle">Set a Gmail address. A confirmation link will be sent before it can be used to sign in or reset a password.</p></div>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-admin-dialog>&times;</button>
        </div>
        <form class="modal-form" data-admin-data-form>
            <div class="field full">
                <label for="secondaryEmployeeEmail">Gmail address</label>
                <input id="secondaryEmployeeEmail" name="secondary_email" type="email" value="${escapeHtml(employee.secondaryEmail || '')}" placeholder="name@gmail.com" maxlength="255">
                <small>Leave blank to remove this alternate sign-in address.</small>
            </div>
            <div class="modal-actions"><button class="secondary" type="button" data-close-admin-dialog>Cancel</button><button class="primary" type="submit">Save email</button></div>
        </form>
    `, async formData => {
        const secondaryEmail = String(formData.get('secondary_email') || '').trim();
        const result = await sendAdminRequest(
            endpointUrl('employeeSecondaryEmailUpdate', employee.accountId, '__EMPLOYEE_ID__'),
            'PATCH',
            { secondary_email: secondaryEmail || null },
        );
        employee.secondaryEmail = result.secondary_email || '';
        employee.secondaryEmailVerified = Boolean(result.secondary_email_verified);
        showEmployeeProfile(employee);
        showToast(employee.secondaryEmail && !employee.secondaryEmailVerified
            ? 'Verification email sent to the secondary address.'
            : employee.secondaryEmail
                ? 'Secondary sign-in email updated.'
                : 'Secondary sign-in email removed.');
    });
}

employeeProfileModal.addEventListener('click', event => {
    const button = event.target.closest('[data-action="edit-secondary-email"]');
    if (!button) return;

    const employee = employeeRows.find(item => String(item.accountId) === button.dataset.employeeId);
    if (employee) openEmployeeSecondaryEmailDialog(employee);
});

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
        const employeeCount = employeeRows.filter(employee => employee.department === department.name).length;
        const staffCount = departmentStaffCandidates.filter(candidate =>
            candidate.role === 'staff' && candidate.department === department.name
        ).length;
        department.count = employeeCount + staffCount;
    });
}

function removeEmployeeFromWorkspaces(employee) {
    const matchesEmployee = row => employee.accountId
        ? String(row.employeeId) === String(employee.accountId)
        : row.name === employee.name;

    [attendanceRows, leaveRows, payrollRows].forEach(rows => {
        for (let index = rows.length - 1; index >= 0; index--) {
            if (matchesEmployee(rows[index])) rows.splice(index, 1);
        }
    });

    const employeeIndex = employeeRows.indexOf(employee);
    if (employeeIndex < 0) return false;
    employeeRows.splice(employeeIndex, 1);
    refreshDepartmentSummaries();
    return true;
}

async function deleteStoredEmployeeAccount(employee, button) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const deleteUrl = window.peopleSphereEmployeeDeleteUrl?.replace(
        '__EMPLOYEE_ID__',
        encodeURIComponent(String(employee.accountId))
    );

    if (!csrfToken || !deleteUrl) {
        showToast('Could not delete this employee account. Reload the page and try again.');
        return;
    }

    button.disabled = true;
    try {
        const response = await fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        });

        if (!response.ok) {
            const result = await response.json();
            throw new Error(result.message || 'Could not delete this employee account.');
        }

        if (!removeEmployeeFromWorkspaces(employee)) {
            showToast('The employee account was deleted. Reload the page to refresh the employee list.');
            return;
        }

        refreshDashboardContent();
        renderWorkspace('employees');
        showToast(`${employee.name}'s account was permanently deleted.`);
    } catch (error) {
        button.disabled = false;
        showToast(error instanceof Error ? error.message : 'Could not delete this employee account.');
    }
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

    openDepartmentDialog(`
        <div class="modal-header">
            <div><h2 id="departmentDialogTitle">Edit department</h2><p class="department-dialog-subtitle">Update the details for ${escapeHtml(department.name)}.</p></div>
            <button class="close-modal" type="button" aria-label="Close dialog" data-close-department-dialog>&times;</button>
        </div>
        <form class="modal-form department-edit-form" data-department-index="${index}">
            <div class="field full"><label for="editDepartmentName">Department name <span>*</span></label><input id="editDepartmentName" name="name" type="text" value="${escapeHtml(department.name)}" maxlength="80" required></div>
            <div class="field full"><label for="editDepartmentCode">Department code</label><input id="editDepartmentCode" name="code" type="text" value="${escapeHtml(department.code || '')}" maxlength="12"></div>
            <div class="field full"><label for="editDepartmentStaff">Department staff account <span>*</span></label><select id="editDepartmentStaff" name="staff_user_id" required>${staffCandidateOptions(department)}</select><small>This employee’s account will become staff and be assigned to this department.</small></div>
            <div class="field full"><label for="editDepartmentDescription">Description</label><textarea id="editDepartmentDescription" name="description" rows="3" maxlength="500">${escapeHtml(department.description)}</textarea></div>
            <div class="field full"><label for="editDepartmentStatus">Status</label><select id="editDepartmentStatus" name="status"><option ${department.status === 'Active' ? 'selected' : ''}>Active</option><option ${department.status === 'Inactive' ? 'selected' : ''}>Inactive</option></select></div>
            <div class="field full"><label for="editDepartmentColor">Card color</label><select id="editDepartmentColor" name="color"><option value="mint" ${department.color === 'mint' ? 'selected' : ''}>Mint</option><option value="sand" ${department.color === 'sand' ? 'selected' : ''}>Sand</option><option value="lavender" ${department.color === 'lavender' ? 'selected' : ''}>Lavender</option></select></div>
            <div class="modal-actions"><button class="secondary" type="button" data-close-department-dialog>Cancel</button><button class="primary" type="submit">Save changes</button></div>
        </form>
    `, 'department-edit-modal', '#editDepartmentName');

    enhanceDepartmentHeadDropdown(departmentDialog.querySelector('#editDepartmentStaff'));

    departmentDialog.querySelector('form').addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const submitButton = form.querySelector('[type="submit"]');
        const formData = new FormData(form);
        const name = String(formData.get('name') || '').trim();
        const staffUserId = String(formData.get('staff_user_id') || '').trim();
        const currentDepartment = departments[index];
        if (!name) {
            showToast('Enter a department name.');
            form.querySelector('#editDepartmentName').focus();
            return;
        }
        if (departments.some((item, itemIndex) => itemIndex !== index && item.name.toLowerCase() === name.toLowerCase())) {
            showToast('A department with this name already exists.');
            form.querySelector('#editDepartmentName').focus();
            return;
        }

        if (!staffUserId) {
            showToast('Choose a staff account for this department.');
            return;
        }

        submitButton.disabled = true;
        try {
            const previousName = currentDepartment.name;
            const result = await sendAdminRequest(
                endpointUrl('departmentUpdate', currentDepartment.id, '__DEPARTMENT_ID__'),
                'PATCH',
                {
                    name,
                    code: String(formData.get('code') || '').trim().toUpperCase(),
                    description: String(formData.get('description') || '').trim(),
                    staff_user_id: staffUserId,
                    status: String(formData.get('status') || 'Active'),
                    color: String(formData.get('color') || 'mint')
                },
            );
            if (previousName !== result.name) {
                employeeRows.forEach(employee => {
                    if (employee.department === previousName) employee.department = result.name;
                });
                [attendanceRows, leaveRows, payrollRows].forEach(rows => {
                    rows.forEach(row => {
                        if (row.department === previousName) row.department = result.name;
                    });
                });
            }
            Object.assign(currentDepartment, result);
            closeDepartmentDialog();
            window.location.reload();
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'The department could not be updated.');
            submitButton.disabled = false;
        }
    });
}

function showDepartmentTeamDialog(index) {
    const department = departments[index];
    if (!department) return;
    const departmentStaff = departmentStaffCandidates
        .filter(candidate => candidate.role === 'staff' && candidate.department === department.name)
        .map(candidate => ({ ...candidate, initials: employeeInitials(candidate.name), role: 'Department staff' }));
    const members = [...departmentStaff, ...employeeRows.filter(employee => employee.department === department.name)]
        .slice(0, 5);
    const memberRows = members.map((employee, memberIndex) => `
        <div class="department-team-member">
            <span class="department-team-avatar tone-${memberIndex % 3}">${escapeHtml(employee.initials)}</span>
            <span><strong>${escapeHtml(employee.name)}</strong><small>${escapeHtml(employee.role || 'Team member')}</small></span>
        </div>
    `).join('');

    openDepartmentDialog(`
        <div class="modal-header">
            <div><h2 id="departmentDialogTitle">${escapeHtml(department.name)} team</h2><p class="department-dialog-subtitle">${department.count} people · staff account: ${escapeHtml(department.lead)}</p></div>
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

    if (button.dataset.headerAction === 'add-employee') {
        window.location.assign(window.peopleSphereEmployeeCreateUrl);
        return;
    }
    if (button.dataset.headerAction === 'add-department') {
        navigateToWorkspace('add-department');
        return;
    }
    if (button.dataset.headerAction === 'record-attendance') {
        openAttendanceDialog();
        return;
    }
    if (button.dataset.headerAction === 'add-payroll') {
        openPayrollDialog();
        return;
    }
    if (button.dataset.headerAction === 'export-attendance') {
        exportReport('Attendance summary');
    }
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
        closeModal(employeeProfileModal);
        closeModal(reportPreviewModal);
        closeDepartmentDialog();
    }
});

workspaceContent.addEventListener('submit', async event => {
    if (event.target.matches('#departmentForm')) {
        event.preventDefault();
        const form = event.target;
        const submitButton = form.querySelector('[type="submit"]');
        const formData = new FormData(form);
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

        submitButton.disabled = true;
        try {
            const result = await sendAdminRequest(endpointUrl('departmentStore'), 'POST', {
                name,
                code: String(formData.get('code') || '').trim().toUpperCase(),
                description: String(formData.get('description') || '').trim(),
                staff_user_id: Number(formData.get('staff_user_id')),
                status: String(formData.get('status') || 'Active'),
                color: String(formData.get('color') || 'mint')
            });
            departments.push(result);
            refreshDashboardContent();
            navigateToWorkspace('departments');
            showToast(`${name} department was added successfully.`);
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'The department could not be saved.');
            submitButton.disabled = false;
        }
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

    if (!department) {
        showToast('Choose a department for this employee.');
        form.querySelector('#department')?.parentElement.querySelector('[data-select-toggle]')?.focus();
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
        hireDate: String(formData.get('hireDate') || '')
    });
    nextEmployeeNumber += 1;
    refreshDepartmentSummaries();
    navigateToWorkspace('employees');
    showToast(name ? `${name} was added successfully.` : 'Employee was added successfully.');
});

workspaceContent.addEventListener('click', async event => {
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
        activeDashboardLeaveRequest = leaveRows.find(request => String(request.id) === button.dataset.requestId);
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

document.getElementById('approveRequest').addEventListener('click', event => {
    if (!activeDashboardLeaveRequest) {
        showToast('Could not load this leave request.');
        return;
    }
    closeModal(reviewModal);
    updateStoredLeaveRequestStatus(activeDashboardLeaveRequest, 'Approved', event.currentTarget);
});

document.getElementById('declineRequest').addEventListener('click', event => {
    if (!activeDashboardLeaveRequest) {
        showToast('Could not load this leave request.');
        return;
    }
    closeModal(reviewModal);
    updateStoredLeaveRequestStatus(activeDashboardLeaveRequest, 'Rejected', event.currentTarget);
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

document.querySelectorAll('.nav a[data-section]').forEach(link => {
    link.addEventListener('click', event => {
        const targetUrl = new URL(link.href, window.location.href);
        if (targetUrl.pathname !== window.location.pathname) return;

        event.preventDefault();
        navigateToWorkspace(link.dataset.section);
    });
});

headerActions.addEventListener('input', event => {
    if (!event.target.matches('[data-workspace-search]')) return;
    if (activeWorkspace === 'dashboard') {
        updateHeaderSearchClear();
        return;
    }
    applyWorkspaceFilters();
});

headerActions.addEventListener('keydown', event => {
    if (event.key !== 'Enter' || !event.target.matches('[data-workspace-search]')) return;
    event.preventDefault();
    headerActions.querySelector('[data-workspace-search-submit]')?.click();
});

headerActions.addEventListener('click', event => {
    const clearButton = event.target.closest('[data-header-search-clear]');
    if (clearButton) {
        const searchInput = headerActions.querySelector('[data-workspace-search]');
        if (searchInput) searchInput.value = '';
        updateHeaderSearchClear();
        if (activeWorkspace !== 'dashboard') applyWorkspaceFilters();
        searchInput?.focus();
        return;
    }

    if (!event.target.closest('[data-workspace-search-submit]')) return;

    const searchInput = headerActions.querySelector('[data-workspace-search]');
    const query = searchInput?.value || '';
    if (activeWorkspace === 'dashboard') {
        navigateToWorkspace('employees');
        const employeeSearch = workspaceContent.querySelector('[data-workspace-search]');
        if (employeeSearch) {
            employeeSearch.value = query;
            applyWorkspaceFilters();
            employeeSearch.focus();
        }
        return;
    }
    applyWorkspaceFilters();
});

workspaceContent.addEventListener('input', event => {
    if (event.target.matches('[data-workspace-search]')) applyWorkspaceFilters();
});

workspaceContent.addEventListener('change', event => {
    if (event.target.matches('[data-filter]')) applyWorkspaceFilters();
});

document.addEventListener('click', async event => {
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

    const dateTrigger = event.target.closest('[data-date-toggle]');
    if (dateTrigger && ['Enter', ' '].includes(event.key)) {
        event.preventDefault();
        dateTrigger.click();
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

workspaceContent.addEventListener('click', async event => {
    if (event.target.closest('[data-workspace-search-submit]')) {
        applyWorkspaceFilters();
        return;
    }

    if (event.target.closest('[data-workspace-clear]')) {
        const searchInput = workspaceContent.querySelector('[data-workspace-search]');
        if (searchInput) searchInput.value = '';
        workspaceContent.querySelectorAll('[data-filter]').forEach(input => {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        const attendanceDate = workspaceContent.querySelector('[aria-label="Attendance date"]');
        if (attendanceDate) {
            attendanceDate.value = '';
            attendanceDate.dispatchEvent(new Event('change', { bubbles: true }));
        }
        applyWorkspaceFilters();
        searchInput?.focus();
        return;
    }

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

    if (action === 'edit-attendance') {
        const record = attendanceRows[Number(button.dataset.index)];
        if (record) openAttendanceDialog(record);
        return;
    }

    if (action === 'delete-attendance') {
        const record = attendanceRows[Number(button.dataset.index)];
        if (!record || !window.confirm(`Delete attendance for ${record.name} on ${record.date}?`)) return;
        button.disabled = true;
        try {
            await sendAdminRequest(endpointUrl('attendanceDelete', record.id), 'DELETE');
            attendanceRows.splice(attendanceRows.indexOf(record), 1);
            refreshDashboardContent();
            renderWorkspace('attendance');
            showToast('Attendance record deleted.');
        } catch (error) {
            button.disabled = false;
            showToast(error instanceof Error ? error.message : 'The attendance record could not be deleted.');
        }
        return;
    }

    if (action === 'edit-payroll') {
        const record = payrollRows[Number(button.dataset.index)];
        if (record) openPayrollDialog(record);
        return;
    }

    if (action === 'delete-payroll') {
        const record = payrollRows[Number(button.dataset.index)];
        if (!record || !window.confirm(`Delete the payroll record for ${record.name}?`)) return;
        button.disabled = true;
        try {
            await sendAdminRequest(endpointUrl('payrollDelete', record.id), 'DELETE');
            payrollRows.splice(payrollRows.indexOf(record), 1);
            renderWorkspace('payroll');
            showToast('Payroll record deleted.');
        } catch (error) {
            button.disabled = false;
            showToast(error instanceof Error ? error.message : 'The payroll record could not be deleted.');
        }
        return;
    }

    if (action === 'delete-employee') {
        const employee = employeeRows[Number(button.dataset.index)];
        if (!employee) return;
        const confirmation = employee.accountId
            ? `Permanently delete ${employee.name}'s account and associated records? This cannot be undone.`
            : `Remove ${employee.name} from this preview?`;
        if (!window.confirm(confirmation)) return;

        if (employee.accountId) {
            deleteStoredEmployeeAccount(employee, button);
            return;
        }

        removeEmployeeFromWorkspaces(employee);
        renderWorkspace('employees');
        showToast(`${employee.name} was removed from this preview.`);
        return;
    }

    if (action === 'view-employee') {
        const index = Number(button.dataset.index);
        const employee = employeeRows[index];
        if (!employee) {
            showToast('Could not load this employee.');
            return;
        }
        showEmployeeProfile(employee);
        return;
    }

    if (action === 'view-staff') {
        const staff = staffRows[Number(button.dataset.index)];
        if (!staff) {
            showToast('Could not load this staff profile.');
            return;
        }
        showEmployeeProfile({ ...staff, role: staff.position }, true);
        return;
    }

    if (action === 'approve-leave' || action === 'decline-leave') {
        const request = leaveRows[Number(button.dataset.index)];
        if (!request) return;
        const status = action === 'approve-leave' ? 'Approved' : 'Rejected';
        if (request.source === 'database') {
            updateStoredLeaveRequestStatus(request, status, button);
            return;
        }
        request.status = status;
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

    if (action === 'delete-department') {
        const department = departments.find(item => item.name === name);
        if (!department || !window.confirm(`Delete the ${department.name} department?`)) return;
        button.disabled = true;
        try {
            await sendAdminRequest(
                endpointUrl('departmentDelete', department.id, '__DEPARTMENT_ID__'),
                'DELETE',
            );
            departments.splice(departments.indexOf(department), 1);
            refreshDashboardContent();
            renderWorkspace('departments');
            showToast(`${department.name} department was deleted.`);
        } catch (error) {
            button.disabled = false;
            showToast(error instanceof Error ? error.message : 'The department could not be deleted.');
        }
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

    if (action === 'report-view') {
        showReportPreview(name);
        return;
    }

    if (action === 'export-report') {
        exportReport(name);
        return;
    }

    if (action === 'print-report' && showReportPreview(name)) {
        window.setTimeout(() => window.print(), 50);
    }
});

window.addEventListener('hashchange', () => {
    const section = window.location.hash.slice(1) || 'dashboard';
    activeLeaveTab = 'Pending';
    renderWorkspace(section);
});

const requestedWorkspace = window.location.hash.slice(1) || 'dashboard';
renderWorkspace(requestedWorkspace);

async function refreshAttendanceRecords() {
    if (document.visibilityState !== 'visible') return;

    try {
        const response = await fetch(window.peopleSphereEndpoints.attendanceUpdates, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.message || 'Attendance updates could not be loaded.');
        }

        const records = result.records;
        if (JSON.stringify(records) === JSON.stringify(attendanceRows)) return;

        attendanceRows.splice(0, attendanceRows.length, ...records);
        refreshDashboardContent();

        if (activeWorkspace === 'attendance') {
            const filterValues = {
                search: workspaceContent.querySelector('[data-workspace-search]')?.value || '',
                department: workspaceContent.querySelector('[data-filter="department"]')?.value || '',
                status: workspaceContent.querySelector('[data-filter="status"]')?.value || '',
                date: workspaceContent.querySelector('[aria-label="Attendance date"]')?.value || '',
            };
            renderWorkspace('attendance');
            workspaceContent.querySelector('[data-workspace-search]').value = filterValues.search;
            workspaceContent.querySelector('[data-filter="department"]').value = filterValues.department;
            workspaceContent.querySelector('[data-filter="status"]').value = filterValues.status;
            workspaceContent.querySelector('[aria-label="Attendance date"]').value = filterValues.date;
            applyWorkspaceFilters();
        } else if (activeWorkspace === 'dashboard') {
            updateDashboardStats(workspaceContent);
            updateWeeklyAttendanceChart(workspaceContent);
            dashboardContent = workspaceContent.innerHTML;
        }
    } catch (error) {
        showToast(error instanceof Error ? error.message : 'Attendance updates could not be loaded.');
    }
}

window.setInterval(refreshAttendanceRecords, 15000);
