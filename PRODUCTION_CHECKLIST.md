# Production checklist

Tick every item before the first deploy, and re-check after infrastructure changes.

## Environment (`.env`)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` generated on the server (`php artisan key:generate`), never reused from another environment
- [ ] `APP_URL=https://…` (exact canonical host; used for canonical/OG URLs, CORS and the forced root URL)
- [ ] `ADMIN_PATH` set to a new random value (not the example `panel-x7k2`, never `admin`)
- [ ] `ADMIN_SEED_EMAIL` set to a real mailbox; seeder run once; printed password stored in a password manager; first sign-in done (2FA enrolled, password changed)
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_DRIVER=database`
- [ ] `HASH_DRIVER=argon2id` (PHP built with Argon2 support: `php -r "var_dump(defined('PASSWORD_ARGON2ID'));"`)
- [ ] `TRUSTED_PROXIES` set to your load balancer / proxy IPs only (not `*` unless the app is reachable only through the proxy)
- [ ] `LOG_LEVEL=warning` (or `error`), `LOG_STACK=daily`
- [ ] `MAIL_*` configured with a real SMTP / API provider; `MAIL_FROM_ADDRESS` on your domain with SPF, DKIM and DMARC
- [ ] `NEWSLETTER_NOTIFY_EMAIL` set (optional)
- [ ] `.env` is owned by the deploy user, mode `600`, not web-readable, not in git

## Database (MySQL 8)
- [ ] Database created with `utf8mb4` / `utf8mb4_unicode_ci`
- [ ] Dedicated app user with only `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES` on this schema (no `SUPER`, `FILE`, `GRANT`)
- [ ] MySQL not exposed to the internet; TLS between app and DB if they are on different hosts
- [ ] Automated, encrypted, off-site backups with a tested restore

## Deploy steps
**Use `./deploy.sh`** — it runs all of the steps below with safety checks and a live smoke test:
`./deploy.sh install` (first time), `./deploy.sh` (every update), `./deploy.sh check` (checks only). Read the header of the script before the first run.

What it runs:
```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan storage:link       # public/storage -> storage/app/public (CMS image uploads)
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # idempotent
php artisan optimize          # config, route, view, event caches
php artisan queue:restart
```
- [ ] `node_modules` not deployed (or not web-accessible); only `public/build` is needed
- [ ] `storage/` and `bootstrap/cache/` writable by PHP only; everything else read-only

## Web server
- [ ] Document root is `public/`. Nothing above it is reachable (`.env`, `vendor/`, `storage/`, `.git/`)
- [ ] HTTPS only; HTTP → HTTPS 301 redirect; TLS 1.2+; valid certificate with auto-renewal
- [ ] HSTS active (sent by the app). Consider HSTS preload once stable
- [ ] `server_tokens off` / `ServerTokens Prod`; `expose_php = Off` in php.ini
- [ ] PHP: `display_errors=Off`, `log_errors=On`, `allow_url_include=Off`, `session.use_strict_mode=1`, OPcache on
- [ ] Upload limit of at least 12 MB on admin paths, `/resume` and `/online-registration` (CMS images max 8 MB, resumes max 5 MB, registrations two files of max 5 MB: `upload_max_filesize`, `post_max_size`, nginx `client_max_body_size`); about 1 MB elsewhere
- [ ] PHP execution disabled under `public/storage/` (nginx: no `fastcgi_pass` there; Apache: `php_flag engine off`). Uploads are re-encoded images with random names; this is defence in depth
- [ ] If `UPLOADS_DISK=wasabi`: access key limited to the image bucket, `WASABI_FOLDER` not shared with another installation, bucket versioning or a second copy as the backup
- [ ] If `DOCUMENTS_DISK=wasabi`: public access to the bucket is off (an unsigned link returns 403); it holds personal data
- [ ] `storage/app/public` (uploaded site images and gallery photos, unless they are on Wasabi) and `storage/app/private` (resumes and admission documents: personal data, so encrypt the backup) included in backups
- [ ] Long-cache headers for `/build/*` and `/images/*` (files are fingerprinted or static)
- [ ] Optional: WAF / rate limiting at the edge; restrict `ADMIN_PATH` by IP allow-list or VPN if staff locations are fixed

## Background processes
- [ ] Queue worker under a supervisor (systemd / Supervisor): `php artisan queue:work --tries=3 --max-time=3600`
- [ ] Scheduler cron: `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1` (prunes the audit log and failed jobs)

## Security verification after deploy
- [ ] <https://securityheaders.com> and <https://observatory.mozilla.org> grade A or better
- [ ] `curl -I https://your-site/` shows CSP with nonce, HSTS, X-Frame-Options DENY, nosniff, Referrer-Policy, Permissions-Policy, COOP
- [ ] `/login`, `/register`, `/admin`, `/up`, `/storage/x` return 404
- [ ] `/<ADMIN_PATH>/login` returns `X-Robots-Tag: noindex` and a `SameSite=Strict; Secure; HttpOnly` cookie scoped to the admin path
- [ ] A test newsletter sign-up arrives in Admin → Subscribers; a 6th submission within an hour gets 429
- [ ] New-device sign-in email arrives
- [ ] Error pages show the custom design, with no stack traces
- [ ] `robots.txt` reviewed (`ADMIN_ROBOTS_DISALLOW` decision made consciously)

## Ongoing
- [ ] Dependabot PRs reviewed weekly; CI (Pint, Larastan, Pest, `composer audit`, `npm audit`) green before merge
- [ ] `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` set (v2 checkbox, live domain registered with Google); a test form is sent and the security log has no `recaptcha.unavailable`
- [ ] `storage/logs/security-*.log` monitored or shipped to a SIEM (failed logins, lockouts, spam blocks)
- [ ] Audit Log reviewed monthly by a super-admin
- [ ] Admin accounts reviewed quarterly; leavers deleted immediately
- [ ] `APP_KEY` / `ADMIN_PATH` rotation procedure known (see README §6)
