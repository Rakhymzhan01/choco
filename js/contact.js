// Contact form is sent with fetch, so the page stays where it is.
const contactForm = document.getElementById('contact-form');
const okBox = document.getElementById('contact-ok');
const counter = document.getElementById('message-count');
const msgBox = document.getElementById('message');

function updateCount() { counter.textContent = msgBox.value.length + ' / 2000'; }
msgBox.addEventListener('input', updateCount);
updateCount();

contactForm.addEventListener('submit', async (e) => {
  if (e.defaultPrevented) return;          // validate.js already stopped it
  e.preventDefault();
  const btn = contactForm.querySelector('button[type=submit]');
  btn.disabled = true;
  btn.textContent = 'Sending…';
  try {
    const res = await fetch(location.href, { method: 'POST', headers: { 'X-Requested-With': 'fetch' }, body: new FormData(contactForm) });
    const data = await res.json();
    if (data.ok) {
      okBox.textContent = data.message;
      okBox.hidden = false;
      contactForm.querySelectorAll('input[name=subject], textarea').forEach((f) => { f.value = ''; });
      updateCount();
      toast(data.message);
    } else {
      Object.entries(data.errors || {}).forEach(([name, text]) => showError(contactForm.elements[name], text));
      if (!data.errors) toast(data.error || 'Something went wrong', 'error');
    }
  } catch (err) {
    toast('Could not send the message, please try again', 'error');
  }
  btn.disabled = false;
  btn.textContent = 'Send message';
});
