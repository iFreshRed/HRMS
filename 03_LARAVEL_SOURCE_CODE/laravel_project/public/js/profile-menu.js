const profileMenu = document.getElementById('profileMenu');
const profileToggle = document.getElementById('profileMenuToggle');
const profileDropdown = document.getElementById('profileDropdown');
const editProfilePhoto = document.getElementById('editProfilePhoto');
const profilePhotoInput = document.getElementById('profile_photo');
const profilePhotoName = document.getElementById('profilePhotoName');

if (profileMenu && profileToggle && profileDropdown) {
    function setProfileMenuOpen(open) {
        profileMenu.classList.toggle('open', open);
        profileToggle.setAttribute('aria-expanded', String(open));
        profileDropdown.hidden = !open;
    }

    if (editProfilePhoto && profilePhotoInput) {
        editProfilePhoto.addEventListener('click', () => profilePhotoInput.click());
        profilePhotoInput.addEventListener('change', () => {
            profilePhotoName.textContent = profilePhotoInput.files[0]?.name || 'PNG only, up to 2 MB.';
        });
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
