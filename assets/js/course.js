const tabs = [...document.querySelectorAll('[role="tab"]')];
const intakeInputs = [...document.querySelectorAll('input[name="intake_date"]')];
const intakeEnrol = document.querySelector('[data-intake-enrol]');
if (intakeInputs.length) {
    const updateIntake = () => {
        const selected = intakeInputs.find(input => input.checked && !input.disabled);
        if (intakeEnrol) intakeEnrol.disabled = !selected;
        document.querySelector('#intake-selection').textContent = selected
            ? `Selected intake: ${selected.dataset.label}`
            : 'No date selected — choose an intake above.';
    };
    intakeInputs.forEach(input => input.addEventListener('change', updateIntake));
    window.addEventListener('pageshow', updateIntake);
    updateIntake();
}

function activateTab(tab) {
    tabs.forEach(item => {
        const selected = item === tab;
        item.setAttribute('aria-selected', String(selected));
        item.tabIndex = selected ? 0 : -1;
        document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
    });
}

tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateTab(tab));
    tab.addEventListener('keydown', event => {
        let next;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        else return;
        event.preventDefault();
        activateTab(tabs[next]);
        tabs[next].focus();
    });
});
