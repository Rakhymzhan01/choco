// Client-side form validation. The server checks everything again, this just gives quick feedback.
const rules = {
  first_name: (v) => /^[\p{L}' -]{2,50}$/u.test(v) || 'Enter your first name (letters only).',
  last_name: (v) => /^[\p{L}' -]{2,50}$/u.test(v) || 'Enter your last name (letters only).',
  email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Enter a valid email address.',
  password: (v) => (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'At least 8 characters with a letter and a number.',
  new_password: (v) => (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'At least 8 characters with a letter and a number.',
  phone: (v) => v === '' || /^\+?[0-9 ()-]{10,18}$/.test(v) || 'Phone must have 10–18 digits.',
  dob: (v) => v === '' || v <= new Date().toISOString().slice(0, 10) || 'Date of birth cannot be in the future.',
  usage_date: (v) => (v !== '' && v >= new Date().toISOString().slice(0, 10)) || 'Choose today or a later date.',
  people: (v) => (v >= 1 && v <= 10) || 'From 1 to 10 people.',
  subject: (v) => v.length >= 3 || 'Subject is too short.',
  message: (v) => v.length >= 10 || 'Message must have at least 10 characters.',
  title: (v) => v.length >= 5 || 'Title is too short.',
};
const matches = { password2: 'password', new_password2: 'new_password' };

function showError(input, text) {
  const err = input.closest('.field').querySelector('.error');
  input.classList.toggle('invalid', !!text);
  if (err) { err.textContent = text; err.classList.toggle('show', !!text); }
}

function checkField(input) {
  const v = input.value.trim();
  let result = true;
  if (input.hasAttribute('required') && v === '') result = 'This field is required.';
  else if (input.name in matches) result = input.value === input.form.elements[matches[input.name]].value || 'Passwords do not match.';
  else if (input.name === 'password' && input.form.id === 'login-form') result = true;   // login: only check that it is filled
  else if (input.name in rules && (v !== '' || input.name === 'usage_date')) result = rules[input.name](input.name.startsWith('password') || input.name === 'new_password' ? input.value : v);
  showError(input, result === true ? '' : result);
  return result === true;
}

document.querySelectorAll('form[novalidate]').forEach((form) => {
  const fields = [...form.querySelectorAll('input:not([type=hidden]):not([disabled]), select, textarea')];
  form.addEventListener('submit', (e) => {
    const bad = fields.filter((f) => !checkField(f));
    if (bad.length) { e.preventDefault(); e.stopImmediatePropagation(); bad[0].focus(); toast('Please fix the highlighted fields', 'error'); }
  });
  fields.forEach((f) => f.addEventListener('blur', () => checkField(f)));
  fields.forEach((f) => f.addEventListener('input', () => { if (f.classList.contains('invalid')) checkField(f); }));
});

// register form: ask the server if the email is free (AJAX)
const regEmail = document.querySelector('#register-form #email');
if (regEmail) {
  const hint = document.getElementById('email-hint');
  regEmail.addEventListener('blur', async () => {
    if (!rules.email(regEmail.value.trim()) === true) return;
    hint.textContent = 'Checking…';
    try {
      const r = await (await fetch(BASE + '/api/check_email.php?email=' + encodeURIComponent(regEmail.value.trim()))).json();
      if (r.ok && !r.available) { hint.textContent = ''; showError(regEmail, 'This email is already registered.'); }
      else hint.textContent = r.ok ? '✓ Email is available' : '';
    } catch (e) { hint.textContent = ''; }
  });
}
