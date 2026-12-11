const employeeSections = [...document.querySelectorAll('[data-employee-section]')];
const employeeNavLinks = [...document.querySelectorAll('.nav a[data-section]')];
const employeeSectionContent = {
    dashboard: ['Dashboard', 'Your schedule, attendance, and requests at a glance.'],
    roster: ['My Shifts', 'View your published schedule and work assignments.'],
    attendance: ['Attendance', 'Save and review time records for your scheduled shifts.'],
    documents: ['Documents', 'Access documents shared with you.'],
    payslips: ['Payslips', 'View your available payslips.'],
    'leave-request': ['Leave Request', 'Review your leave request history.']
};

function showEmployeeSection(sectionName) {
    const activeSection = employeeSectionContent[sectionName] ? sectionName : 'dashboard';

    employeeSections.forEach(section => {
        section.hidden = section.dataset.employeeSection !== activeSection;
    });

    employeeNavLinks.forEach(link => {
        link.classList.toggle('active', link.dataset.section === activeSection);
    });

    document.getElementById('employeePageTitle').textContent = employeeSectionContent[activeSection][0];
    document.getElementById('employeePageSubtitle').textContent = employeeSectionContent[activeSection][1];
}

function initializeEmployeeLeaveRequestForm() {
    const leaveDialog = document.querySelector('.employee-leave-dialog');
    const leaveForm = document.querySelector('.employee-leave-form');
    const leaveFormTitle = document.querySelector('[data-leave-form-title]');
    const openButton = document.querySelector('[data-open-leave-dialog]');
    const leaveDraftId = leaveForm?.querySelector('[name="draft_id"]');
    const saveDraftButton = leaveForm?.querySelector('[data-save-leave-draft]');
    const closeButtons = document.querySelectorAll('[data-cancel-leave-request], [data-close-leave-dialog]');

    if (!leaveDialog || !leaveForm || !leaveFormTitle || !openButton || !leaveDraftId || !saveDraftButton) return;

    function closeAndResetDialog() {
        leaveForm.reset();
        ['leave_type', 'start_date', 'end_date', 'reason'].forEach(field => {
            leaveForm.querySelector(`[name="${field}"]`).value = '';
        });
        leaveDraftId.value = '';
        leaveFormTitle.textContent = 'Create leave request';
        saveDraftButton.textContent = 'Save draft';
        if (leaveDialog.open) leaveDialog.close();
    }

    openButton.addEventListener('click', () => {
        leaveFormTitle.textContent = 'Create leave request';
        leaveDialog.showModal();
        leaveForm.querySelector('[name="leave_type"]').focus();
    });

    closeButtons.forEach(button => {
        button.addEventListener('click', closeAndResetDialog);
    });

    leaveDialog.addEventListener('cancel', event => {
        event.preventDefault();
        closeAndResetDialog();
    });

    leaveDialog.addEventListener('click', event => {
        if (event.target === leaveDialog) closeAndResetDialog();
    });

    document.querySelectorAll('[data-edit-leave-draft]').forEach(button => {
        button.addEventListener('click', () => {
            leaveDraftId.value = button.dataset.draftId || '';
            leaveForm.querySelector('[name="leave_type"]').value = button.dataset.leaveType || '';
            leaveForm.querySelector('[name="start_date"]').value = button.dataset.startDate || '';
            leaveForm.querySelector('[name="end_date"]').value = button.dataset.endDate || '';
            leaveForm.querySelector('[name="reason"]').value = button.dataset.reason || '';
            leaveFormTitle.textContent = 'Continue draft';
            saveDraftButton.textContent = 'Update draft';
            leaveDialog.showModal();
            leaveForm.querySelector('[name="leave_type"]').focus();
        });
    });

    if (leaveDialog.dataset.openOnLoad === 'true') leaveDialog.showModal();
}

window.addEventListener('hashchange', () => {
    showEmployeeSection(window.location.hash.slice(1));
});

showEmployeeSection(window.location.hash.slice(1) || document.body.dataset.initialSection);
window.initializeMonthCalendar(window.employeeCalendarEvents || {});
initializeEmployeeLeaveRequestForm();

function initializeAttendanceClock() {
    const clock = document.querySelector('[data-attendance-clock]');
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

initializeAttendanceClock();

document.querySelector('#employeeAttendanceShifts')?.addEventListener('click', async event => {
    const button = event.target.closest('[data-attendance-action]');
    if (!button) return;

    const feedback = document.querySelector('#employeeAttendanceFeedback');
    const action = button.dataset.attendanceAction === 'time-out' ? 'timeOut' : 'timeIn';
    const url = window.employeeAttendanceEndpoints[action].replace(
        '__ID__',
        encodeURIComponent(button.dataset.shiftId),
    );
    button.disabled = true;
    button.textContent = 'Saving attendance...';

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        const result = await response.json();

        if (!response.ok) {
            const validationMessage = result.errors
                ? Object.values(result.errors).flat().join(' ')
                : '';
            throw new Error(validationMessage || result.message || 'Attendance could not be saved.');
        }

        feedback.textContent = result.message;
        window.location.hash = 'attendance';
        window.location.reload();
    } catch (error) {
        feedback.textContent = error.message;
        button.disabled = false;
        button.textContent = action === 'timeIn'
            ? 'Time in'
            : 'Time out';
    }
});
