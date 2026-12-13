# Gosgmart (Laravel port of Arun Ecomsite)

## Status

The Laravel port uses the client ZIP's storefront styling, logo, home sections,
product cards, and Firebase phone verification for registration and customer
login. Firebase tokens are verified server-side before creating an account or
completing a login.

### Done
- Migrations: users, categories, brands, products, product images, variants,
  cart, wishlist, addresses, pincode zones (with delivery slots), orders,
  order items, payment incidents, banners, testimonials, settings.
- Models with relationships.
- `CartTotals`: one place computes totals for cart, PayPal order, and capture check.
- `CheckoutService`: server builds the checkout snapshot; browser never sends prices.
- `PayPalClient` + `PayPalController`: verifies the PayPal order amount BEFORE
  capture, captures, then writes the order. If the DB write fails after capture,
  a `payment_incidents` row is stored and logged (fixes the original rollback gap).
- Auth (email/username and password login, Firebase phone-OTP registration,
  customer login verification, logout)
  with Laravel's password hashing.
- Client-style storefront: rotating banners, best-selling products, deals,
  recommendations, testimonials, shop filters, product gallery, cart, and
  checkout with PayPal Buttons.
- Store information pages: about, contact, FAQ, shipping, returns, terms, and
  privacy.
- Customer profile/password and address management, wishlist, order history,
  and delivery-event tracking.
- Public wholesale quote requests and a role-protected seller portal for
  products, pricing, stock, orders, reports, and account details.
- Admin CRUD for products, variants, categories, brands, banners, testimonials,
  pincode zones, store settings, customers, sellers, wholesale requests/products,
  and retail and wholesale orders.
- Admin delivery updates are recorded as customer-visible tracking events.
- Uploaded storefront images and store logo/theme/contact details use the public
  storage disk.
- Admin dashboard with store stats and recent orders; `admin` middleware.
- Blade layout, Bootstrap 5, CSRF on all forms.

### Not yet ported (from the original project)
- Order confirmation/status emails and wholesale email logs.
- A PDF invoice download; order information is available in the admin and
  customer order details.
- Importing existing catalog, customer, seller, and pincode data from the
  client's original database.
- Automated feature tests.

## Setup

```powershell
composer install
Copy-Item .env.example .env
& "C:\xampp\php\php.exe" artisan key:generate
# fill DB_*, PAYPAL_*, MAIL_*, and FIREBASE_* in .env
& "C:\xampp\php\php.exe" artisan migrate
& "C:\xampp\php\php.exe" artisan storage:link
```

In PowerShell, start the app with:

```powershell
& "C:\xampp\php\php.exe" artisan serve
```

Then open http://127.0.0.1:8000.

Or use the one-step start command. It checks the database connection, creates
any missing tables (runs pending migrations), creates the storage link if
needed, then starts the server:

```powershell
& "C:\xampp\php\php.exe" artisan app:start
# optional: artisan app:start --host=0.0.0.0 --port=8080
```

### Firebase phone registration and login

The client's Firebase web app configuration is prefilled in `.env.example`.
If you use a different Firebase project, update `FIREBASE_API_KEY`,
`FIREBASE_PROJECT_ID`, `FIREBASE_AUTH_DOMAIN`, `FIREBASE_STORAGE_BUCKET`,
`FIREBASE_MESSAGING_SENDER_ID`, and `FIREBASE_APP_ID` in `.env`. Enable Phone
Authentication in Firebase, and authorize the local development domain in
Firebase Authentication settings. These are public web app settings; do not
put Firebase service-account credentials in these variables.

Firebase Phone Auth sends a six-digit OTP; the code length and Firebase's
expiration are controlled by Firebase. Customer sign-in requires a saved phone
number. The resend button uses a 60-second countdown. Staff accounts and
customers without a saved phone keep the existing password-only login.

Create the initial admin after setting `ADMIN_EMAIL` and `ADMIN_PASSWORD` in
`.env`, then run `& "C:\xampp\php\php.exe" artisan db:seed`.

To populate the retail shop page and wholesale portal with demo products,
set `DEMO_PASSWORD` in `.env` and run
`& "C:\xampp\php\php.exe" artisan db:seed --class=DemoDataSeeder`.

## Security notes
- Admins can manage `.env` settings from Admin → Credentials. Secret values are
  masked; changing `APP_KEY` can invalidate sessions and encrypted data, and
  the development server may restart automatically after a `.env` change.
- `.env.example` contains no database, mail, or PayPal secrets. The client ZIP
  itself contains PayPal and SMTP credentials; rotate those credentials if the
  archive has been shared outside the trusted project team.
- The old destructive scripts (`seed_db.php`, `setup_products.php`, `fix_*.php`,
  `test_*.php`, `debug_*.php`) are intentionally NOT ported.
- Firebase web config is public by design; move its values to `.env`.
