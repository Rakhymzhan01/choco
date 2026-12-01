// Shared by every page: menu, toasts, confirm dialogs, and the cart / favorite buttons.
const BASE = document.body.dataset.base;
const CSRF = document.body.dataset.csrf;

function toast(text, type) {
  const box = document.getElementById('toasts');
  const t = document.createElement('div');
  t.className = 'toast toast-' + (type || 'success');
  t.textContent = text;
  box.appendChild(t);
  setTimeout(() => t.classList.add('hide'), 2800);
  setTimeout(() => t.remove(), 3200);
}

// POST to one of the /api endpoints and read the JSON answer
async function postJSON(url, data) {
  const body = new URLSearchParams(data);
  try {
    const res = await fetch(BASE + url, { method: 'POST', headers: { 'X-CSRF': CSRF }, body });
    const json = await res.json();
    if (res.status === 401) { location.href = BASE + '/login.php?next=' + encodeURIComponent(location.pathname + location.search); }
    return json;
  } catch (e) {
    return { ok: false, error: 'No connection to the server' };
  }
}

function setCartBadge(count) {
  const badge = document.getElementById('cart-badge');
  if (!badge) return;
  badge.textContent = count;
  badge.hidden = count === 0;
}

document.getElementById('nav-toggle').addEventListener('click', (e) => {
  const open = document.getElementById('nav-links').classList.toggle('open');
  e.currentTarget.setAttribute('aria-expanded', open);
  e.currentTarget.textContent = open ? '✕' : '☰';
});

// forms with data-confirm ask first
document.addEventListener('submit', (e) => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) e.preventDefault();
});

// buttons are used on cards that are added later by search, so listen on the document
document.addEventListener('click', async (e) => {
  const add = e.target.closest('[data-add-cart]');
  if (add) {
    const qtyBox = add.dataset.qtyFrom ? document.getElementById(add.dataset.qtyFrom) : null;
    add.disabled = true;
    const r = await postJSON('/api/cart.php', { action: 'add', deal_id: add.dataset.addCart, qty: qtyBox ? qtyBox.value : 1 });
    add.disabled = false;
    if (r.ok && add.dataset.go) { location.href = BASE + '/' + add.dataset.go; return; }   // "Buy" goes straight to the cart
    if (r.ok) { setCartBadge(r.count); toast('Added to cart'); } else toast(r.error, 'error');
    return;
  }
  const reveal = e.target.closest('[data-reveal]');
  if (reveal) {
    const link = document.createElement('a');
    link.href = 'tel:' + reveal.dataset.reveal.replace(/[^+0-9]/g, '');
    link.textContent = reveal.dataset.reveal;
    reveal.replaceWith(link);
    return;
  }
  const fav = e.target.closest('[data-fav]');
  if (fav) {
    const r = await postJSON('/api/favorite.php', { deal_id: fav.dataset.fav });
    if (r.ok) {
      fav.classList.toggle('on', r.favorite);
      fav.setAttribute('aria-pressed', r.favorite);
      if (!('icon' in fav.dataset)) fav.textContent = r.favorite ? '♥' : '♡';   // card bookmarks keep their icon
      toast(r.favorite ? 'Saved to favorites' : 'Removed from favorites', 'info');
    } else toast(r.error, 'error');
  }
});

// deal rows on the home page scroll sideways; the arrows move by one card and hide at the ends
document.querySelectorAll('.deal-row').forEach((row) => {
  const track = row.querySelector('.row-track');
  const prev = row.querySelector('.row-arrow.prev');
  const next = row.querySelector('.row-arrow.next');
  const step = () => track.firstElementChild.getBoundingClientRect().width + 30;
  const update = () => {
    prev.hidden = track.scrollLeft < 5;
    next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 5;
  };
  prev.addEventListener('click', () => track.scrollBy({ left: -step() }));
  next.addEventListener('click', () => track.scrollBy({ left: step() }));
  track.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
});
