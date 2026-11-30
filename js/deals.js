// Deals page: search, filters, sorting and pages update the list without reloading the page.
const form = document.getElementById('filters');
const grid = document.getElementById('deals-grid');
const countEl = document.getElementById('result-count');
const emptyEl = document.getElementById('empty-state');
const pagerEl = document.getElementById('pagination');
const loader = document.getElementById('loader');
let timer, lastRequest = 0;

async function loadDeals(page) {
  const params = new URLSearchParams(new FormData(form));
  [...params.keys()].forEach((k) => { if (params.get(k) === '') params.delete(k); });
  if (page > 1) params.set('page', page);
  history.replaceState(null, '', '?' + params.toString());

  const mine = ++lastRequest;
  loader.hidden = false;
  try {
    const res = await fetch(BASE + '/api/deals.php?' + params.toString());
    if (!res.ok) throw new Error('bad status');
    const data = await res.json();
    if (mine !== lastRequest) return;           // an older answer arrived late, ignore it
    grid.innerHTML = data.html;
    pagerEl.innerHTML = data.pagination;
    countEl.textContent = data.total + (data.total === 1 ? ' deal found' : ' deals found');
    emptyEl.hidden = data.total > 0;
  } catch (e) {
    if (mine === lastRequest) toast('Could not load deals, please try again', 'error');
  } finally {
    if (mine === lastRequest) loader.hidden = true;
  }
}

form.addEventListener('submit', (e) => { e.preventDefault(); loadDeals(1); });
form.addEventListener('input', (e) => {
  if (e.target.type === 'search') { clearTimeout(timer); timer = setTimeout(() => loadDeals(1), 300); }
});
form.addEventListener('change', (e) => { if (e.target.tagName === 'SELECT') loadDeals(1); });
pagerEl.addEventListener('click', (e) => {
  const link = e.target.closest('[data-page]');
  if (!link) return;
  e.preventDefault();
  loadDeals(Number(link.dataset.page));
  window.scrollTo({ top: 0, behavior: 'smooth' });
});
