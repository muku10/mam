#!/usr/bin/env bash
# =============================================================================
#  Max Arthur Macauliffe Public School — production deploy script
# =============================================================================
#
#  Run on the production server, from the project folder, as the deploy user
#  (not root, not the web-server user):
#
#    ./deploy.sh install     First time on a new server
#    ./deploy.sh             Every later update (after uploading / pulling new code)
#    ./deploy.sh check       Only run the safety checks and the live smoke test
#
#  Before the first run:
#    1. Upload the code (WITHOUT .env, node_modules, vendor, storage/logs).
#    2. Create the MySQL 8 database (utf8mb4) and a dedicated user, e.g.:
#         CREATE DATABASE max_arthur_macauliffe_public_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#         CREATE USER 'mam_app'@'localhost' IDENTIFIED BY '<strong password>';
#         GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
#               ON max_arthur_macauliffe_public_school.* TO 'mam_app'@'localhost';
#    3. Point the web server's document root at  <this folder>/public  (HTTPS only).
#    4. Run ./deploy.sh install  — it creates .env from .env.example and stops,
#       so you can fill it in. Then run ./deploy.sh install again.
#
#  The script stops at the first error. It never prints or changes secrets,
#  except the one-time super-admin password on first install.
#
#  Options (environment variables):
#    SKIP_NPM=1      Do not build front-end assets here (upload public/build
#                    from your computer after "npm ci && npm run build").
#    PHP=/path/php   PHP binary to use (default: php)
#    WEB_USER=www-data   Web-server user that needs write access to storage/
# =============================================================================

set -Eeuo pipefail

cd "$(dirname "$0")"
APP_DIR="$(pwd)"
PHP="${PHP:-php}"
MODE="${1:-update}"

# ---------- output helpers ---------------------------------------------------
bold=$'\e[1m'; red=$'\e[31m'; green=$'\e[32m'; yellow=$'\e[33m'; reset=$'\e[0m'
step() { printf '\n%s==> %s%s\n' "$bold" "$*" "$reset"; }
ok()   { printf '   %s✓%s %s\n' "$green" "$reset" "$*"; }
warn() { printf '   %s!%s %s\n' "$yellow" "$reset" "$*"; WARNINGS=$((WARNINGS + 1)); }
fail() { printf '   %s✗ %s%s\n' "$red" "$*" "$reset"; ERRORS=$((ERRORS + 1)); }
die()  {
  printf '\n%sDeploy stopped:%s %s\n' "$red" "$reset" "$*" >&2
  if ((MAINTENANCE == 1)); then
    "$PHP" artisan up >/dev/null 2>&1 || true
    printf '   Site taken out of maintenance mode (previous version still running).\n' >&2
  fi
  exit 1
}
ERRORS=0; WARNINGS=0; MAINTENANCE=0

# Read a value from .env without executing it (strips quotes and comments).
env_get() {
  local line
  line="$(grep -E "^[[:space:]]*$1=" .env 2>/dev/null | tail -n 1 || true)"
  line="${line#*=}"; line="${line%%#*}"
  line="${line%"${line##*[![:space:]]}"}"
  line="${line#\"}"; line="${line%\"}"; line="${line#\'}"; line="${line%\'}"
  printf '%s' "$line"
}

case "$MODE" in
  install|update|check) ;;
  -h|--help|help) sed -n '2,33p' "$0"; exit 0 ;;
  *) die "Unknown mode '$MODE'. Use: install | update | check" ;;
esac

[[ "$(id -u)" -eq 0 ]] && die "Do not run as root. Run as the deploy user that owns this folder."
[[ -f artisan ]] || die "Run this from the project folder (artisan not found)."

