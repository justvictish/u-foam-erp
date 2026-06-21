# ⚡ Umeson Foam — 2-Minute Quick Start

## Step 1: Copy to XAMPP (30 seconds)
```
C:\xampp\htdocs\umeson-foam\          [Windows]
/Applications/XAMPP/xamppfiles/htdocs\umeson-foam\  [Mac]
/opt/lampp/htdocs/umeson-foam/        [Linux]
```

## Step 2: Start XAMPP (30 seconds)
- Open XAMPP Control Panel
- Click **Start** next to Apache
- Click **Start** next to MySQL
- Wait for status to turn green

## Step 3: Import Database (1 minute)
1. Open `http://localhost/phpmyadmin/`
2. Click **New** → Type `umeson_foam_db` → Create
3. Click database name
4. Click **Import** → Choose `/umeson-foam/database/schema.sql`
5. Click **Go**

## ✅ Done!
Open `http://localhost/umeson-foam/`

---

## Test Flow (2 minutes)
1. **Register**: Fill form, create account
2. **Browse**: Click "All Products" or search
3. **Add to Cart**: Click "Add to Cart" button
4. **Checkout**: Fill billing/delivery, select state, place order
5. **Confirm**: See order ID, delivery date, loyalty points
6. **History**: Click "My Orders" to see all your orders

---

## Connection Issues?

### MySQL won't start?
- Make sure TCP port 3306 is not in use
- Try: XAMPP Control Panel → MySQL → Config → my.ini
- Change `port=3306` to `port=3308`
- Update `config/db.php` to match

### Database import fails?
- Check phpMyAdmin shows database `umeson_foam_db` exists
- If blank, try **Import** again
- If "syntax error", database might be corrupted:
  - Delete the database
  - Create new empty one
  - Import fresh schema file

### Page shows "Database connection failed"?
- MySQL service running? (green status in Control Panel)
- Database name is `umeson_foam_db`? (case-sensitive)
- Check `config/db.php` credentials match your MySQL setup

---

## Key Files to Know

| File | What It Does |
|------|-------------|
| `index.php` | Home page |
| `products.php` | Product listing |
| `product-detail.php` | Single product view |
| `cart.php` | Shopping cart |
| `checkout.php` | Order placement |
| `order-success.php` | Confirmation |
| `my-orders.php` | Order history |
| `auth/register.php` | Sign up |
| `auth/login.php` | Sign in |
| `config/db.php` | **Edit if MySQL setup differs** |
| `database/schema.sql` | The database blueprint (import once) |
| `assets/css/style.css` | Colors, fonts, spacing |

---

## Customization (Quick Wins)

**Change site name:**
```php
// config/constants.php
define('SITE_NAME', 'Your Store');
```

**Change colors:**
```css
/* assets/css/style.css */
--ink: #15161f;        /* Body text */
--ember: #ff5630;       /* Accent / buttons */
```

**Add new product:**
```sql
INSERT INTO products 
  (category_id, sku, name, slug, price, stock_quantity, foam_density, image_url) 
VALUES 
  (1, 'PROD-001', 'My Product', 'my-product', 50000.00, 20, '40D', 
   'https://placehold.co/500?text=Product');
```

---

**Questions?** Read `README.md` for full documentation.
