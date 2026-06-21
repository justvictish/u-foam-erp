// Only runs meaningfully on cart.php, but safe to load everywhere.

document.addEventListener('click', async (e) => {
  const removeBtn = e.target.closest('.cart-remove-btn');
  if (removeBtn) {
    const cartId = removeBtn.dataset.cartId;
    const row = document.getElementById('cart-row-' + cartId);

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
    }
  }
});

document.addEventListener('change', async (e) => {
  const qtyInput = e.target.closest('.cart-qty-input');
  if (!qtyInput) return;

  const cartId = qtyInput.dataset.cartId;
  const unitPrice = parseFloat(qtyInput.dataset.unitPrice);
  let quantity = parseInt(qtyInput.value) || 1;

  const res = await fetch(BASE_URL + '/ajax/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'update', cart_id: cartId, quantity })
  });
  const data = await res.json();

  if (data.success) {
    qtyInput.value = data.quantity;
    const lineTotalEl = document.getElementById('line-total-' + cartId);
    if (lineTotalEl) {
      lineTotalEl.textContent = formatNairaJS(unitPrice * data.quantity);
    }
    updateCartBadge(data.cart_count);
    recalculateCartTotals();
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
