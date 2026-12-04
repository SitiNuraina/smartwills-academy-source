// Keep native selects as the source of values and as a no-JavaScript fallback.
document.querySelectorAll('.course-filters select, select[data-custom-dropdown]').forEach(select => {
    const label = document.querySelector(`label[for="${select.id}"]`);
    const wrapper = document.createElement('div');
    wrapper.className = select.hasAttribute('data-custom-dropdown') ? 'filter-dropdown region-dropdown' : 'filter-dropdown';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'filter-trigger';
    trigger.id = `${select.id}-trigger`;
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    const value = document.createElement('span');
    trigger.append(value);
    const list = document.createElement('div');
    list.className = 'filter-options';
    list.id = `${select.id}-options`;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', label.textContent);
    list.hidden = true;
    trigger.setAttribute('aria-controls', list.id);
    label.id = `${select.id}-label`;
    trigger.setAttribute('aria-labelledby', `${label.id} ${trigger.id}`);
    const options = [...select.options].map((option, index) => {
        const item = document.createElement('div');
        item.id = `${select.id}-option-${index}`;
        item.className = 'filter-option';
        item.setAttribute('role', 'option');
        if (option.disabled) item.setAttribute('aria-disabled', 'true');
        item.textContent = option.textContent;
        item.addEventListener('pointerdown', event => event.preventDefault());
        item.addEventListener('click', () => choose(index));
        list.append(item);
        return item;
    });
    let active = select.selectedIndex;
    let search = '';
    let lastKey = 0;
    const enabledIndices = options.map((option, index) => select.options[index].disabled ? -1 : index).filter(index => index >= 0);
    function highlight(index) {
        active = enabledIndices.includes(index) ? index : enabledIndices[0];
        options.forEach((option, i) => option.classList.toggle('is-highlighted', i === active));
        if (active !== undefined) {
            trigger.setAttribute('aria-activedescendant', options[active].id);
            options[active].scrollIntoView({ block: 'nearest' });
        }
    }
    function close() {
        list.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
    }
    function sync() {
        value.textContent = select.selectedOptions[0].textContent;
        options.forEach((option, i) => option.setAttribute('aria-selected', String(i === select.selectedIndex && !select.options[i].disabled)));
        trigger.removeAttribute('aria-invalid');
        const error = document.getElementById(`${select.id}-error`);
        if (error) error.hidden = true;
        close();
    }
    function open() {
        document.dispatchEvent(new CustomEvent('filter-dropdown-open', { detail: trigger }));
        list.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        highlight(select.selectedIndex);
    }
    function choose(index) {
        if (select.options[index].disabled) return;
        select.selectedIndex = index;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        trigger.focus();
    }
    if (select.required) {
        select.required = false;
        trigger.setAttribute('aria-required', 'true');
        const error = document.getElementById(`${select.id}-error`);
        if (error) trigger.setAttribute('aria-describedby', error.id);
        select.form?.addEventListener('submit', event => {
            if (select.value) return;
            event.preventDefault();
            trigger.setAttribute('aria-invalid', 'true');
            const error = document.getElementById(`${select.id}-error`);
            if (error) error.hidden = false;
            trigger.focus();
        });
    }
    trigger.addEventListener('click', () => list.hidden ? open() : close());
    trigger.addEventListener('keydown', event => {
        if (event.key === 'Tab') { close(); return; }
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            if (list.hidden) { open(); return; }
            if (event.key === 'Enter' || event.key === ' ') { choose(active); return; }
            const activePosition = enabledIndices.indexOf(active);
            const nextPosition = event.key === 'Home' ? 0 : event.key === 'End' ? enabledIndices.length - 1 : (activePosition + (event.key === 'ArrowDown' ? 1 : -1) + enabledIndices.length) % enabledIndices.length;
            highlight(enabledIndices[nextPosition]);
        } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            if (list.hidden) open();
            search = Date.now() - lastKey > 700 ? event.key : search + event.key;
            lastKey = Date.now();
            const index = enabledIndices.find(index => options[index].textContent.toLowerCase().startsWith(search.toLowerCase()));
            if (index >= 0) highlight(index);
        }
    });
    trigger.addEventListener('blur', close);
    document.addEventListener('pointerdown', event => { if (!wrapper.contains(event.target)) close(); });
    document.addEventListener('filter-dropdown-open', event => { if (event.detail !== trigger) close(); });
    select.addEventListener('change', sync);
    select.after(wrapper);
    wrapper.append(trigger, list);
    label.htmlFor = trigger.id;
    select.hidden = true;
    sync();
});
