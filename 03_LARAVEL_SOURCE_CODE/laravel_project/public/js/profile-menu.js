const profileMenu = document.getElementById('profileMenu');
const profileToggle = document.getElementById('profileMenuToggle');
const profileDropdown = document.getElementById('profileDropdown');

if (profileMenu && profileToggle && profileDropdown) {
    function setProfileMenuOpen(open) {
        profileMenu.classList.toggle('open', open);
        profileToggle.setAttribute('aria-expanded', String(open));
        profileDropdown.hidden = !open;
    }

    profileToggle.addEventListener('click', () => {
        setProfileMenuOpen(profileDropdown.hidden);
    });

    document.addEventListener('click', event => {
        if (!profileMenu.contains(event.target)) setProfileMenuOpen(false);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !profileDropdown.hidden) {
            setProfileMenuOpen(false);
            profileToggle.focus();
        }
    });
}
