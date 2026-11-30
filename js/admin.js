// Admin: change a booking status without reloading
document.querySelectorAll('.status-select').forEach((sel) => {
  sel.dataset.before = sel.value;
  sel.addEventListener('change', async () => {
    if (!confirm('Change the status of booking #' + sel.dataset.order + ' to ' + sel.value + '?')) { sel.value = sel.dataset.before; return; }
    sel.disabled = true;
    const r = await postJSON('/api/order_status.php', { order_id: sel.dataset.order, status: sel.value });
    sel.disabled = false;
    if (r.ok) { sel.dataset.before = sel.value; toast('Status updated'); } else { sel.value = sel.dataset.before; toast(r.error, 'error'); }
  });
});
