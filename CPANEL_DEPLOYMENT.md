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

## 2. cPanel Git deployment

For the current hosting account, cPanel Git Version Control checks this project
out under `~/repositories/gosmart`, and the domain document root is
`~/public_html`. Keep the Laravel application and its `.env` in the repository;
the checked-in `.cpanel.yml` deploys only `public/assets`, `.htaccess`, and the
Laravel entry point to `public_html`. The entry point loads the application from
the private repository directory.

In cPanel → Git Version Control → Manage → Pull or Deploy, click **Update from
Remote**, then **Deploy HEAD Commit**. The deploy button is enabled only when a
valid `.cpanel.yml` is checked in and the cPanel working tree is clean. If the
cPanel account or document root changes, update `.cpanel.yml` to match before
deploying. Do not deploy the whole Laravel project into `public_html`.

After pulling an update that adds a database migration, run
`php artisan migrate --force` from `~/repositories/gosmart` in cPanel Terminal.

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
php artisan optimize
```

Uploaded images (categories, products, banners, logos) are saved in
`~/repositories/gosmart/storage/app/public`, but the website serves
`~/public_html`. `php artisan storage:link` would only link the repository's own
`public/` folder, which the website never serves. Instead, each deploy links
`~/public_html/storage` to the uploads folder (see `.cpanel.yml`). If
`~/public_html/storage` already exists as a real folder, move any files in it
into `~/repositories/gosmart/storage/app/public` and remove the folder before
deploying; otherwise the link is created inside it and images return 404.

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
