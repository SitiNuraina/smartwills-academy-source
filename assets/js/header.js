const header = document.querySelector('.site-header');
if (header?.dataset.signedIn === 'false') {
    try { localStorage.removeItem('smartwills.learning.preview.v1'); } catch (_) { /* Optional storage. */ }
}
const navigation = document.querySelector('.site-navigation');
const menuButton = document.querySelector('.menu-toggle');
const closeButton = document.querySelector('.menu-close');
const menuButtons = [menuButton, closeButton].filter(Boolean);
// Keep utility controls in the header when the mobile menu opens.
const headerUtilities = document.createElement('div');
headerUtilities.className = 'mobile-header-utilities';
const utilityControls = [...document.querySelectorAll('.site-actions > .announcement-control, .site-actions > .header-theme')];
const utilityPositions = utilityControls.map(control => {
    const marker = document.createComment('header utility');
    control.before(marker);
    return marker;
});
if (header && utilityControls.length) {
    header.insertBefore(headerUtilities, menuButton);
    const mobileHeader = matchMedia('(max-width: 1000px)');
    const placeUtilities = () => utilityControls.forEach((control, index) => {
        if (mobileHeader.matches) headerUtilities.append(control);
        else utilityPositions[index].after(control);
    });
    placeUtilities();
    mobileHeader.addEventListener('change', placeUtilities);
}

function closeMenu() {
    if (!navigation) return;
    navigation.classList.remove('is-open');
    menuButtons.forEach(button => button.setAttribute('aria-expanded', 'false'));
    menuButton?.setAttribute('aria-label', 'Open navigation');
}

menuButton?.addEventListener('click', () => {
    const open = navigation.classList.toggle('is-open');
    menuButtons.forEach(button => button.setAttribute('aria-expanded', String(open)));
    menuButton.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
});

closeButton?.addEventListener('click', () => {
    closeMenu();
    menuButton?.focus();
});

navigation?.addEventListener('click', event => {
    const link = event.target.closest('.landing-navigation a[href="#courses"]');
    if (!link || !navigation.classList.contains('is-open')) return;

    closeMenu();
    const section = document.getElementById('courses');
    section?.setAttribute('tabindex', '-1');
    section?.focus({ preventScroll: true });
});

header?.addEventListener('keydown', event => {
    if (event.key === 'Escape' && navigation.classList.contains('is-open')) { closeMenu(); menuButton?.focus(); }
});

document.addEventListener('click', event => { if (header && !header.contains(event.target)) closeMenu(); });
matchMedia('(min-width: 1001px)').addEventListener('change', () => {
    const focused = navigation?.contains(document.activeElement);
    closeMenu();
    if (focused && matchMedia('(max-width: 1000px)').matches) menuButton?.focus();
});

function updateHeaderShadow() { header.classList.toggle('is-scrolled', window.scrollY > 8); }

window.addEventListener('scroll', updateHeaderShadow, { passive: true });

updateHeaderShadow();

const themeButton = document.querySelector('.header-theme');
if (themeButton) {
    document.body.classList.remove('dark-theme');
    try {
        localStorage.removeItem('smartwills.theme');
    } catch (error) {
        console.warn('Could not clear the saved theme preference.', error);
    }
    themeButton.disabled = true;
    themeButton.setAttribute('aria-pressed', 'false');
}

const profileButton = document.querySelector('.header-profile');
const profileDropdown = document.querySelector('.profile-dropdown');
if (profileButton && profileDropdown) {
    const closeProfile = () => {
        profileDropdown.hidden = true;
        profileButton.setAttribute('aria-expanded', 'false');
    };
    profileButton.addEventListener('click', () => {
        profileDropdown.hidden = !profileDropdown.hidden;
        profileButton.setAttribute('aria-expanded', String(!profileDropdown.hidden));
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.profile-control')) closeProfile();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !profileDropdown.hidden) {
            closeProfile();
            profileButton.focus();
        }
    });
    document.querySelector('.profile-control').addEventListener('focusout', event => {
        if (!event.currentTarget.contains(event.relatedTarget)) closeProfile();
    });
}

const announcementsButton = document.querySelector('.header-announcements');
const announcementsDropdown = document.querySelector('.announcement-dropdown');
if (announcementsButton && announcementsDropdown) {
    const closeAnnouncements = () => {
        announcementsDropdown.hidden = true;
        announcementsButton.setAttribute('aria-expanded', 'false');
    };
    announcementsButton.addEventListener('click', () => {
        announcementsDropdown.hidden = !announcementsDropdown.hidden;
        announcementsButton.setAttribute('aria-expanded', String(!announcementsDropdown.hidden));
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.announcement-control')) closeAnnouncements();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !announcementsDropdown.hidden) {
            closeAnnouncements();
            announcementsButton.focus();
        }
    });
}
