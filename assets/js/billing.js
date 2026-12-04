(() => {
    'use strict';

    const uppercase = input => {
        const start = input.selectionStart;
        const end = input.selectionEnd;
        const value = input.value;
        input.value = value.toLocaleUpperCase();
        if (start !== null && end !== null) {
            input.setSelectionRange(
                value.slice(0, start).toLocaleUpperCase().length,
                value.slice(0, end).toLocaleUpperCase().length
            );
        }
    };

    document.querySelectorAll('input[name^="billing_"]').forEach(input => {
        uppercase(input);
        input.addEventListener('input', () => uppercase(input));
    });
})();
