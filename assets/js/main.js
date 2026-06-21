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
    } else if (data.error === 'login_required') {
      window.location.href = BASE_URL + '/auth/login.php';
    } else {
      showToast(data.error || 'Could not add to cart.', 'danger');
    }
  } catch (err) {
    showToast('Network error. Please try again.', 'danger');
  } finally {
    btn.disabled = false;
    btn.innerHTML = originalText;
  }
});

function updateCartBadge(count) {
  let badge = document.querySelector('.cart-badge');
  const cartLink = document.querySelector('a[href*="cart.php"]');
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

if (navSearchInput) {
  navSearchInput.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    const query = navSearchInput.value.trim();

    if (query.length < 2) {
      suggestionsBox.innerHTML = '';
      return;
    }

    searchTimeout = setTimeout(async () => {
      const res = await fetch(BASE_URL + '/ajax/search.php?q=' + encodeURIComponent(query));
      const results = await res.json();
      renderSuggestions(results);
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
    suggestionsBox.innerHTML = '';
    return;
  }
  suggestionsBox.innerHTML = results.map(p => `
    <a href="${BASE_URL}/product-detail.php?slug=${encodeURIComponent(p.slug)}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
      <img src="${p.image_url}" style="width:36px;height:36px;object-fit:cover;border-radius:4px;">
      <span class="flex-grow-1 small">${p.name}</span>
      <span class="small fw-bold">${p.price_formatted}</span>
    </a>
  `).join('');
}
