(() => {
    'use strict';

    const tablists = [...document.querySelectorAll('[role="tablist"]')];
    const tabGroups = tablists.map(tablist => [...tablist.querySelectorAll('[role="tab"][aria-controls]')]);
    const activateTab = (tabs, tab) => {
        tabs.forEach(candidate => {
            const selected = candidate === tab;
            candidate.setAttribute('aria-selected', String(selected));
            candidate.tabIndex = selected ? 0 : -1;
            document.getElementById(candidate.getAttribute('aria-controls')).hidden = !selected;
        });
        const headingId = tab.closest('[role="tablist"]').dataset.headingTarget;
        if (headingId) document.getElementById(headingId).textContent = tab.textContent.trim();
    };

    tablists.forEach((tablist, groupIndex) => {
        const tabs = tabGroups[groupIndex];
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tabs, tab));
            tab.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                const nextIndex = event.key === 'Home' ? 0
                    : event.key === 'End' ? tabs.length - 1
                        : (index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length;
                tabs[nextIndex].focus();
                activateTab(tabs, tabs[nextIndex]);
            });
        });
    });

    const setEditorVisible = (name, visible) => {
        const form = document.getElementById(
            name === 'profile' ? 'profile-edit-form'
                : name === 'address' ? 'billing-edit-form'
                    : 'password-change-form',
        );
        const panel = form.closest('[role="tabpanel"]');
        form.hidden = !visible;
        panel.querySelectorAll('.profile-inline-edit-toggle, .profile-inline-edit-summary, .profile-details, .profile-billing-summary, .profile-tab-summary')
            .forEach(summary => { summary.hidden = visible; });
    };
    document.querySelectorAll('[data-toggle-editor]').forEach(button => {
        button.addEventListener('click', () => setEditorVisible(button.dataset.toggleEditor, true));
    });
    document.querySelectorAll('[data-cancel-editor]').forEach(button => {
        button.addEventListener('click', () => setEditorVisible(button.dataset.cancelEditor, false));
    });

    document.querySelectorAll('.profile-password-toggle').forEach(passwordToggle => {
        const input = document.getElementById(passwordToggle.getAttribute('aria-controls'));
        if (!input) return;
        passwordToggle.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(visible));
            passwordToggle.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${input.name === 'current_password' ? 'current password' : input.name === 'new_password' ? 'new password' : 'confirm new password'}`);
        });
    });
})();
