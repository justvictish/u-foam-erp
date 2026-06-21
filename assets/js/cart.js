// Runs on cart.php (full cart page). Loaded everywhere but no-ops if elements absent.

document.addEventListener('click', async (e) => {
  const removeBtn = e.target.closest('.cart-remove-btn');
  if (!removeBtn) return;

  const cartId = removeBtn.dataset.cartId;
  const row = document.getElementById('cart-row-' + cartId);
  removeBtn.disabled = true;

  try {
    const res = await fetch(BASE_URL + '/ajax/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'remove', cart_id: cartId })
    });
    const data = await res.json();

    if (data.success) {
      row?.remove();
      updateCartBadge(data.cart_count);
      recalculateCartTotals();
      if (data.cart_count === 0) location.reload();
    } else {
      showToast(data.error || 'Could not remove item.', 'danger');
      removeBtn.disabled = false;
    }
  } catch (err) {
    showToast('Network error. Please try again.', 'danger');
    removeBtn.disabled = false;
  }
});

document.addEventListener('change', async (e) => {
  const qtyInput = e.target.closest('.cart-qty-input');
  if (!qtyInput) return;

  const cartId = qtyInput.dataset.cartId;
  const unitPrice = parseFloat(qtyInput.dataset.unitPrice);
  // Remember the value before this change so we can revert cleanly on failure
  const previousQty = qtyInput.dataset.lastGoodQty || qtyInput.defaultValue || 1;
  let quantity = parseInt(qtyInput.value) || 1;

  qtyInput.disabled = true;

  try {
    const res = await fetch(BASE_URL + '/ajax/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'update', cart_id: cartId, quantity })
    });
    const data = await res.json();

    if (data.success) {
      qtyInput.value = data.quantity;
      qtyInput.dataset.lastGoodQty = data.quantity;
      const lineTotalEl = document.getElementById('line-total-' + cartId);
      if (lineTotalEl) {
        lineTotalEl.textContent = formatNairaJS(unitPrice * data.quantity);
      }
      updateCartBadge(data.cart_count);
      recalculateCartTotals();
      if (data.quantity !== quantity) {
        showToast(`Quantity adjusted to ${data.quantity} (limited stock).`, 'warning');
      }
    } else {
      // BUG FIX: previously this branch did nothing — the input kept the user's
      // typed value even though the server rejected it, silently desyncing the UI.
      qtyInput.value = previousQty;
      showToast(data.error || 'Could not update quantity.', 'danger');
    }
  } catch (err) {
    qtyInput.value = previousQty;
    showToast('Network error. Please try again.', 'danger');
  } finally {
    qtyInput.disabled = false;
  }
});

function formatNairaJS(amount) {
  return '₦' + amount.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function recalculateCartTotals() {
  let subtotal = 0;
  document.querySelectorAll('.cart-qty-input').forEach(input => {
    const unitPrice = parseFloat(input.dataset.unitPrice);
    subtotal += unitPrice * parseInt(input.value);
  });
  const subtotalEl = document.getElementById('cartSubtotal');
  if (subtotalEl) subtotalEl.textContent = formatNairaJS(subtotal);
}
