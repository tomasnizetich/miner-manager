# Miner Manager

A small Laravel 12 app where a logged-in user manages their own mining machines: add miners, change a miner's pool URL (with validation, rate limiting and an audit log), upload a profile picture safely, and protect the account with TOTP two-factor authentication.

| Part | Where |
|------|-------|
| 1. Build | This repository (`app/`, `routes/web.php`, `tests/`) |
| 2. Code review | [`CODE_REVIEW.md`](CODE_REVIEW.md) |
| 3. Deploy & backups | [Deploying on a fresh Ubuntu server](#part-3--deploying-on-a-fresh-ubuntu-server) |
| 4. AI workflow | [How I used AI](#part-4--how-i-used-ai) |

---

## Quick start (Docker, recommended)

Requires Docker with Compose v2.

```bash
git clone https://github.com/tomasnizetich/miner-manager.git
cd miner-manager
docker compose up -d --build
```

Open http://localhost:8080 (or set another port with `APP_PORT=8090 docker compose up -d --build`) and log in with the demo account **demo@example.com / password**, or register a new one.

Run the test suite inside the container:

```bash
docker compose exec app php artisan test
```

Stop everything with `docker compose down` (add `-v` to also delete the database and uploads).

## Manual setup (without Docker)

Requires PHP 8.2+ with the `gd`, `pdo_sqlite`, `mbstring` and `fileinfo` extensions, and Composer 2.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve          # http://127.0.0.1:8000
php artisan test           # run the tests
```

---

## Part 1 – What was built and where

### 1. Register, log in, 2FA (TOTP)

* Registration, login and logout use **Laravel Fortify** (`config/fortify.php`), with simple Blade views in `resources/views/auth`.
* **Two-factor authentication is implemented.** Under *Profile & security* a user can enable 2FA, scan a QR code with any authenticator app (Google Authenticator, 1Password, Authy…), confirm it with a code, and see recovery codes.
* Once 2FA is on, logging in with the right password only leads to `/two-factor-challenge`. The user is not authenticated until a valid TOTP or recovery code is entered.
* Secrets and recovery codes are stored encrypted with `APP_KEY`. Login and 2FA attempts are rate-limited to 5 per minute.
* Covered by `tests/Feature/TwoFactorAuthenticationTest.php`.

### 2. Miners, pool changes, validation, rate limit, audit log

* `Miner` belongs to a `User` (`name`, `ip_address`, `pool_url`, `worker_name`). `user_id` is never taken from the request; it always comes from the session.
* **Only the owner can change a pool:** `MinerPolicy@update` is enforced with `Gate::authorize()` in `MinerController@updatePool`, so anyone else gets 403. Users only ever see their own miners.
* **Pool URL validation:** `App\Rules\StratumUrl` accepts only `stratum+tcp://` or `stratum+ssl://` with a valid host and port. It rejects credentials, paths, query strings, whitespace and control characters.
* **Rate limit:** `PATCH /miners/{miner}/pool` uses the named limiter `pool-updates` (5 requests per minute per user, defined in `AppServiceProvider`). Request 6 returns HTTP 429.
* **Audit log:** every change writes a `pool_change_logs` row with user, miner, old value, new value, IP, user agent and timestamp. It is written in the same DB transaction as the update. The model refuses updates and deletes, and the foreign keys use `nullOnDelete`, so the history survives if a miner or user is removed. The latest entries are shown on the miners page.

### 3. Profile picture: a `.php` renamed to `.jpg` can never run

The handling is in `app/Http/Controllers/AvatarController.php` and `app/Support/ImageSanitizer.php`. Five layers protect it:

1. **The content is checked, not the name.** The `image`, `mimes` and `mimetypes` rules detect the type from the bytes (finfo), so PHP source is `text/x-php` and is rejected. `.php` client extensions and SVG are also rejected, and size and dimensions are limited.
2. **The image is re-encoded.** Files that really are images but carry a payload (PHP appended after a valid PNG, code in EXIF, polyglots) are decoded with GD and written out as a fresh JPEG. Only pixel data survives. EXIF/GPS metadata is stripped as a side effect.
3. **A random file name is used.** Files are saved as `avatars/<uuid>.jpg`. The client's file name is never used, so there is no `.php` extension, no path tricks and no overwriting.
4. **Files are kept outside the web root.** They go to the private `local` disk (`storage/app/private`), which the web server never serves or executes. They are streamed by a controller with `Content-Type: image/jpeg` and `X-Content-Type-Options: nosniff`.
5. **The web server is a last line of defence.** `docker/nginx.conf` sends only `/index.php` to PHP-FPM; any other `*.php` request returns 404.

### 4. Feature tests

| Requirement | Test |
|-------------|------|
| A user cannot change another user's miner | `MinerPoolUpdateTest::test_a_user_cannot_change_the_pool_of_another_users_miner` (403, value unchanged, no audit row) |
| A fake image is rejected | `AvatarUploadTest::test_a_php_file_renamed_to_jpg_is_rejected` |
| A disguised payload is neutralised | `AvatarUploadTest::test_a_real_image_with_php_code_appended_is_neutralised` (valid PNG plus `<?php … ?>` → stored as a clean JPEG with a random name, no `<?php` in the bytes) |
| Extras | audit log contents, invalid URLs (data provider), 429 rate limit, immutability of the log, guests, `.php` extension, SVG, safe headers, 2FA challenge, stratum rule unit test |

The avatar tests build real temporary files instead of `UploadedFile::fake()`, because the fake infers the MIME type from the file name. That would hide whether detection really looks at the content.

---

## Part 3 – Deploying on a fresh Ubuntu server

These steps are for Ubuntu 24.04 with Nginx, PHP-FPM, Let's Encrypt and UFW, deploying as a non-root `deploy` user.

```bash
# Packages
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx git unzip sqlite3 ufw certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-gd php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer

# Firewall: only SSH and HTTP(S)
sudo ufw default deny incoming && sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable

# App
sudo mkdir -p /var/www/miner-manager && sudo chown deploy:www-data /var/www/miner-manager
git clone https://github.com/tomasnizetich/miner-manager.git /var/www/miner-manager && cd /var/www/miner-manager
composer install --no-dev --optimize-autoloader
cp .env.example .env    # set APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, SESSION_SECURE_COOKIE=true
php artisan key:generate && touch database/database.sqlite && php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R deploy:www-data storage bootstrap/cache database && sudo chmod -R ug+rwX,o-rwx storage bootstrap/cache database
```

* **Nginx:** use the server block from `docker/nginx.conf`. Change `root` to `/var/www/miner-manager/public` and `fastcgi_pass` to `unix:/run/php/php8.3-fpm.sock`.
* **SSL:** run `sudo certbot --nginx -d miners.example.com`. It installs the certificate, adds the HTTP→HTTPS redirect, and sets up auto-renewal with a systemd timer.
* **Hardening:**
  * SSH: key-only login (`PasswordAuthentication no`, `PermitRootLogin no`) and `fail2ban`.
  * PHP: `expose_php=Off`.
  * Updates: `unattended-upgrades`.

### Backups that someone on the web server cannot read or delete

The rule is that the web server must never hold a key that can read or delete backups.

1. **Encrypt to a public key.** A nightly cron dumps the database (`sqlite3 database.sqlite ".backup …"`) and `storage/app`, then encrypts them with `age -r <public key>`. Only the **public** key is on the server. The private key stays offline (a password manager or hardware key). An attacker on the web server can create backups but cannot decrypt old ones.
2. **Store them off-site, append-only.** The encrypted file is uploaded to object storage (S3, Backblaze B2, Wasabi) with **Object Lock in compliance mode** and a retention period, for example 30 days. The server's credentials only have `PutObject`, with no `Get`, `List` or `Delete`. Locked objects cannot be deleted or overwritten by anyone until retention expires. A `restic` repository behind `rest-server --append-only` is an alternative.
   * Even better is a **pull** model: a separate backup host connects with a restricted SSH key and fetches the dump, so the web server has no credentials at all.
3. **Test restores.** Restore into a staging box every month and alert if a nightly backup is missing.

---

## Part 4 – How I used AI

**Tool:** Claude (Anthropic), used as a pair programmer through the Claude app. I gave it the task, agreed on the design with it, let it draft the code, tests and docs, and reviewed and ran everything on my machine before publishing.

**A real example where it got something wrong, and how I caught it.** On the first run of the suite, 3 of 37 tests failed. There were two different mistakes:

1. **The tests were running against the app's real database.** `phpunit.xml` set `DB_DATABASE=:memory:`, but `docker-compose.yml` also set `DB_DATABASE` as a real environment variable inside the container. The first fix Claude proposed, `force="true"` on the `<env>` entries, did not work: the same 2 tests failed again on the second run. The real cause is that Laravel reads `$_SERVER` before `$_ENV`, and PHPUnit's `<env>` does not touch `$_SERVER`. So the suite kept using the live SQLite file, and at the same time the container's entrypoint was still seeding demo data into it. That is why the counts were off (`Miner::sole()` found 2 rows, and a "nothing was created" check found 3). The final fix:
   * forces `DB_CONNECTION` and `DB_DATABASE` as `<server>` variables;
   * moves the container's database path into its `.env` instead of a real environment variable;
   * makes the helper script wait until the container has finished starting.

   Besides breaking tests, this bug meant that running the suite in the container could wipe the running app's data.
2. **A test fought the framework.** The "whitespace" case sent `stratum+tcp://pool.example.com:3333 ` and expected a validation error. Laravel's `TrimStrings` middleware removes the trailing space before validation runs, so the URL was valid and the test failed. The app was right and the test was wrong. I replaced it with inner-whitespace cases (still rejected) and added a test proving that surrounding spaces are trimmed and the clean value is stored.

I caught both by running the full suite in a clean Docker environment before publishing, not by reading the code, which looked fine. The first case also showed that a fix suggested by the AI has to be verified by re-running the tests, not just trusted. Then I read each failure until I understood the root cause, rather than tweaking the assertions until they went green.

**What I always check myself:** authorization and validation paths. Every security rule needs a test for the failing case as well as the happy path, because a happy-path test still passes when the check is missing.
