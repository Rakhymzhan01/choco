// Cart page: change quantity or remove an item, the totals update without a reload.
const list = document.getElementById('cart-list');
const totalEl = document.getElementById('cart-total');

function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸'; }

function showTotals(r) {
  setCartBadge(r.count);
  totalEl.textContent = r.total_text;
  if (r.count === 0) {
    document.querySelector('.cart-grid').hidden = true;
    document.getElementById('cart-empty').hidden = false;
  }
}

list.addEventListener('change', async (e) => {
  if (!e.target.classList.contains('qty-select')) return;
  const row = e.target.closest('.cart-item');
  const r = await postJSON('/api/cart.php', { action: 'set', deal_id: row.dataset.deal, qty: e.target.value });
  if (r.ok) { showTotals(r); toast('Quantity updated', 'info'); } else toast(r.error, 'error');
});

list.addEventListener('click', async (e) => {
  if (!e.target.classList.contains('remove-btn')) return;
  const row = e.target.closest('.cart-item');
  if (!confirm('Remove this item from the cart?')) return;
  const r = await postJSON('/api/cart.php', { action: 'remove', deal_id: row.dataset.deal });
  if (r.ok) { row.remove(); showTotals(r); toast('Item removed', 'info'); } else toast(r.error, 'error');
});
