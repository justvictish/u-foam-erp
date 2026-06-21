// ===================== Navbar scroll state =====================
const mainNavbar = document.getElementById('mainNavbar');
if (mainNavbar) {
  window.addEventListener('scroll', () => {
    mainNavbar.classList.toggle('is-scrolled', window.scrollY > 20);
  }, { passive: true });
}

// ===================== Comfort Stack ambient parallax =====================
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const comfortStack = document.querySelector('.comfort-stack');

if (comfortStack && !prefersReducedMotion && window.matchMedia('(pointer: fine)').matches) {
  const slabs = comfortStack.querySelectorAll('.stack-slab');
  comfortStack.addEventListener('mousemove', (e) => {
    const rect = comfortStack.getBoundingClientRect();
    const px = (e.clientX - rect.left) / rect.width - 0.5;
    const py = (e.clientY - rect.top) / rect.height - 0.5;
    slabs.forEach((slab, i) => {
      const depth = (i + 1) * 5;
      slab.style.setProperty('--px', `${(px * depth).toFixed(2)}px`);
      slab.style.setProperty('--py', `${(py * depth).toFixed(2)}px`);
    });
  });
  comfortStack.addEventListener('mouseleave', () => {
    slabs.forEach(slab => {
      slab.style.setProperty('--px', '0px');
      slab.style.setProperty('--py', '0px');
    });
  });
}

// ===================== Add to Cart =====================
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.add-to-cart-btn');
  if (!btn) return;

  const productId = btn.dataset.productId;
  let quantity = 1;

  if (btn.dataset.useQtyInput) {
    const qtyInput = document.getElementById('productQty');
    if (qtyInput) quantity = parseInt(qtyInput.value) || 1;
  }

  btn.disabled = true;
  const originalText = btn.innerHTML;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Adding...';

  try {
    const res = await fetch(BASE_URL + '/ajax/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', product_id: productId, quantity })
    });
    const data = await res.json();

    if (data.success) {
      updateCartBadge(data.cart_count);
      showToast('Added to cart!', 'success');
      btn.classList.add('is-added');
      btn.innerHTML = '<i class="fas fa-check"></i> Added';
      setTimeout(() => {
        btn.classList.remove('is-added');
        btn.innerHTML = originalText;
        btn.disabled = false;
      }, 1100);
      return;
    } else if (data.error === 'login_required') {
      window.location.href = BASE_URL + '/auth/login.php';
      return;
    } else {
      showToast(data.error || 'Could not add to cart.', 'danger');
    }
  } catch (err) {
    showToast('Network error. Please try again.', 'danger');
  }
  btn.disabled = false;
  btn.innerHTML = originalText;
});

function updateCartBadge(count) {
  let badge = document.querySelector('.cart-badge');
  const cartLink = document.getElementById('cartTriggerLink') || document.querySelector('a[href*="cart.php"]');
  if (!cartLink) return;

  if (!badge) {
    badge = document.createElement('span');
    badge.className = 'badge rounded-pill bg-danger cart-badge';
    cartLink.appendChild(badge);
  }
  badge.textContent = count;
  badge.style.display = count > 0 ? 'inline-block' : 'none';
}

