# Installation — Clodd CMS

![Clodd CMS](docs/images/logo.png)

## Requirements (VPS / production)

| Component | Minimum version |
|---|---|
| OS | Ubuntu 22.04 LTS (24.04 recommended) |
| PHP | 8.1 (8.3 recommended) |
| PHP extensions | `pdo_sqlite`, `fileinfo`, `mbstring`, `simplexml`, `gd` (with FreeType), `curl`, `intl` |
| Web server | Nginx 1.18+ |
| PHP process manager | PHP-FPM |
| Composer | 2.x |

---

## 1 — System packages and PHP extensions

```bash
apt-get install -y \
  nginx \
  php8.3-fpm \
  php8.3-cli \
  php8.3-sqlite3 \
  php8.3-mbstring \
  php8.3-fileinfo \
  php8.3-xml \
  php8.3-gd \
  php8.3-curl \
  php8.3-intl \
  libfreetype6-dev \
  git \
  sqlite3 \
  unzip \
  curl
systemctl restart php8.3-fpm
```

> **`php8.3-xml` is required** — it provides the `SimpleXML` extension used by the XML-RPC API (`/admin/xmlrpc.php`). It is a separate package from `php8.3-fpm` and will not be pulled in automatically.

---

## 2 — Clone and install dependencies

```bash
git clone https://github.com/jimmitchell/clodd-cms.git /var/www/cms
cd /var/www/cms
composer install --no-dev --optimize-autoloader
```

---

## 3 — Run the setup script

```bash
php bin/setup.php
```

The script will:
- Prompt for an admin username and write it into `config.php`
- Prompt for an admin password and write its bcrypt hash into `config.php`
- Create the `data/` directory and initialize the SQLite database
- Optionally set the site title and URL

---

## 4 — Filesystem permissions

```bash
# Application files owned by deploy user, group www-data
chown -R deploy:www-data /var/www/cms

# Directories the web server must write to
chmod 775 /var/www/cms/data
chmod 775 /var/www/cms/content/media

# Keep the SQLite database off-limits to other accounts on the box. It stores
# the TOTP secret in plaintext alongside the Mastodon, Bluesky and Pixelfed
# tokens, and the nginx deny rule is a web-layer control that is no help
# against a local reader.
#
# 660 with group www-data, NOT 600: with the ownership above the web server
# reaches the database through the group bit, so removing group access locks
# PHP-FPM out and every PHP endpoint returns 500. (1.19.0 shipped a chmod(600)
# that did exactly that.) If your database is owned *by* www-data rather than
# by deploy, 600 is fine — the point is that the web user must be able to
# reach it one way or the other.
#
# The CMS clears the world bits itself every time it opens the database (see
# Database::restrictFilePermissions()), including the -wal and -shm sidecars.
# It never touches owner or group, so whichever of the two arrangements you
# use survives. Setting it here just means it is right before the first request.
#
# Root-owned cron jobs (the backup below) read it regardless of mode.
chmod 660 /var/www/cms/data/cms.db

# config.php holds the admin bcrypt hash — the web server needs to read it,
# nobody else does. Created by hand it would inherit the default umask (644).
chmod 640 /var/www/cms/config.php

# Web root writable so the Builder can write generated HTML
chmod 775 /var/www/cms

# Storage directory for CLI script logs (e.g. webmention send log)
mkdir -p /var/www/cms/storage
chmod 775 /var/www/cms/storage

# If generated HTML files already exist (e.g. copied from dev), make them group-writable
# so PHP-FPM (www-data) can overwrite them on rebuild
chmod -R g+w /var/www/cms/posts
chmod -R g+w /var/www/cms/pages
chmod g+w /var/www/cms/index.html /var/www/cms/feed.xml 2>/dev/null || true
```

---

## 5 — PHP-FPM settings

Edit `/etc/php/8.3/fpm/php.ini`:

```ini
upload_max_filesize = 200M
post_max_size       = 205M
max_execution_time  = 60
memory_limit        = 128M
display_errors      = Off
log_errors          = On
error_log           = /var/log/php8.3-fpm.log
```

Restart FPM: `systemctl restart php8.3-fpm`

Also set `umask` in the PHP-FPM pool config so generated files are group-writable (required for the web process to overwrite static HTML on rebuild):

```bash
# Edit /etc/php/8.3/fpm/pool.d/www.conf
# Add or update:
umask = 002
```

```bash
systemctl restart php8.3-fpm
```

---

## 6 — Nginx configuration

Install the site config:

