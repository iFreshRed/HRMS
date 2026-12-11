window.initializeMonthCalendar(window.profileCalendarEvents || {});

const birthdayDialog = document.querySelector('[data-birthday-dialog]');
const openBirthdayDialogButton = document.querySelector('[data-open-birthday-dialog]');
const closeBirthdayDialogButtons = document.querySelectorAll('[data-close-birthday-dialog]');
const rememberedBirthdayName = document.querySelector('#rememberedBirthdayName');

if (birthdayDialog && openBirthdayDialogButton) {
    openBirthdayDialogButton.addEventListener('click', () => {
        birthdayDialog.showModal();
        rememberedBirthdayName?.focus();
    });

    closeBirthdayDialogButtons.forEach(button => {
        button.addEventListener('click', () => birthdayDialog.close());
    });

    birthdayDialog.addEventListener('click', event => {
        if (event.target === birthdayDialog) birthdayDialog.close();
    });

    birthdayDialog.addEventListener('close', () => openBirthdayDialogButton.focus());

    if (birthdayDialog.dataset.openOnLoad === 'true') {
        birthdayDialog.showModal();
        rememberedBirthdayName?.focus();
    }
}
