const assessmentForm = document.querySelector('[data-assessment-form]');
if (assessmentForm) {
    const type = assessmentForm.elements.type;
    const answer = assessmentForm.elements.answer;
    const updateOptions = () => {
        const isTrueFalse = type.value === 'tf';
        if (isTrueFalse && Number(answer.value) > 1) answer.value = '';
        for (const option of Array.from(answer.options).slice(3)) {
            option.disabled = isTrueFalse;
            option.hidden = isTrueFalse;
        }
        for (const field of assessmentForm.querySelectorAll('[data-extra-option]')) {
            field.hidden = isTrueFalse;
            const input = field.querySelector('input');
            input.disabled = isTrueFalse;
            input.required = !isTrueFalse;
        }
    };
    type.addEventListener('change', updateOptions);
    updateOptions();
}

for (const form of document.querySelectorAll('[data-deactivate-question]')) {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Deactivate this question? Existing attempts will be preserved.')) {
            event.preventDefault();
        }
    });
}

for (const form of document.querySelectorAll('[data-delete-question]')) {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Permanently delete this inactive question? Deletion is blocked if a learner attempt used it.')) {
            event.preventDefault();
        }
    });
}