```bash
cp /var/www/cms/nginx.conf.example /etc/nginx/sites-available/cms
# Edit server_name and paths as needed
ln -s /etc/nginx/sites-available/cms /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

> **Analytics beacon:** `track.php` requires its own `location = /track.php` PHP-FPM block with `limit_req` rate limiting and `limit_except POST` to reject non-POST requests. The example config (`nginx.conf.example`) already includes this block — do not remove it or let the `/admin/` catch-all handle it.

> **Micropub endpoint:** `micropub.php` requires its own `location = /micropub.php` PHP-FPM block that explicitly forwards `HTTP_AUTHORIZATION` (`fastcgi_param HTTP_AUTHORIZATION $http_authorization;`). Without it, PHP-FPM does not see the bearer token and every request returns 401. The example config already includes this block.

---

## 7 — TLS certificate (Let's Encrypt)

```bash
snap install --classic certbot
ln -s /snap/bin/certbot /usr/bin/certbot
certbot --nginx -d example.com -d www.example.com
```

Certbot auto-installs the certificate paths and sets up renewal.

---

## 8 — Firewall

```bash
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp   # SSH
ufw allow 80/tcp   # HTTP → redirects to HTTPS
ufw allow 443/tcp  # HTTPS
ufw enable
```

---

## 9 — First login

Visit `https://example.com/admin/` and log in with the credentials set during setup.

Click **Settings** to enter your site URL, then **Rebuild entire site** on the dashboard to generate the initial HTML output.

### Recommended first-login steps

1. **Settings** — fill in site title, URL, description, author name, timezone, and footer text, then save
2. **Dashboard → Rebuild entire site** — generates the index and feed with your new settings
3. **Account → Set up two-factor authentication** — scan the QR code with an authenticator app, confirm with a code, and save your backup codes somewhere safe

---

## 10 — Two-factor authentication

TOTP 2FA is optional but strongly recommended. It is configured per-account in **Admin → Account**.

**Setup:**
1. Enter your password and click **Set up two-factor authentication**
2. Scan the QR code with Google Authenticator, Authy, 1Password, or any TOTP app; or enter the manual key
3. Enter the 6-digit code from the app to confirm setup
4. Copy and store the 8 backup codes — they will not be shown again

**After setup is enabled**, login requires two steps: password, then a 6-digit TOTP code. A backup code can be used instead of the TOTP code if the device is unavailable.

**Backup codes** are single-use. Regenerate them at any time from the Account page (requires password confirmation). Each regeneration invalidates all previous codes.

To **disable 2FA**, click "Disable two-factor authentication" on the Account page and confirm with your password.

---

## 11 — MarsEdit setup (optional)

The CMS exposes a WordPress-compatible XML-RPC API. To connect MarsEdit:

1. **Add Blog** → choose **WordPress**
2. **Endpoint URL:** `https://example.com/admin/xmlrpc.php`
3. **Username / Password:** your admin username and an **app password**. Create one in **Settings → Account**; your account password will not work here.

MarsEdit will show **Posts** and **Pages** sections. All CRUD operations, category/tag assignment, and media uploads work from the client. The same endpoint also supports the MetaWeblog API for other clients.

---

## Outgoing webmentions (cron)

The CMS can send webmention pings to external URLs linked from your published posts. Because endpoint discovery and pinging can take time, this runs as a CLI script rather than a web request:

```bash
php /var/www/cms/bin/send-webmentions.php           # send for posts updated since last run
php /var/www/cms/bin/send-webmentions.php --force   # re-send for all published posts
```

Add to your crontab (`crontab -e`) to run daily at 02:00:

```
0 2 * * * /usr/bin/php /var/www/cms/bin/send-webmentions.php >> /var/www/cms/storage/webmentions.log 2>&1
```

Verify the PHP binary path first: `which php`

The script exits with code `0` on success and `1` if any pings failed (useful for monitoring).

---

## Scheduled posts (cron)

**Required if you schedule posts.** Promotion used to happen only when somebody
knocked — `admin/bootstrap.php`, `admin/api.php` and `micropub.php` each ran the
scheduler inline — so a post set for 09:00 went live whenever the next request
happened to arrive, and that visitor paid for the whole build and syndication.

```bash
php /var/www/cms/bin/publish-scheduled.php             # publish anything due
php /var/www/cms/bin/publish-scheduled.php --dry-run   # list what is due, change nothing
php /var/www/cms/bin/publish-scheduled.php --quiet     # silent unless it published or failed
```

Add to the crontab of **the same user PHP-FPM runs as** (`sudo crontab -u
www-data -e`). This matters more here than for the other jobs: this script
writes HTML into the web root, and files left owned by another user make the
next web-triggered rebuild fail on permissions.

```
* * * * * /usr/bin/php /var/www/cms/bin/publish-scheduled.php --quiet >> /var/www/cms/storage/scheduler.log 2>&1
```

Every minute is deliberate — it is the resolution at which "publishes at 09:00"
is true. A run with nothing due is two queries and a settings write.

Runs are serialised by `data/scheduler.lock`, so a slow syndication call cannot
have a second run stacked behind it, and each completed run records a heartbeat
in the `scheduler_ran_at` setting.