// ===================== Toast Notifications =====================
function showToast(message, type = 'success') {
  const container = document.getElementById('toastContainer') || createToastContainer();
  const toastEl = document.createElement('div');
  toastEl.className = `toast align-items-center text-white bg-${type} border-0`;
  toastEl.setAttribute('role', 'alert');
  toastEl.innerHTML = `
    <div class="d-flex">
      <div class="toast-body">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  container.appendChild(toastEl);
  const toast = new bootstrap.Toast(toastEl, { delay: 2500 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

function createToastContainer() {
  const div = document.createElement('div');
  div.id = 'toastContainer';
  div.className = 'toast-container position-fixed bottom-0 end-0 p-3';
  div.style.zIndex = 1080;
  document.body.appendChild(div);
  return div;
}

// ===================== Live Search =====================
const navSearchInput = document.getElementById('navSearchInput');
const suggestionsBox = document.getElementById('searchSuggestions');
let searchTimeout;
let latestSearchQuery = '';

if (navSearchInput && suggestionsBox) {
  navSearchInput.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    const query = navSearchInput.value.trim();
    latestSearchQuery = query;

    if (query.length < 2) {
      suggestionsBox.innerHTML = '';
      return;
    }

    // Loading shimmer while we wait
    suggestionsBox.innerHTML = `
      <div class="search-loading-row"><div class="shimmer-block" style="width:36px;height:36px;"></div><div class="shimmer-block" style="flex:1;height:14px;"></div></div>
      <div class="search-loading-row"><div class="shimmer-block" style="width:36px;height:36px;"></div><div class="shimmer-block" style="flex:1;height:14px;"></div></div>
    `;

    searchTimeout = setTimeout(async () => {
      const queryAtFetchTime = query;
      try {
        const res = await fetch(BASE_URL + '/ajax/search.php?q=' + encodeURIComponent(query));
        const results = await res.json();
        // Ignore stale responses — the input may have changed while this was in flight
        if (queryAtFetchTime === latestSearchQuery) {
          renderSuggestions(results);
        }
      } catch (err) {
        if (queryAtFetchTime === latestSearchQuery) {
          suggestionsBox.innerHTML = '';
        }
      }
    }, 300);
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('#navSearchForm')) {
      suggestionsBox.innerHTML = '';
    }
  });
}

function renderSuggestions(results) {
  if (!results.length) {
    suggestionsBox.innerHTML = '<div class="p-3 text-center small text-muted">No products found</div>';
    return;
  }
  suggestionsBox.innerHTML = results.map(p => `
    <a href="${BASE_URL}/product-detail.php?slug=${encodeURIComponent(p.slug)}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
      <img src="${p.image_url}" style="width:36px;height:36px;object-fit:cover;border-radius:4px;" loading="lazy">
      <span class="flex-grow-1 small">${p.name}</span>
      <span class="small fw-bold mono">${p.price_formatted}</span>
    </a>
  `).join('');
}

// ===================== Scroll Reveal =====================
(function initScrollReveal() {
  const targets = document.querySelectorAll('.reveal');
  if (!targets.length) return;

  if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    targets.forEach(el => el.classList.add('reveal-visible'));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('reveal-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

  targets.forEach(el => observer.observe(el));
})();

// ===================== Mini Cart Drawer =====================
(function initCartDrawer() {
  const drawer = document.getElementById('cartDrawer');
  const backdrop = document.getElementById('cartDrawerBackdrop');
  const trigger = document.getElementById('cartTriggerLink');
  if (!drawer || !backdrop || !trigger) return;

  const body = drawer.querySelector('.drawer-body');
  const footer = drawer.querySelector('.drawer-footer');

  function openDrawer() {
    drawer.classList.add('is-open');
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    loadDrawerContents();
  }

  function closeDrawer() {
    drawer.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  async function cartAction(payload) {
    const res = await fetch(BASE_URL + '/ajax/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return res.json();
  }

  async function loadDrawerContents() {
    body.innerHTML = `<div class="text-center py-5"><span class="spinner-border" style="color:var(--ember);"></span></div>`;
    const data = await cartAction({ action: 'list' });

    if (!data.success) {
      if (data.error === 'login_required') {
        window.location.href = BASE_URL + '/auth/login.php';
        return;
      }
      body.innerHTML = `<div class="drawer-empty"><i class="fas fa-triangle-exclamation"></i>Couldn't load your cart. Please try again.</div>`;
      footer.innerHTML = '';
      return;
    }

    renderDrawer(data);
  }

  function renderDrawer(data) {
    updateCartBadge(data.cart_count);

    if (!data.items.length) {
      body.innerHTML = `
        <div class="drawer-empty">
          <i class="fas fa-cart-shopping"></i>
          Your cart is empty.
        </div>`;
      footer.innerHTML = `<a href="${BASE_URL}/products.php" class="btn btn-accent w-100">Browse Products</a>`;
      return;
    }

    body.innerHTML = data.items.map(item => `
      <div class="drawer-item" data-cart-id="${item.cart_id}">
        <img src="${item.image_url}" alt="${item.name}" loading="lazy">
        <div class="drawer-item-info">
          <h6>${item.name}</h6>
          <p class="mono small text-muted mb-2">${item.price_formatted}</p>
          <div class="d-flex align-items-center justify-content-between">
            <div class="drawer-qty-control">
              <button class="drawer-qty-minus" aria-label="Decrease quantity">−</button>
              <span>${item.quantity}</span>
              <button class="drawer-qty-plus" aria-label="Increase quantity">+</button>
            </div>
            <button class="drawer-item-remove" aria-label="Remove item"><i class="fas fa-trash"></i></button>
          </div>
        </div>
      </div>
    `).join('');

    footer.innerHTML = `
      <div class="summary-row total-row mb-3">
        <span class="label">Subtotal</span>
        <span class="value">${data.subtotal_formatted}</span>
      </div>
      <a href="${BASE_URL}/checkout.php" class="btn btn-accent w-100 mb-2">Checkout</a>
      <a href="${BASE_URL}/cart.php" class="btn btn-outline-dark w-100">View Full Cart</a>
    `;
  }

  trigger.addEventListener('click', (e) => {
    e.preventDefault();
    openDrawer();
  });

  drawer.querySelector('.drawer-close')?.addEventListener('click', closeDrawer);
  backdrop.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer();
  });

  body.addEventListener('click', async (e) => {
    const row = e.target.closest('.drawer-item');
    if (!row) return;
    const cartId = row.dataset.cartId;

    if (e.target.closest('.drawer-item-remove')) {
      const result = await cartAction({ action: 'remove', cart_id: cartId });
      if (result.success) {
        await loadDrawerContents();
      } else {
        showToast(result.error || 'Could not remove item.', 'danger');
      }
      return;
    }

    const isPlus = e.target.closest('.drawer-qty-plus');
    const isMinus = e.target.closest('.drawer-qty-minus');
    if (!isPlus && !isMinus) return;

    const qtySpan = row.querySelector('.drawer-qty-control span');
    const currentQty = parseInt(qtySpan.textContent) || 1;
    const newQty = isPlus ? currentQty + 1 : currentQty - 1;

    if (newQty < 1) {
      const result = await cartAction({ action: 'remove', cart_id: cartId });
      if (result.success) await loadDrawerContents();
      return;
    }

    const result = await cartAction({ action: 'update', cart_id: cartId, quantity: newQty });
    if (result.success) {
      await loadDrawerContents();
    } else {
      showToast(result.error || 'Could not update quantity.', 'danger');
    }
  });
})();
