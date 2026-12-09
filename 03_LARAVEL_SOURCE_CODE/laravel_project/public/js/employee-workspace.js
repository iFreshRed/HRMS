const employeeSections = [...document.querySelectorAll('[data-employee-section]')];
const employeeNavLinks = [...document.querySelectorAll('.nav a[data-section]')];
const employeeSectionContent = {
    profile: ['My profile', 'Your personal PeopleSphere workspace.'],
    roster: ['Roster / Shifts', 'View your published schedule and shifts.'],
    documents: ['Documents / Payslips', 'Access documents shared with you.'],
    'leave-request': ['Leave Request', 'Review your leave request history.']
};

function showEmployeeSection(sectionName) {
    const activeSection = employeeSectionContent[sectionName] ? sectionName : 'profile';

    employeeSections.forEach(section => {
        section.hidden = section.dataset.employeeSection !== activeSection;
    });

    employeeNavLinks.forEach(link => {
        link.classList.toggle('active', link.dataset.section === activeSection);
    });

    document.getElementById('employeePageTitle').textContent = employeeSectionContent[activeSection][0];
    document.getElementById('employeePageSubtitle').textContent = employeeSectionContent[activeSection][1];
}

function animateEmployeeLeaveSummary() {
    const summary = document.querySelector('[data-leave-summary]');
    if (!summary) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const cards = [...summary.querySelectorAll('.employee-leave-card')];
    summary.classList.add('is-animated');

    cards.forEach((card, index) => {
        const value = card.querySelector('[data-leave-count]');
        const fill = card.querySelector('[data-leave-progress]');
        const target = Number(value.dataset.leaveCount);
        const progress = Number(fill.dataset.leaveProgress);

        if (reducedMotion) {
            value.textContent = String(target);
            fill.style.width = `${progress}%`;
            return;
        }

        value.textContent = '0';
        fill.style.width = '0%';
        requestAnimationFrame(() => {
            fill.style.width = `${progress}%`;
        });

        window.setTimeout(() => {
            const startTime = performance.now();
            const duration = 950;

            function updateCount(timestamp) {
                const fraction = Math.min((timestamp - startTime) / duration, 1);
                const easedFraction = 1 - Math.pow(1 - fraction, 3);
                value.textContent = String(Math.round(target * easedFraction));

                if (fraction < 1) requestAnimationFrame(updateCount);
            }

            requestAnimationFrame(updateCount);
        }, index * 140);
    });
}

function initializeEmployeeCalendar() {
    const calendarGrid = document.querySelector('[data-calendar-grid]');
    const monthLabel = document.querySelector('[data-calendar-month]');
    const previousButton = document.querySelector('[data-calendar-previous]');
    const nextButton = document.querySelector('[data-calendar-next]');

    if (!calendarGrid || !monthLabel || !previousButton || !nextButton) return;

    const eventDates = window.employeeCalendarEvents || {};
    const holidays = new Set(eventDates.holidays || []);
    const birthdays = new Set(eventDates.birthdays || []);
    const today = new Date();
    let displayedMonth = new Date(today.getFullYear(), today.getMonth(), 1);

    function dateKey(year, month, day) {
        return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    function renderCalendar() {
        const year = displayedMonth.getFullYear();
        const month = displayedMonth.getMonth();
        const firstWeekday = new Date(year, month, 1).getDay();
        const numberOfDays = new Date(year, month + 1, 0).getDate();
        const numberFormatter = new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' });
        const monthName = new Intl.DateTimeFormat(undefined, { month: 'long' }).format(displayedMonth);
        const todayKey = dateKey(today.getFullYear(), today.getMonth(), today.getDate());
        const weeks = [];

        monthLabel.textContent = numberFormatter.format(displayedMonth);

        for (let week = 0; week < 6; week += 1) {
            const row = document.createElement('tr');

            for (let weekday = 0; weekday < 7; weekday += 1) {
                const day = week * 7 + weekday - firstWeekday + 1;
                const cell = document.createElement('td');

                if (day < 1 || day > numberOfDays) {
                    cell.setAttribute('aria-hidden', 'true');
                    row.append(cell);
                    continue;
                }

                const key = dateKey(year, month, day);
                const hasHoliday = holidays.has(key);
                const hasBirthday = birthdays.has(key);
                const dayContent = document.createElement('span');
                const dayNumber = document.createElement('span');
                const dots = document.createElement('span');
                const eventNames = [];

                dayContent.className = 'employee-calendar-day';
                dayNumber.textContent = String(day);
                dayContent.append(dayNumber);
                dots.className = 'employee-calendar-event-dots';

                if (key === todayKey) dayContent.classList.add('is-today');
                if (hasHoliday) {
                    dayContent.classList.add('has-holiday');
                    eventNames.push('holiday');
                    const holidayDot = document.createElement('i');
                    holidayDot.className = 'holiday-dot';
                    dots.append(holidayDot);
                }
                if (hasBirthday) {
                    dayContent.classList.add('has-birthday');
                    eventNames.push('birthday');
                    const birthdayDot = document.createElement('i');
                    birthdayDot.className = 'birthday-dot';
                    dots.append(birthdayDot);
                }
                if (eventNames.length) dayContent.append(dots);

                cell.setAttribute('aria-label', `${monthName} ${day}, ${year}${eventNames.length ? `, ${eventNames.join(' and ')}` : ''}`);
                cell.append(dayContent);
                row.append(cell);
            }

            weeks.push(row);
        }

        calendarGrid.replaceChildren(...weeks);
    }

    previousButton.addEventListener('click', () => {
        displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() - 1, 1);
        renderCalendar();
    });

    nextButton.addEventListener('click', () => {
        displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 1);
        renderCalendar();
    });

    renderCalendar();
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
animateEmployeeLeaveSummary();
initializeEmployeeCalendar();
initializeEmployeeLeaveRequestForm();
