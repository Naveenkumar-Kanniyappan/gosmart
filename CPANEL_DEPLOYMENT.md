# Deploy Gosgmart on cPanel

This project requires PHP 8.2 or newer (Laravel 12), a MySQL database, Apache
URL rewriting, and writable `storage` and `bootstrap/cache` directories. See
the [Laravel deployment guide](https://laravel.com/docs/12.x/deployment) for the
full server requirements.

## 1. Prepare cPanel

1. In **MultiPHP Manager**, assign PHP 8.2 or newer to the domain.
2. In **Select PHP Version** or **MultiPHP INI Editor**, enable the Laravel
   extensions available on the host, including `curl`, `fileinfo`, `mbstring`,
   `openssl`, `pdo_mysql`, and `xml`.
3. Create a MySQL database and database user in cPanel. Grant that user all
   privileges on the new database.
4. Make sure SSL is enabled for the domain before accepting real logins or
   payments.

## 2. Put the application outside the public web root

Use cPanel **Terminal** or SSH. Clone the GitHub repository into the account
home directory (outside `public_html`):

```sh
cd ~
git clone https://github.com/Naveenkumar-Kanniyappan/gosmart.git gosmart
cd ~/gosmart
```

If the repository is private, use cPanel Git Version Control with a deploy key
or another approved GitHub connection. Do not put access tokens in the clone
URL or in this repository.

Set the domain's document root to `~/gosmart/public` in cPanel's Domains page.
The public directory contains the Laravel entry point and static assets; do not
point the domain at the project root.

If cPanel does not let you change the primary domain's document root, use a
subdomain whose document root can be set to `~/gosmart/public`, or ask the
hosting provider to change it. Keep the application files outside
`public_html`.

## 3. Install and configure

Check that the Terminal uses PHP 8.2 or newer (`php -v`), then run:

```sh
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `~/gosmart/.env` and set:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
DB_HOST=localhost
DB_DATABASE=your_cpanel_database
DB_USERNAME=your_cpanel_database_user
DB_PASSWORD=your_database_password
```

Also set the production mail and PayPal values. Keep all passwords and PayPal
secrets in this server-side `.env` file; never add them to Git. The Firebase web
configuration in `.env.example` is public client configuration. Add the live
domain under **Firebase Console → Authentication → Settings → Authorized
domains**, and make sure Phone sign-in is enabled.

Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before creating the first admin.
Use a unique strong password. Then run:

```sh
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

Run the admin seeder only when you intend to create/update that admin account.
Do not run `DemoDataSeeder` on the live store unless demo products and accounts
are wanted there.

## 4. File permissions and first check

The PHP account must be able to write to `storage` and `bootstrap/cache`. Start
with the host's normal account-owned permissions (usually directories `755` or
`775`); do not use `777`. If `storage:link` is blocked by the host, ask support
to allow symlinks or configure public uploads according to the host's policy.

Open `https://your-domain.example/up` to check that Laravel boots, then check
the home page, registration, admin login, and a test PayPal checkout in sandbox
mode before switching PayPal to live.
