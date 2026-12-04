(() => {
    const password = document.getElementById('password');
    document.querySelectorAll('.password-toggle').forEach(toggle => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!input) return;
        const label = input.id === 'password_confirmation' ? 'confirm password' : 'password';
        toggle.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(visible));
            toggle.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${label}`);
            input.focus();
        });
    });
    if (!password) return;
    const capsWarning = document.getElementById('password_caps_warning');

    if (document.getElementById('signup_form')) {
        const passwordHelp = document.getElementById('password_help');
        const confirmation = document.getElementById('password_confirmation');
        const matchMessage = document.getElementById('password_match');
        const validateConfirmation = () => {
            if (!confirmation || !matchMessage) return;
            const filled = confirmation.value.length > 0;
            const matches = filled && confirmation.value === password.value;
            matchMessage.hidden = !filled;
            matchMessage.textContent = filled ? (matches ? '✓ Passwords match' : 'Passwords do not match.') : '';
            matchMessage.classList.toggle('is-matched', matches);
            confirmation.classList.toggle('has-error', filled && !matches);
            confirmation.setAttribute('aria-invalid', String(filled && !matches));
            confirmation.setCustomValidity(filled && !matches ? 'Your passwords do not match.' : '');
        };
        const validatePassword = () => {
            if (passwordHelp) passwordHelp.hidden = password.value.length === 0;
            const length = Array.from(password.value).length;
            const rules = {
                length: length >= 8 && length <= 12,
                uppercase: /[A-Z]/.test(password.value),
                lowercase: /[a-z]/.test(password.value),
                symbol: /[\p{P}\p{S}]/u.test(password.value),
            };
            passwordHelp?.querySelectorAll('[data-rule]').forEach(item => {
                const met = rules[item.dataset.rule];
                item.classList.toggle('is-met', met);
                item.querySelector('[aria-hidden]').textContent = met ? '✓' : '○';
                item.querySelector('.rule-status').textContent = met ? 'Met: ' : 'Not met: ';
            });
            const valid = Object.values(rules).every(Boolean);
            password.setCustomValidity(password.value && !valid ? 'Use 8–12 characters with an uppercase letter, a lowercase letter, and a symbol.' : '');
            validateConfirmation();
        };
        password.addEventListener('input', validatePassword);
        password.addEventListener('change', validatePassword);
        confirmation?.addEventListener('input', validateConfirmation);
        confirmation?.addEventListener('change', validateConfirmation);
        validatePassword();
        window.addEventListener('pageshow', validatePassword);
    }

    if (capsWarning) {
        const updateCapsWarning = event => {
            capsWarning.hidden = !event.getModifierState?.('CapsLock');
        };
        password.addEventListener('keydown', updateCapsWarning);
        password.addEventListener('keyup', updateCapsWarning);
        password.addEventListener('blur', () => { capsWarning.hidden = true; });
    }
})();