The web entry points keep a fallback (`Scheduler::tick()`): while the heartbeat
is fresh they do nothing, and if it ages out they publish — after flushing the
response, so no visitor waits on the build. **The dashboard shows a warning when
the heartbeat has gone stale and posts are waiting**, which is how you find out
the cron has stopped. Don't rely on the fallback as the normal path: it only
fires when somebody happens to visit.

## Newsletter (cron)

**Required only if you use the EmailOctopus signup form.** New articles are
emailed from cron, never on the publish path. Set up the list, the four custom
fields and the *Started via API* automation first. The step-by-step guide is in
[docs/emailoctopus-setup.md](docs/emailoctopus-setup.md).

```bash
php /var/www/cms/bin/send-newsletter.php             # send the next article, if one is due
php /var/www/cms/bin/send-newsletter.php --dry-run   # show what would go out and to how many
php /var/www/cms/bin/send-newsletter.php --quiet     # silent unless it sent or failed
```

Add it to www-data's crontab, like the scheduler:

```
0-59/5 * * * * /usr/bin/php /var/www/cms/bin/send-newsletter.php --quiet >> /var/www/cms/storage/newsletter.log 2>&1
```

An article goes out about ten minutes after it is published. Only articles
published after the settings were first saved are ever sent, so enabling this
does not email the archive.

---

## Retention pruning (cron)

**Required.** `login_attempts`, `activity_log` and `page_views` grow with every
failed login, admin action and page view. Pruning used to happen inline on a
small fraction of admin page loads, which tied it to how often you happened to
be logged in — and never ran at all for the public endpoints that fill those
tables. It is now a CLI script:

```bash
php /var/www/cms/bin/prune.php             # delete expired rows
php /var/www/cms/bin/prune.php --dry-run   # report what would go, change nothing
```

Retention: login attempts 24 hours, activity log and page views 90 days.

Add to your crontab to run daily at 03:00, as the same user PHP-FPM runs as so
the WAL and journal files keep consistent ownership:

```
0 3 * * * /usr/bin/php /var/www/cms/bin/prune.php >> /var/www/cms/storage/prune.log 2>&1
```

---

## Image optimisation

New uploads automatically get WebP companions, downscaled to a longest edge of
1600px plus an 800px variant for phones. To generate them for images already in
`content/media/` — anything imported, or uploaded before this existed:

```bash
php /var/www/cms/bin/optimise-media.php --dry-run   # report what would be written
php /var/www/cms/bin/optimise-media.php             # write the companions
php /var/www/cms/bin/optimise-media.php --force     # rebuild existing companions
```

Originals are never modified or deleted; the `.webp` files sit alongside them and
pages fall back to the original wherever a companion is missing. Rebuild the site
afterwards (`php bin/build.php`) so pages start referencing them.

---

## Automated SQLite backup

```bash
# /etc/cron.daily/cms-backup
#!/bin/bash
DATE=$(date +%Y%m%d)
mkdir -p /var/backups/cms
sqlite3 /var/www/cms/data/cms.db ".backup '/var/backups/cms/cms-${DATE}.db'"
find /var/backups/cms -name "*.db" -mtime +30 -delete
```

```bash
chmod +x /etc/cron.daily/cms-backup
```

---

## Local development (Docker)

```bash
docker compose up --build
# Then in a second terminal:
docker compose exec php php bin/setup.php
```

Visit `http://localhost:8080/admin/`.

That starts PHP-FPM and Nginx only. The scheduler is behind a `scheduler` profile,
because `bin/publish-scheduled.php` syndicates as well as builds — pointed at a
database copied from a live site, it posts to the real accounts. Add
`--profile scheduler` when you mean to exercise it.

---

## Updating

```bash
cd /var/www/cms
git pull
composer install --no-dev --optimize-autoloader
# Log in to admin and click "Rebuild entire site"
```

Schema migrations run automatically on the next page load — no manual SQL needed.

---

## PHP extension reference

| Extension | Package | Purpose |
|---|---|---|
| `pdo_sqlite` | `php8.3-sqlite3` | SQLite database |
| `fileinfo` | `php8.3-fileinfo` | Upload MIME validation |
| `mbstring` | `php8.3-mbstring` | Required by league/commonmark and spomky-labs/otphp |
| `simplexml` | `php8.3-xml` | XML-RPC API request parsing |
| `gd` | `php8.3-gd` | OG image generation (requires FreeType) |
| `curl` | `php8.3-curl` | Mastodon & Bluesky API calls |
| `intl` | `php8.3-intl` | Locale-aware string handling |
| `session` | built-in | Admin sessions |
| `hash` | built-in | Content-hash diffing |
| `json` | built-in | Config/settings |
| `openssl` | built-in | Session security |
