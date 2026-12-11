window.initializeMonthCalendar = (eventDates = {}) => {
    const calendarGrid = document.querySelector('[data-calendar-grid]');
    const monthLabel = document.querySelector('[data-calendar-month]');
    const previousButton = document.querySelector('[data-calendar-previous]');
    const nextButton = document.querySelector('[data-calendar-next]');

    if (!calendarGrid || !monthLabel || !previousButton || !nextButton) return;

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
};