# =============================================================================
# 1. Server requirements
# =============================================================================
check_requirements() {
  step "Checking server requirements"

  command -v "$PHP" >/dev/null || die "PHP not found. Install PHP 8.3+ (or set PHP=/path/to/php)."
  if "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then
    ok "PHP $("$PHP" -r 'echo PHP_VERSION;')"
  else
    die "PHP 8.3 or newer is required (found $("$PHP" -r 'echo PHP_VERSION;'))."
  fi

  local ext modules missing=()
  modules="$("$PHP" -m 2>/dev/null)"
  for ext in pdo_mysql mbstring openssl tokenizer xml ctype json fileinfo gd bcmath curl; do
    grep -qix "$ext" <<<"$modules" || missing+=("$ext")
  done
  ((${#missing[@]} == 0)) && ok "PHP extensions present" || die "Missing PHP extensions: ${missing[*]}"

  "$PHP" -r 'exit(defined("PASSWORD_ARGON2ID") ? 0 : 1);' \
    && ok "Argon2id password hashing available" \
    || die "PHP was built without Argon2 (PASSWORD_ARGON2ID). Install a PHP build with libargon2."

  "$PHP" -r 'exit(function_exists("imagewebp") ? 0 : 1);' \
    && ok "GD supports WebP (CMS image uploads)" \
    || warn "GD has no WebP support: WebP uploads in Site content will fail (JPG/PNG still work)."

  command -v composer >/dev/null || die "Composer not found. Install it: https://getcomposer.org/download/"
  ok "Composer $(composer --version 2>/dev/null | awk '{print $3}')"

  if [[ "${SKIP_NPM:-0}" == "1" ]]; then
    ok "SKIP_NPM=1: front-end assets must be uploaded in public/build"
  elif command -v npm >/dev/null; then
    ok "Node $(node -v 2>/dev/null) / npm $(npm -v 2>/dev/null)"
  else
    warn "npm not found: assets will not be built here. Upload public/build (see SKIP_NPM)."
    SKIP_NPM=1
  fi

  local upload
  upload="$("$PHP" -r 'echo ini_get("upload_max_filesize");')"
  ok "PHP upload_max_filesize = $upload (CMS images need ≥ 8M, resumes and registrations ≥ 5M; post_max_size ≥ 12M)"
}

# =============================================================================
# 2. .env safety checks
# =============================================================================
check_env() {
  step "Checking .env"

  if [[ ! -f .env ]]; then
    cp .env.example .env
    chmod 600 .env
    printf '\n   Created .env from .env.example (permissions 600).\n'
    printf '   %sEdit it now%s: APP_URL, DB_*, ADMIN_PATH, ADMIN_SEED_EMAIL, MAIL_*, TRUSTED_PROXIES.\n' "$bold" "$reset"
    printf '   Then run:  ./deploy.sh install\n\n'
    exit 0
  fi

  local v
  [[ "$(env_get APP_ENV)" == "production" ]] && ok "APP_ENV=production" || fail "APP_ENV must be 'production'"
  [[ "$(env_get APP_DEBUG)" == "false" ]] && ok "APP_DEBUG=false" || fail "APP_DEBUG must be 'false'"

  v="$(env_get APP_URL)"
  if [[ "$v" == https://* && "$v" != *example.com* ]]; then ok "APP_URL=$v"; else fail "APP_URL must be your real https:// address (now: '${v}')"; fi

  v="$(env_get ADMIN_PATH)"
  if [[ -z "$v" || "$v" == "admin" || "$v" == "panel-x7k2" || "$v" == "change-me"* ]]; then
    fail "ADMIN_PATH must be set to your own random value (e.g. panel-$("$PHP" -r 'echo bin2hex(random_bytes(4));'))"
  elif [[ ! "$v" =~ ^[A-Za-z0-9_-]{6,64}$ ]]; then
    fail "ADMIN_PATH may contain only letters, numbers, - and _ (6–64 characters)"
  else
    ok "ADMIN_PATH is set (kept private, not printed)"
  fi

  [[ -n "$(env_get DB_DATABASE)" && -n "$(env_get DB_USERNAME)" ]] && ok "Database name and user set" || fail "DB_DATABASE and DB_USERNAME must be set"
  [[ "$(env_get DB_USERNAME)" != "root" ]] && ok "Database user is not root" || fail "Use a dedicated database user, not root"
  [[ -n "$(env_get DB_PASSWORD)" ]] && ok "Database password set" || fail "DB_PASSWORD is empty"

  [[ "$(env_get SESSION_SECURE_COOKIE)" == "true" ]] && ok "SESSION_SECURE_COOKIE=true" || fail "SESSION_SECURE_COOKIE must be 'true'"
  [[ "$(env_get SESSION_ENCRYPT)" == "true" ]] && ok "SESSION_ENCRYPT=true" || fail "SESSION_ENCRYPT must be 'true'"
  [[ "$(env_get HASH_DRIVER)" == "argon2id" ]] && ok "HASH_DRIVER=argon2id" || fail "HASH_DRIVER must be 'argon2id'"

  v="$(env_get MAIL_MAILER)"
  if [[ "$v" == "log" || "$v" == "array" || -z "$v" ]]; then warn "MAIL_MAILER='$v': security emails (lockouts, new devices) will not be delivered"; else ok "MAIL_MAILER=$v"; fi

  v="$(env_get LOG_LEVEL)"
  [[ "$v" == "debug" ]] && warn "LOG_LEVEL=debug in production (use warning or error)" || ok "LOG_LEVEL=${v:-default}"

  if [[ "$MODE" == "install" ]]; then
    v="$(env_get ADMIN_SEED_EMAIL)"
    [[ "$v" == *@* && "$v" != *example.com && "$v" != *.test ]] && ok "ADMIN_SEED_EMAIL set" || fail "ADMIN_SEED_EMAIL must be a real mailbox"
  fi

  local perms
  perms="$(stat -c '%a' .env 2>/dev/null || stat -f '%Lp' .env)"
  if [[ "$perms" == "600" || "$perms" == "400" || "$perms" == "640" ]]; then ok ".env permissions $perms"; else chmod 600 .env; ok ".env permissions fixed to 600 (were $perms)"; fi

  ((ERRORS == 0)) || die "$ERRORS problem(s) in .env. Fix them and run the script again."
}

# =============================================================================
# 3. Build and migrate
# =============================================================================
bring_up() {
  if ((MAINTENANCE == 1)); then
    "$PHP" artisan up >/dev/null 2>&1 || true
    MAINTENANCE=0
  fi
}
on_error() {
  local line=$1
  printf '\n%sError on line %s.%s ' "$red" "$line" "$reset" >&2
  if ((MAINTENANCE == 1)); then
    printf 'Taking the site out of maintenance mode.\n' >&2
    bring_up
  fi
  printf 'Fix the problem and run the script again. Logs: storage/logs/\n' >&2
}
trap 'on_error $LINENO' ERR

deploy() {
  local first_install=0
  [[ "$MODE" == "install" ]] && first_install=1

  if ((first_install == 0)) && [[ -f vendor/autoload.php ]]; then
    step "Maintenance mode on (visitors see the 503 page)"
    "$PHP" artisan down --retry=60 --refresh=30 >/dev/null
    MAINTENANCE=1
    ok "Site is in maintenance mode"
  fi

  step "Installing PHP dependencies"
  composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist
  composer audit --no-dev --locked || warn "composer audit reported advisories, review them"

  if [[ -z "$(env_get APP_KEY)" ]]; then
    step "Generating APP_KEY (first install only)"
    "$PHP" artisan key:generate --force --no-interaction
    ok "APP_KEY generated. Back up .env: losing this key makes 2FA secrets and sessions unreadable"
  fi

  if [[ "${SKIP_NPM:-0}" != "1" ]]; then
    step "Building front-end assets"
    npm ci --include=dev --no-audit --no-fund
    npm run build
    rm -rf node_modules
    ok "Built public/build (node_modules removed)"
  fi
  [[ -f public/build/manifest.json ]] || die "public/build/manifest.json is missing. Build the assets (npm ci && npm run build) and upload public/build."

  step "Storage folders and permissions"
  mkdir -p storage/app/private storage/app/public/cms storage/app/public/gallery storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
  find storage bootstrap/cache -type d -exec chmod 775 {} + 2>/dev/null || true
  find storage bootstrap/cache -type f -exec chmod 664 {} + 2>/dev/null || true
  if [[ -n "${WEB_USER:-}" ]]; then
    chgrp -R "$WEB_USER" storage bootstrap/cache 2>/dev/null \
      && ok "storage/ and bootstrap/cache/ group set to $WEB_USER" \
      || warn "Could not chgrp to $WEB_USER (run: sudo chgrp -R $WEB_USER storage bootstrap/cache)"
  fi
  [[ -L public/storage ]] || "$PHP" artisan storage:link --no-interaction >/dev/null
  ok "public/storage link in place (CMS image uploads)"

  step "Database"
  "$PHP" artisan config:clear >/dev/null
  "$PHP" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\DB::connection()->getPdo();' >/dev/null 2>&1 || die "Cannot connect to the database. Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD."
  ok "Connected"
  "$PHP" artisan migrate --force --no-interaction
  "$PHP" artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction >/dev/null
  ok "Roles and permissions up to date"

  if ((first_install == 1)); then
    step "Creating the first super-admin"
    printf '   The password below is shown %sONCE%s. Copy it into a password manager now.\n' "$bold" "$reset"
    "$PHP" artisan db:seed --class=SuperAdminSeeder --force --no-interaction
  fi

  step "Optimising"
  "$PHP" artisan optimize:clear >/dev/null
  "$PHP" artisan optimize
  "$PHP" artisan cache:clear >/dev/null    # also refreshes the cached homepage content
  ok "Config, routes, views and events cached"

  if [[ "$(env_get UPLOADS_DISK)" == "wasabi" ]]; then
    step "Design photos on Wasabi"
    "$PHP" artisan cms:copy-uploads-to-wasabi --design-only --no-interaction || die "Could not copy the design photos to Wasabi. Check the WASABI_* values in .env."
  fi

  step "Restarting queue workers"
  "$PHP" artisan queue:restart >/dev/null
  ok "Workers will restart after their current job"

  bring_up
  ok "Site is live"
}

# =============================================================================
# 4. Smoke test against the live site
# =============================================================================
smoke_test() {
  step "Smoke test (live site)"
  command -v curl >/dev/null || { warn "curl not found, skipping"; return; }

  local url admin headers code
  url="$(env_get APP_URL)"; url="${url%/}"
  admin="$(env_get ADMIN_PATH)"

  code="$(curl -s -o /dev/null -w '%{http_code}' "$url/" || true)"
  [[ "$code" == "200" ]] && ok "Homepage returns 200" || fail "Homepage returned $code (check the web server, then storage/logs/laravel-*.log)"

  headers="$(curl -sI "$url/" || true)"
  local h
  for h in 'content-security-policy:.*nonce-' 'strict-transport-security:' 'x-frame-options: DENY' 'x-content-type-options: nosniff' 'referrer-policy:' 'permissions-policy:' 'cross-origin-opener-policy:'; do
    grep -qi "^$h" <<<"$headers" && ok "Header ${h%%:*}" || fail "Missing header: ${h%%:*}"
  done
  grep -qi '^x-powered-by:' <<<"$headers" && warn "X-Powered-By header is exposed (set expose_php = Off)" || true

  code="$(curl -s -o /dev/null -w '%{http_code}' "http://${url#https://}/" || true)"
  [[ "$code" =~ ^30[18]$ ]] && ok "HTTP redirects to HTTPS" || warn "http:// returned $code (expected a 301 redirect to https://)"

  for p in login register admin up storage/x .env; do
    code="$(curl -s -o /dev/null -w '%{http_code}' "$url/$p" || true)"
    [[ "$code" == "404" || "$code" == "403" ]] && ok "/$p is not reachable ($code)" || fail "/$p returned $code (expected 404)"
  done

  headers="$(curl -sI "$url/$admin/login" || true)"
  grep -qi '^HTTP/[0-9.]* 200' <<<"$headers" && ok "Admin login page responds" || fail "Admin login page did not return 200"
  grep -qi '^x-robots-tag: noindex' <<<"$headers" && ok "Admin pages are noindex" || fail "Admin pages are missing X-Robots-Tag: noindex"
  grep -i '^set-cookie:' <<<"$headers" | grep -qi 'secure' && ok "Admin cookie is Secure" || fail "Admin cookie is not Secure"
  grep -i '^set-cookie:' <<<"$headers" | grep -qi 'samesite=strict' && ok "Admin cookie is SameSite=Strict" || fail "Admin cookie is not SameSite=Strict"
}

# =============================================================================
# 5. One-time server setup reminders (cannot be automated safely here)
# =============================================================================
reminders() {
  step "Server setup to confirm (once)"
  cat <<EOF
   Queue worker (security emails, notifications) — Supervisor example,
   /etc/supervisor/conf.d/mam-worker.conf:
       [program:mam-worker]
       command=$PHP $APP_DIR/artisan queue:work --tries=3 --max-time=3600
       user=${WEB_USER:-www-data}
       autostart=true
       autorestart=true
       stopwaitsecs=3600
       stdout_logfile=$APP_DIR/storage/logs/worker.log
     then: sudo supervisorctl reread && sudo supervisorctl update

   Scheduler (prunes audit log and failed jobs) — crontab -e for ${WEB_USER:-www-data}:
       * * * * * $PHP $APP_DIR/artisan schedule:run >> /dev/null 2>&1

   Backups: the database AND $APP_DIR/storage/app/public (uploaded images) AND
   $APP_DIR/storage/app/private (resumes, admission documents) AND .env.
   Full list: PRODUCTION_CHECKLIST.md
EOF
}

# =============================================================================
case "$MODE" in
  check)
    check_requirements
    check_env
    smoke_test
    ;;
  install|update)
    check_requirements
    check_env
    deploy
    smoke_test
    [[ "$MODE" == "install" ]] && reminders
    ;;
esac

printf '\n'
if ((ERRORS > 0)); then
  printf '%sFinished with %d problem(s) and %d warning(s) — see ✗ above.%s\n' "$red" "$ERRORS" "$WARNINGS" "$reset"
  exit 1
fi
printf '%sDone.%s %d warning(s).\n' "$green" "$reset" "$WARNINGS"
if [[ "$MODE" == "install" ]]; then
  printf 'Next: sign in at %s/<ADMIN_PATH>/login, set up 2FA and change the password.\n' "$(env_get APP_URL)"
fi
