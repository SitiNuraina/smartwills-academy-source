const courseCards = [...document.querySelectorAll('[data-course-panel]')];
const coursePanels = [...document.querySelectorAll('.course-details')];

courseCards.forEach(card => {
    card.addEventListener('click', () => {
        const panelId = card.dataset.coursePanel;
        const panel = document.getElementById(panelId);
        const shouldOpen = card.getAttribute('aria-expanded') !== 'true';

        courseCards.forEach(item => item.setAttribute('aria-expanded', 'false'));
        coursePanels.forEach(item => {
            item.hidden = true;
        });

        if (!shouldOpen || !panel) return;
        card.setAttribute('aria-expanded', 'true');
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
});

document.querySelectorAll('[data-close-course-details]').forEach(button => {
    button.addEventListener('click', () => {
        const panel = button.closest('.course-details');
        if (!panel) return;
        panel.hidden = true;
        courseCards.forEach(card => {
            if (card.dataset.coursePanel === panel.id) {
                card.setAttribute('aria-expanded', 'false');
            }
        });
    });

    const pathwayButtons = [...document.querySelectorAll('[data-pathway-select]')];
    const pathwayContent = [...document.querySelectorAll('[data-pathway-content]')];

    pathwayButtons.forEach(button => {
        button.addEventListener('click', () => {
            const selectedPathway = button.dataset.pathwaySelect;

            pathwayButtons.forEach(item => {
                const isSelected = item === button;
                item.classList.toggle('is-active', isSelected);
                item.setAttribute('aria-pressed', String(isSelected));
            });

            pathwayContent.forEach(content => {
                content.hidden = content.dataset.pathwayContent !== selectedPathway;
            });
        });
    });
});

// Country buttons and the central switch share one selected pathway.
const pathwaySelector = document.querySelector('.pathway-selector');
if (pathwaySelector) {
    const toggle = pathwaySelector.querySelector('.pathway-toggle');
    const buttons = [...pathwaySelector.querySelectorAll('[data-pathway]')];
    const selectPathway = malaysia => {
        const country = malaysia ? 'Malaysia' : 'Singapore';
        const code = malaysia ? 'CSPM' : 'CSPS';
        toggle?.setAttribute('aria-checked', String(malaysia));
        buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.pathway === country)));
        document.querySelector('[data-pathway-code]').textContent = code;
        document.querySelector('[data-pathway-description]').textContent = 'Choose ' + code + ' and finish the registration process';
        const link = document.querySelector('[data-pathway-link]');
        link.href = malaysia ? link.dataset.malaysiaHref : link.dataset.singaporeHref;
        document.querySelector('.pathway-announcement').textContent = country + ' pathway selected. Enroll ' + code + '.';
    };
    buttons.forEach(button => button.addEventListener('click', () => selectPathway(button.dataset.pathway === 'Malaysia')));
    toggle?.addEventListener('click', () => selectPathway(toggle.getAttribute('aria-checked') !== 'true'));
    pathwaySelector.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        const malaysia = event.key === 'ArrowRight';
        selectPathway(malaysia);
        buttons[malaysia ? 1 : 0].focus();
    });
}

const benefitsDialog = document.querySelector('#csps-benefits');
if (benefitsDialog) {
    document.querySelectorAll('[data-csps-benefits]').forEach(button => button.addEventListener('click', () => benefitsDialog.showModal()));
    benefitsDialog.querySelector('[data-close-benefits]').addEventListener('click', () => benefitsDialog.close());
    benefitsDialog.addEventListener('click', event => { if (event.target === benefitsDialog) { const bounds = benefitsDialog.getBoundingClientRect(); if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) benefitsDialog.close(); } });
}

const contact = document.querySelector('.landing-contact');
if (contact) {
    const picker = contact.querySelector('.contact-region-picker');
    const buttons = [...picker.querySelectorAll('[data-contact-region]')];
    const panels = [...contact.querySelectorAll('[data-contact-panel]')];
    const form = contact.querySelector('.contact-form');
    const region = form.elements.region;

    function selectContactRegion(code) {
        buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.contactRegion === code)));
        panels.forEach(panel => { panel.hidden = panel.dataset.contactPanel !== code; });
        region.value = code;
    }

    buttons.forEach(button => button.addEventListener('click', () => selectContactRegion(button.dataset.contactRegion)));
    region.addEventListener('change', () => selectContactRegion(region.value));
    form.addEventListener('submit', event => {
        event.preventDefault();
        const fields = new FormData(form);
        const recipient = panels.find(panel => panel.dataset.contactPanel === region.value).dataset.email;
        const subject = encodeURIComponent(fields.get('subject'));
        const body = [
            'Name: ' + fields.get('name').trim(),
            'Email: ' + fields.get('email').trim(),
            'Phone: ' + fields.get('phone').trim(),
            'Region: ' + region.options[region.selectedIndex].text,
            '',
            fields.get('message').trim()
        ].join('\r\n');
        window.location.href = 'mailto:' + recipient + '?subject=' + subject + '&body=' + encodeURIComponent(body);
    });

    selectContactRegion(region.value);
    picker.hidden = false;
    form.hidden = false;
}
