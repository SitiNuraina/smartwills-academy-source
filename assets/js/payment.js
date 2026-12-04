const providerSelect = document.querySelector('#payment-provider');
if (providerSelect) {
  const groups = [...providerSelect.querySelectorAll('optgroup')].map(group => group.cloneNode(true));
  const savedProviders = {};
  let activeMethod = document.querySelector('[name="method"]:checked').value;
  savedProviders[activeMethod] = providerSelect.value;
  const label = document.querySelector('label[for="payment-provider"]');
  const picker = document.createElement('div');
  picker.className = 'provider-picker';
  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.id = 'provider-trigger';
  trigger.className = 'provider-trigger';
  trigger.setAttribute('role', 'combobox');
  trigger.setAttribute('aria-haspopup', 'listbox');
  trigger.setAttribute('aria-expanded', 'false');
  trigger.setAttribute('aria-controls', 'provider-options');
  trigger.setAttribute('aria-describedby', 'payment-demo-note');
  label.id = 'provider-label';
  trigger.setAttribute('aria-labelledby', 'provider-label provider-value');
  const valueText = document.createElement('span');
  valueText.id = 'provider-value';
  const arrow = document.createElement('span');
  arrow.className = 'provider-chevron';
  arrow.setAttribute('aria-hidden', 'true');
  trigger.append(valueText, arrow);
  const list = document.createElement('div');
  list.id = 'provider-options';
  list.className = 'provider-options';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-labelledby', 'provider-label');
  list.hidden = true;
  picker.append(trigger, list);
  providerSelect.after(picker);
  // Keep the native select as the submitted value and fallback without JavaScript.
  providerSelect.hidden = true;
  label.htmlFor = trigger.id;
  let highlighted = 0;
  function highlight(index) {
    const options = [...list.children];
    highlighted = (index + options.length) % options.length;
    options.forEach((option, i) => option.classList.toggle('is-highlighted', i === highlighted));
    trigger.setAttribute('aria-activedescendant', options[highlighted].id);
    options[highlighted].scrollIntoView({ block: 'nearest' });
  }
  function close() {
    list.hidden = true;
    trigger.setAttribute('aria-expanded', 'false');
    trigger.removeAttribute('aria-activedescendant');
  }
  function sync() {
    valueText.textContent = providerSelect.selectedOptions[0]?.textContent || 'Choose a provider';
    savedProviders[activeMethod] = providerSelect.value;
    [...list.children].forEach((option, i) => {
      const selected = providerSelect.options[i].value === providerSelect.value;
      option.setAttribute('aria-selected', String(selected));
      option.classList.toggle('is-selected', selected);
    });
  }
  function choose(index) {
    providerSelect.selectedIndex = index;
    providerSelect.dispatchEvent(new Event('change', { bubbles: true }));
    close();
    trigger.focus();
  }
  function open() {
    list.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    highlight(Math.max(0, providerSelect.selectedIndex));
  }
  trigger.addEventListener('click', () => list.hidden ? open() : close());
  trigger.addEventListener('keydown', event => {
    if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' ', 'Escape'].includes(event.key)) {
      event.preventDefault();
      if (event.key === 'Escape') { close(); return; }
      if (event.key === 'Enter' || event.key === ' ') {
        if (list.hidden) open(); else choose(highlighted);
        return;
      }
      if (list.hidden) { open(); return; }
      highlight(event.key === 'Home' ? 0 : event.key === 'End' ? list.children.length - 1 : highlighted + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Tab') close();
    else if (event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
      const index = [...providerSelect.options].findIndex(option => option.textContent.toLowerCase().startsWith(event.key.toLowerCase()));
      if (index !== -1) { open(); highlight(index); }
    }
  });
  document.addEventListener('click', event => { if (!picker.contains(event.target)) close(); });
  document.addEventListener('focusin', event => { if (!picker.contains(event.target)) close(); });
  providerSelect.addEventListener('change', sync);
  function updateProviders() {
    savedProviders[activeMethod] = providerSelect.value;
    const method = document.querySelector('[name="method"]:checked').value;
    const group = groups.find(group => group.dataset.method === method);
    providerSelect.replaceChildren(...[...group.querySelectorAll('option')].map(option => option.cloneNode(true)));
    if ([...providerSelect.options].some(option => option.value === savedProviders[method])) providerSelect.value = savedProviders[method];
    activeMethod = method;
    label.textContent = { fpx: 'Select your bank', card: 'Card type', ewallet: 'Select your e-wallet' }[method];
    list.replaceChildren();
    [...providerSelect.options].forEach((option, index) => {
      const item = document.createElement('div');
      item.id = `provider-option-${index}`;
      item.className = 'provider-option';
      item.setAttribute('role', 'option');
      item.textContent = option.textContent;
      item.addEventListener('click', () => choose(index));
      item.addEventListener('pointermove', () => highlight(index));
      list.append(item);
    });
    close();
    sync();
    const fields = document.querySelector('#demo-card-fields');
    fields.hidden = method !== 'card';
    fields.disabled = method !== 'card';
    if (method !== 'card') fields.querySelectorAll('input').forEach(input => { input.value = ''; });
  }
  document.querySelectorAll('[name="method"]').forEach(input => input.addEventListener('change', updateProviders));
  updateProviders();
  document.querySelector('#card-number').addEventListener('input', event => {
    event.target.value = event.target.value.replace(/\D/g, '').slice(0, 16).replace(/(.{4})/g, '$1 ').trim();
    if (event.target.value.startsWith('5555')) providerSelect.value = 'Demo Mastercard';
    else if (event.target.value.startsWith('4242')) providerSelect.value = 'Demo Visa';
    sync();
  });
  document.querySelector('#card-expiry').addEventListener('input', event => {
    const digits = event.target.value.replace(/\D/g, '').slice(0, 4);
    event.target.value = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
  });
  providerSelect.form.addEventListener('submit', () => {
    close();
    const button = providerSelect.form.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = 'Processing demo payment…';
  });
}
