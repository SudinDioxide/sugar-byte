# Sugar Byte — Full-Stack E-Commerce Web Application

A localhost-ready, accessible, low-bandwidth e-commerce web application for **Sugar Byte**, specializing in **Donut Bytes**, **Sweet Corn Cups**, and **Japanese Curry Rice**. Built with semantic HTML5, Vanilla CSS3, Vanilla ES6+ JavaScript, PHP 8+ (PDO), and MySQL/MariaDB in alignment with **UN Sustainable Development Goal 9 (Target 9.c)** and **WCAG 2.1 AA/AAA** standards.

---

## Localhost / XAMPP Setup Instructions

1. **Copy Project Folder**
   Place this project folder inside your XAMPP `htdocs` directory, for example:
   `C:\xampp\htdocs\sugar-byte\`

2. **Start Services**
   Open **XAMPP Control Panel** and start **Apache** and **MySQL**.

3. **Import Database**
   - Open `http://localhost/phpmyadmin`
   - Click **Import** and select `database/sugar_byte.sql`
   - Click **Go** to create `sugar_byte_db`, all 6 relational tables, and seed data (12 products, 2 users, sample orders, and community feedback).

4. **Configure Database (if needed)**
   Default settings in `config/db.php` use XAMPP defaults (`127.0.0.1`, database `sugar_byte_db`, user `root`, empty password `""`). Update `config/db.php` if your MySQL credentials differ.

5. **Launch Application**
   Open `http://localhost/sugar-byte/index.php` in your browser.

---

## Pre-Seeded Demo Accounts

| Role | Email | Password | Redirects To |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@sugarbyte.my` | `Admin@1234` | `admin-dashboard.php` |
| **Customer** | `alia@student.my` | `Customer@1234` | `menu.php` |

*(On first database connection, `config/db.php` automatically converts the initial SQL seed markers into native PHP `password_hash(..., PASSWORD_DEFAULT)` bcrypt digests so `password_verify()` works seamlessly on any PHP 8+ setup.)*

---

## Project Structure

- `index.php` — Home page, featured items, accessible HTML5 `<audio>` showcase with WebVTT captions & transcript, SDG 9.c highlight
- `menu.php` — Interactive catalog with category tabs, keyword search, allergen/calorie badges, stock indicators, and Add-to-Cart
- `product-details.php` — Dynamic product view (`?id=...`), option/spice selector, quantity picker, and verified reviews
- `cart.php` — Session-backed Shopping Cart CRUD (increment, decrement, remove, clear, subtotal)
- `checkout.php` — Protected checkout with PDO transaction, `FOR UPDATE` stock verification, automatic `stock_qty` deduction, and receipt
- `orders.php` — Public Order Code lookup + customer order history (`INNER JOIN`) with `Pending` order cancellation
- `sdg9-accessibility.php` — UN SDG 9.c Digital Inclusivity Hub, keyboard shortcut guide, and live page-weight diagnostics
- `community-feedback.php` — Public Community Feedback & Accessibility Tracker (Product Reviews, OKU issues, Low-Bandwidth feedback, Delivery requests)
- `about.php` — Brand story, Halal & allergen transparency, store hours, and contact info
- `login.php`, `register.php`, `logout.php` — Authentication with `password_hash()` / `password_verify()` and `session_regenerate_id(true)`
- `admin-dashboard.php` — Role-protected Admin Panel with SQL aggregate KPIs, Product CRUD, Order status updates, and Feedback moderation
- `assets/css/style.css` & `assets/js/main.js` — Zero-framework responsive stylesheet and accessibility utility bar script
- `assets/images/*.svg` & `assets/media/` — 13 lightweight local SVG illustrations + local `.wav` & `.vtt` media assets
- `database/sugar_byte.sql` — Complete relational schema and seed script

---

## SDG 9.c, WCAG & Security Highlights

- **Low-Bandwidth Lite Mode (`Alt+L`):** Hides decorative graphics/animations and switches to an ultra-light text-first layout via `localStorage`.
- **High-Contrast Mode (`Alt+H`):** WCAG AAA black/yellow/white palette.
- **Text Scaling:** `100%`, `115%`, and `130%` root font scaling.
- **Keyboard Shortcuts:** `Alt+1` (Home), `Alt+2` (Menu), `Alt+3` (Cart), `/` (Focus menu search).
- **Security:** PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, CSRF tokens on all `POST` forms, `httponly`/`Lax` session cookies, and server-side input validation.
