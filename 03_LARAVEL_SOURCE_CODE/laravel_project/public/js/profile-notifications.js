const notificationWidget = document.querySelector('[data-profile-notifications]');
const notificationToggle = notificationWidget?.querySelector('[data-notification-toggle]');
const notificationPanel = notificationWidget?.querySelector('[data-notification-panel]');
const notificationCount = notificationWidget?.querySelector('[data-notification-count]');
const notificationFeedback = notificationWidget?.querySelector('[data-notification-feedback]');

function showNotificationFeedback(message) {
    if (!notificationFeedback) return;

    notificationFeedback.textContent = message;
    notificationFeedback.hidden = false;
}

function updateUnreadNotificationCount(count) {
    if (!notificationCount || !notificationToggle) return;

    notificationCount.textContent = count > 99 ? '99+' : String(count);
    notificationCount.hidden = count === 0;
    notificationToggle.setAttribute(
        'aria-label',
        `Notifications${count > 0 ? `, ${count} unread` : ''}`,
    );
}

async function updateNotification(url) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrfToken) throw new Error('The security token is missing. Refresh the page and try again.');

    const response = await fetch(url, {
        method: 'PATCH',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) throw new Error('The notification could not be updated. Please try again.');

    return response.json();
}

if (notificationWidget && notificationToggle && notificationPanel) {
    notificationToggle.addEventListener('click', () => {
        const opening = notificationPanel.hidden;
        notificationPanel.hidden = !opening;
        notificationToggle.setAttribute('aria-expanded', String(opening));
    });

    document.addEventListener('click', event => {
        if (!notificationWidget.contains(event.target)) {
            notificationPanel.hidden = true;
            notificationToggle.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !notificationPanel.hidden) {
            notificationPanel.hidden = true;
            notificationToggle.setAttribute('aria-expanded', 'false');
            notificationToggle.focus();
        }
    });

    notificationPanel.addEventListener('click', async event => {
        if (!(event.target instanceof Element)) return;

        const markAllButton = event.target.closest('[data-notification-mark-all]');
        const markReadButton = event.target.closest('[data-notification-mark-read]');
        const button = markAllButton || markReadButton;
        if (!button || button.disabled) return;

        event.preventDefault();
        button.disabled = true;
        if (notificationFeedback) notificationFeedback.hidden = true;

        try {
            const result = await updateNotification(button.dataset.url);

            if (markAllButton) {
                notificationPanel.querySelectorAll('[data-notification-item]').forEach(item => {
                    item.dataset.notificationRead = 'true';
                    item.classList.remove('unread');
                });
                notificationPanel.querySelectorAll('[data-notification-mark-read]').forEach(item => item.remove());
                markAllButton.disabled = true;
                showNotificationFeedback('All notifications marked as read.');
            } else {
                const notificationItem = markReadButton.closest('[data-notification-item]');
                notificationItem.dataset.notificationRead = 'true';
                notificationItem.classList.remove('unread');
                markReadButton.remove();
                showNotificationFeedback('Notification marked as read.');
            }

            updateUnreadNotificationCount(result.unread_count);
        } catch (error) {
            button.disabled = false;
            showNotificationFeedback(error instanceof Error ? error.message : 'The notification could not be updated.');
        }
    });
}
