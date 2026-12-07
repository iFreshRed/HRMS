const rolePreview = document.querySelector('[data-role-preview]');

if (rolePreview) {
    const options = [...rolePreview.querySelectorAll('[data-preview-option]')];
    const panels = [...rolePreview.querySelectorAll('[data-preview-panel]')];

    options.forEach(option => {
        option.addEventListener('click', () => {
            const selectedRole = option.dataset.previewOption;

            if (!panels.some(panel => panel.dataset.previewPanel === selectedRole)) return;

            options.forEach(item => {
                const isSelected = item === option;
                item.setAttribute('aria-pressed', String(isSelected));
            });

            panels.forEach(panel => {
                panel.hidden = panel.dataset.previewPanel !== selectedRole;
            });
        });
    });
}
