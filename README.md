# Qisha — event supplies, one request, every quote

A bilingual (English / العربية) platform for Saudi events. Organizers post one request for event supplies, suppliers in that service send quotes, and the organizer approves the best one.

CS2111 Fall 2026 final project. Built with HTML, CSS, JavaScript, PHP (MySQLi) and MySQL/MariaDB.

---

## 1. Run it on your computer (XAMPP)

1. Install **XAMPP** (from apachefriends.org). The defaults are fine.
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.
3. Copy the whole `qisha` folder into `C:\xampp\htdocs\`. You should end up with `C:\xampp\htdocs\qisha\index.php`.
4. Open **http://localhost/phpmyadmin**. Click **Import**, choose `qisha/database/qisha_db.sql`, then click **Import** (or **Go**) at the bottom.
   The file creates the `qisha_db` database by itself, so you don't need to create it first.
5. Open **http://localhost/qisha/**.

To reset all the demo data, import `qisha_db.sql` again. It drops and rebuilds the database.

**If MySQL won't start, or the site says it can't connect:** another MySQL is probably using port 3306. Either stop that MySQL service, or run XAMPP MySQL on another port (for example 3307) and change `DB_PORT` in `config.php` to match.

## 2. Demo accounts

Every demo account uses the password **`Qisha@2026`**. The same list is also on the login page, under "Demo accounts".

| Email | Role |
|---|---|
| admin@qisha.test | Admin (can delete anything, manage users and services) |
| sara@qisha.test | Organizer |
| club@qisha.test, faisal@qisha.test | Organizers |
| qahwa@qisha.test, aldar@qisha.test | Suppliers · Hospitality & coffee |
| najdgifts@qisha.test | Supplier · Gifts & dates |
| print@qisha.test, hejaz@qisha.test | Suppliers · Printing & signage |
| lens@qisha.test | Supplier · Photography |
| najdevents@qisha.test | Supplier · Event & booth setup |
| oasis@qisha.test | Supplier · Sound & lighting |

A supplier can only quote on requests in their own service.

## 3. Pages

| Page | What it does |
|---|---|
| `index.php` | Home page. It has a live featured request with its quotes, how it works, services, a photo band with live stats, the latest requests (with a city filter), and a supplier banner. |
| `requests.php` | Browse every request. You can search, filter by service, city or status, and sort. |
| `request_details.php?id=…` | One request with its quotes. Suppliers send, edit or delete quotes here, and the owner approves one. |
| `create_request.php` | Post a new request. Add `?id=…` to edit one you already posted. |
| `suppliers_guide.php` | Guide for suppliers: the steps, tips, a supplier directory from the database, and an FAQ. |
| `login.php`, `register.php`, `logout.php` | Log in, create an account, log out. |
| `account.php` | Your requests or quotes, and your profile: edit it or delete your account. |
| `admin.php` | Admin only. Delete requests and users, and add, edit or delete services. |

## 4. Where each requirement is met

| Requirement | Where |
|---|---|
| HTML, CSS, JS, SQL, PHP | All pages are PHP that outputs HTML. `assets/css/style.css`, `assets/js/app.js`, `database/qisha_db.sql` |
| At least 4 real pages | Home, Requests, Request details, Post a request, Suppliers guide, Account, Admin, Login, Register |
| No error pages, no PHP errors shown | Every query runs through prepared statements. If the database is down, the visitor sees a friendly message. A bad id shows a friendly "not found" page instead of a 404. |
| Responsive | Breakpoints at 1060px (tablet) and 640px (phone). On phones the menu becomes a burger panel and tables stack into cards. Checked at 375, 768 and 1280px with no sideways scrolling. |
| Logo and nav on every page | `includes/header.php`. The logo is an inline SVG of four diamonds. The nav links have icons, and the current page is highlighted. |
| External shared stylesheet | `assets/css/style.css` is used by every page. |
| JS validation of all input | `app.js` part 3. Any `form[data-validate]` is checked for required fields, email, length, number ranges, patterns, matching passwords, future dates and radio groups. The messages appear in English or Arabic. |
| Non-validation event handlers | The language switch, burger menu, FAQ accordion, tabs, quote sorting, home city filter, password show/hide, delete confirmations, and character counters. |
| Normalized DB, 3+ tables, 2+ relationships, 10+ rows | 4 tables: `categories`, `users`, `requests`, `quotes`. There are 5 foreign keys (see below). The seed has 12 users, 12 requests and 18 quotes. |
| MySQLi | `config.php` connects with `new mysqli(...)`. The `q()` helper runs prepared statements. |
| Full CRUD | **Create:** register, post a request, send a quote, add a service. **Read:** every listing and detail page. **Update:** edit a request, edit a quote, approve a quote, cancel a request, edit your profile, edit a service. **Delete:** delete a quote, a request, a user, a service, or your own account. |
| Privileged actions | Only the admin can delete any request or any user, or manage services (`require_login(['admin'])` and role checks in `request_details.php`). Organizers can only edit their own requests, and suppliers only their own quotes. |
| PHP handles input errors | Every form is checked again on the server, and errors are shown next to each field. The server also checks: whitelists for city, service and sort; date and number ranges; one quote per supplier per request; and that the supplier's service matches the request. |

### Database relationships

```
categories 1 ── * users      (users.category_id → categories.id, a supplier's service)
categories 1 ── * requests   (requests.category_id → categories.id)
users      1 ── * requests   (requests.user_id → users.id, the organizer)
requests   1 ── * quotes     (quotes.request_id → requests.id)
users      1 ── * quotes     (quotes.supplier_id → users.id, the supplier)
```

## 5. Security

- Passwords are stored with `password_hash()` and checked with `password_verify()`. The session id changes on login.
- Every query uses MySQLi prepared statements, so there is no SQL injection.
- All output goes through `htmlspecialchars()` (the `e()` helper), so there is no XSS.
- Every form has a CSRF token.
- After a form is sent, the page redirects and shows the result as a message (Post/Redirect/Get). Refreshing never sends a form twice.
- The login `next` link only accepts pages on this site.

## 6. Files

```
qisha/
├── config.php            database connection + helper functions
├── includes/header.php   head, logo, navigation, flash message
├── includes/footer.php   footer, scripts
├── index.php … admin.php the pages
├── assets/css/style.css  the one shared stylesheet
├── assets/js/app.js      language switch, interactions, validation, animations
├── assets/img/           photos
└── database/qisha_db.sql tables + demo data
```

## 7. Notes

- **Language:** the button at the top right switches between English and Arabic, and the whole page flips to right-to-left. The site remembers your choice.
- **Animations** are turned off automatically for anyone who has "reduce motion" set on their device.
- **Smooth scrolling** uses the Lenis library from a CDN, so it needs internet. Without internet the site works the same, just with normal scrolling.

## 8. Video ideas for the presentation

1. **The 30-second story:** Sara logs in, posts a request for 200 coffee cups in Riyadh, and logs out. The coffee supplier logs in and sends a quote. Sara logs back in, compares the quotes (Best price badge) and approves one. The request closes.
2. **Arabic switch:** on the home page, click العربية and show the whole site flipping to right-to-left.
3. **Validation:** submit an empty form, show the red messages in both languages, then fix the fields one by one.
4. **Admin powers:** log in as admin, delete a request, and add a new service.
5. **Responsive:** resize the browser from desktop to phone and open the burger menu.
6. **phpMyAdmin:** show the 4 tables, then open the `quotes` table before and after approving, so the status changes are visible.
