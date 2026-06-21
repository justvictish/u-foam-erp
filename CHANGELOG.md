# Changelog — Bug Fixes, Dynamic Features & Admin Panel

Everything below was tested by actually running the app (PHP built-in server + MySQL),
not just read through. Each item lists how it was verified.

---

## 🐛 Bugs Fixed

### 1. Prices were silently broken sitewide
`CURRENCY_SYMBOL` — the constant used for ₦ — collides with a real, pre-existing PHP
constant from the old `money_format()` function. `define()` failed silently every time,
so every price on the site was rendering as `262145` instead of `₦`.
**Fix:** renamed to `NAIRA_SYMBOL` everywhere.
**Verified:** confirmed the collision via `get_defined_constants()`, fixed, re-tested
price output on every page.

### 2. Cart quantity could be set to 0, creating a free phantom order line
If a product's stock sold out to 0 *after* it was added to a cart, attempting to bump
the quantity would clamp it to `0` instead of rejecting the update. A 0-quantity item
passed checkout's stock check (`0 < 0` is false) and would create a free line item.
**Fix:** the update action now rejects the request outright with "This item just sold
out" instead of saving a 0 quantity.

### 3. "Add to Cart" didn't account for quantity already in the cart
Stock was checked against the *new* quantity only — repeated clicks on a low-stock item
could push the cart's total quantity past actual available stock.
**Fix:** the add action now checks `(already in cart) + (new quantity)` against stock.

### 4. Registering with a duplicate email could throw an uncaught fatal error
The email-uniqueness check and the INSERT were separate steps with a race window — two
near-simultaneous submissions (or a double-click) could both pass the check, then the
second INSERT would hit the UNIQUE constraint and throw an uncaught `PDOException`,
showing a raw error page instead of a friendly message.
**Fix:** wrapped the insert in try/catch.

### 5. A deleted-but-still-logged-in customer account could crash checkout
If a customer's session pointed to an account that no longer existed, `$customer` would
be `false`, and the order INSERT would try to write `NULL` into a `NOT NULL` column.
**Fix:** added a guard that force-logs-out and redirects cleanly instead.

### 6. Cart quantity updates failed silently on the cart page
If the server rejected a quantity change (e.g. insufficient stock), the old JS did
nothing — no error shown, and the input kept showing the user's typed value even though
the server hadn't saved it, desyncing the displayed cart from reality.
**Fix:** failed updates now revert the input to its last confirmed value and show a
toast explaining why.

### 7. PHP 8.1+ deprecation warnings on null database fields
`sanitize()`, and a couple of `substr()` calls on `description`, would throw deprecation
notices if a product was ever added without a description (the column allows NULL).
**Fix:** `sanitize()` now accepts `?string` and coerces null safely; the `substr()` calls
default to an empty string.

### 8. Inconsistent Font Awesome icon names
A mix of Font Awesome 5-style names (`fa-shopping-cart`, `fa-times-circle`, etc.) and v6
canonical names (`fa-cart-shopping`, `fa-circle-xmark`) were used inconsistently. If the
v5 compatibility shims aren't bundled in a given CDN build, the old names render blank.
**Fix:** standardized every icon reference to FA6 canonical names.

### 9. Dead, no-op rewrite rule in `.htaccess`
A `RewriteCond` block had no matching `RewriteRule`, so it did nothing — and the app
doesn't use pretty URLs anyway (every link uses an explicit `.php` filename).
**Fix:** removed the dead block to avoid confusing future edits.

### 10. N+1 query on the admin orders list
Item counts were being fetched with a separate query per row.
**Fix:** rolled into the main query with a single `LEFT JOIN ... GROUP BY`.

---

## ✨ Dynamic / Interactive Additions

- **Scroll-reveal animations** — category chips, product cards, and spec tiles fade
  and rise into view as you scroll, staggered so cards cascade in rather than popping
  in all at once. Respects `prefers-reduced-motion`.
- **Mini-cart drawer** — clicking the cart icon now slides in a glass drawer with live
  quantity controls, instead of always navigating away. Backed by a new `list` action
  on the cart API.
- **Hero entrance animation** — the homepage headline, subtext, and buttons fade up in
  sequence on load.
- **"Added ✓" button feedback** — Add to Cart buttons briefly morph to a green
  checkmark state on success instead of just showing a toast.
- **Live search improvements** — added a loading shimmer while results are in flight,
  and fixed a race condition where a slow-resolving search for an old query could
  overwrite a newer, faster one.
- **Lazy-loaded product images** below the fold.

---

## 🔐 Admin Panel (new)

The original spec called for a full multi-admin hierarchy — this was missing from the
earlier build and has now been added in full.

**Roles & permissions** (`roles` table, JSON permission arrays):
- Super Admin — full access to everything, including managing other admins
- Admin — products, orders, customers, inventory
- Sales Manager — orders, customers
- Inventory Manager — inventory, products
- Order Manager — orders
- Staff — orders

**Pages built:**
- `admin/login.php` / `logout.php` — separate session namespace from the storefront
- `admin/dashboard.php` — total orders, revenue, customers, active products, pending
  orders, low-stock count, recent orders table, low-stock list
- `admin/products.php` + `admin/product-form.php` — full CRUD (soft-delete via
  active/inactive toggle, since order history references products)
- `admin/orders.php` + `admin/order-detail.php` — filter/search, status updates that
  write to both `orders.status` and `order_status_history`
- `admin/customers.php` — search, block/unblock (immediately enforced at login)
- `admin/inventory.php` — stock levels, restock form, recent inventory activity log
- `admin/admins.php` — **Super Admin only** — create new admin accounts, deactivate
  others (can't deactivate your own account)
- `admin/activity-logs.php` — **Super Admin only** — every state-changing admin action
  is logged automatically (who, what, when, IP)

**Default login** (change this password after first login):
```
URL:      /admin/login.php
Email:    admin@umeson.com.ng
Password: Admin@123
```

**Tested:** registered a real order through the storefront, then logged in as the
default Super Admin and confirmed it appeared on the dashboard and orders list. Created
a limited "Order Manager" admin account and confirmed via HTTP status codes that they
get a 200 on `/admin/orders.php` but a 403 on `/admin/products.php`,
`/admin/inventory.php`, and `/admin/admins.php` — and that the sidebar only renders the
links their role actually has access to.

---

## 📦 Database Changes

`database/schema.sql` now includes the admin tables (`roles`, `admins`, `admin_logs`) in
addition to the original storefront tables. If you already imported the database before
this update, you have two options:

1. **Fresh start (simplest):** drop the database and re-import the full `schema.sql`.
2. **Keep existing data:** run just the new `roles`/`admins`/`admin_logs` portion (the
   bottom section of `schema.sql`, starting at the `ROLES` comment block) against your
   existing database.
