# Max Arthur Macauliffe Public School — Website

Public school website (homepage) plus a separate, secured admin panel.

- **Public site**: no accounts, no login. Visitors can browse, subscribe to the newsletter, and use the contact, resume and online registration forms (CSRF + honeypot + time-trap + rate limit).
- **Admin panel**: at a non-guessable URL (`ADMIN_PATH`). Sign-in needs a password **and** TOTP 2FA. Roles: `super-admin`, `editor`, `viewer`.

Stack: Laravel 13 · PHP 8.4 · MySQL 8 (utf8mb4) · Vite · Tailwind CSS v4 · Pest · Pint · Larastan.

---

## 1. Running locally

Requirements: PHP 8.3+ (with `pdo_mysql`, `sodium`), Composer 2, Node 20+, MySQL 8.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Edit `.env` for local development:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_DATABASE=max_arthur_macauliffe_public_school
DB_USERNAME=...            # your local MySQL user
DB_PASSWORD=...
SESSION_SECURE_COOKIE=false   # local http only
MAIL_MAILER=log
ADMIN_SEED_EMAIL=you@example.com
```

Create the database (utf8mb4), migrate, seed, build:

```bash
mysql -u root -p -e "CREATE DATABASE max_arthur_macauliffe_public_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate
php artisan storage:link       # serves CMS image uploads from public/storage
php artisan db:seed            # roles/permissions + first super-admin (password printed ONCE)
npm run build                  # or: npm run dev (hot reload; CSP allows the Vite dev server locally)
php artisan serve
php artisan queue:work         # in another terminal: sends queued emails (alerts, notifications)
```

- Site: <http://127.0.0.1:8000>
- Admin: `http://127.0.0.1:8000/<ADMIN_PATH>/login`. Your first sign-in walks you through 2FA setup, then makes you change the temporary password.

Quality checks:

```bash
vendor/bin/pest                       # tests (SQLite in memory; CI runs them on MySQL 8)
vendor/bin/pint                       # code style
vendor/bin/phpstan analyse            # Larastan level 8
composer audit && npm audit
```

---

### Deploying to production

On the server, from the project folder: `./deploy.sh install` the first time, then `./deploy.sh` for every update. Details in the script header and `PRODUCTION_CHECKLIST.md`.

---

## 2. Project layout

```
app/
  Actions/{Auth,Admin,Site}/        single-purpose business actions (thin controllers call these)
  Http/Controllers/Site/            public controllers (HomeController, PageController, NewsletterController, ContactController, ResumeController, RegistrationController, RobotsController)
  Http/Controllers/Admin/           admin controllers (+ Admin/Auth for sign-in, 2FA, password flows)
  Http/Middleware/                  SecurityHeaders (CSP nonce), ConfigureAdminSession, idle timeout, …
  Http/Requests/{Site,Admin}/       Form Requests (all validation lives here)
  Policies/                         AdminPolicy, NewsletterSubscriberPolicy, ContactMessagePolicy, ResumePolicy, RegistrationPolicy, ActivityPolicy
  Services/{Auth,Security}/         2FA, lockout, sessions, device alerts, audit logging, spam guard
config/site.php                     ALL homepage content (text, links, images)
config/admin.php                    admin path, timeouts, lockout threshold, seed account
resources/views/
  layouts/site.blade.php            public layout (SEO, CSP nonce, @vite site bundle)
  layouts/admin.blade.php           admin shell; layouts/admin-auth.blade.php for sign-in screens
  site/home.blade.php               homepage, composed from components
  components/site/*                 header, footer, hero, one component per homepage section
  components/ui/*                   button, input, select, checkbox, alert, badge, card, form-group, section-heading, lines
  components/admin/*                sidebar, topbar, breadcrumb, stat-card, data-table, page-header
resources/css|js/site/app.*         public bundle (never loads admin assets)
resources/css|js/admin/app.*        admin bundle (never loads site assets)
routes/web.php                      public routes
routes/admin.php                    admin routes (prefix ADMIN_PATH, names admin.*)
```

---

## 3. Creating a reusable component

Anonymous Blade components live in `resources/views/components/{site,ui,admin}`.

```blade
{{-- resources/views/components/site/feature-card.blade.php --}}
@props(['title', 'text', 'icon' => null, 'href' => null])

<article {{ $attributes->merge(['class' => 'bg-white p-6 shadow-sm']) }}>
  @if ($icon)<img src="{{ asset($icon) }}" alt="" class="size-12" />@endif
  <h3 class="mt-4 font-['Poppins:Medium']">{{ $title }}</h3>
  <p class="mt-2 text-sm text-black/60">{{ $text }}</p>
  {{ $slot }}
  @isset($footer)<div class="mt-4">{{ $footer }}</div>@endisset
</article>
```

Use it:

```blade
<x-site.feature-card :title="$item['title']" :text="$item['text']" class="reveal">
  <x-slot:footer><x-ui.button variant="gold" :href="$item['url']">Read more</x-ui.button></x-slot:footer>
</x-site.feature-card>
```

Rules:
- Use `@props` defaults, `$attributes->merge()`, and named slots. Content comes in through props. Don't hardcode text in components.
- Output is escaped (`{{ }}`). Never use `{!! !!}` unless the value has gone through `clean()` (HTMLPurifier, strict profile in `config/purifier.php`).
- No inline `style=""` or `<script>`, because the CSP blocks them. Put CSS in `resources/css/...` and JS in `resources/js/...` using `data-*` hooks.
- Tailwind only scans the folders listed in `@source` in each CSS entry. Add new view folders there.

---

## 4. Adding a new public page

Simple content pages (About, Our Inspiration, Visionary Leader, Vision & Mission, Principal Message, School Objectives) share one controller, `App\Http\Controllers\Site\PageController`: the **route name is the view name**. A new page needs no PHP class:

1. **Content**: add `<page>_page` (title, meta_description, image, image_alt) and the page's sections to `config/site.php`.
2. **CMS**: add the page to `pages` in `config/cms.php` (`menu` = sidebar label, `label` = heading, `route`) and its sections under `sections` with `'group' => '<page>'`. The sidebar sub-menu entry, the page's section list, the admin form, validation and the "View page" button follow automatically.
3. **Route**: in `routes/web.php`, inside the `throttle:public` group:
   ```php
   Route::get('/vision', PageController::class)->name('vision');
   ```
4. **View**: `resources/views/site/vision.blade.php`. Copy `site/inspiration.blade.php` and reuse the components: `x-site.page-hero` (banner and breadcrumb), `x-site.profile-feature` (photo and text), `x-site.about-history` (text and wide photo), `x-site.feature-card` (gold card), `x-site.quote-box` (cream quote), `x-site.icon-callout` (navy icon card; `size="lg"`, `heading="h2"`), `x-site.split-row` (photo beside text with a blue/gold highlight or bullet `points`; `reverse` flips it, `compact` = 16:9 photo for lists), `x-site.principal-message card` (the homepage principal template as a card, fed its own content), `x-site.document-sections` (numbered text sections with bullet, A-B-C or 1-2-3 lists, for rule/policy pages; pair with `x-site.page-hero short` and `<main class="doc-page">`, see `site/admission-rules.blade.php`), `doc-page doc-page-split` + `doc-copy` (text beside an illustration, see `site/app-assistance.blade.php`), `x-site.app-preview` (CSS-only parent-app phone illustration), `x-site.person-card` inside `<ul class="people-grid">` (photo cards with name and one line, rows centred for any count; see `site/alumni.blade.php`), `x-site.disclosure-section` (numbered information or results table; see `site/disclosure.blade.php`), `x-site.erp-heading` and `x-site.erp-cards` (centred heading and icon cards; see `site/school-erp.blade.php`), and `x-ui.rich-text` / `RichText::inline` for `**bold**` and `[link text](url)` (only safe links: #, /path, https://, mailto:, tel:). Fonts are self-hosted in `resources/fonts` (Poppins; Roboto for document pages).
5. **Navigation**: replace the matching `#` placeholder in `config/site.php` with the literal path (`/vision`). Config can't call `route()` at cache time.
6. **Tests**: copy `tests/Feature/Site/InspirationPageTest.php`, and add the new section keys to `CMS_SECTIONS` in `tests/Feature/Admin/SiteContentTest.php`.

Any form on a public page must use a Form Request, `@csrf`, a named rate limiter, and the honeypot/time-trap from `SpamGuard` (see `NewsletterController`).

**Google reCAPTCHA** (v2 checkbox) protects the contact, resume and online registration forms once `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` are set in `.env` (then run `php artisan config:cache` in production). Only those pages load Google's scripts. To add it to another form: put `<x-site.recaptcha />` in the form, `use ChecksRecaptcha` in its Form Request, and add the page's route name to `Recaptcha::PAGES`. If Google cannot be reached or the secret key is wrong, forms are still accepted and `recaptcha.unavailable` is written to the security log.

---

## 5. Adding an admin module (with policy and permissions)

Example: a **Notices** module.

1. **Migration + model** with explicit `$fillable` (never pass `$request->all()` to a model):
   ```bash
   php artisan make:model Notice -m
   ```
2. **Permissions**: add them to the matrix in `database/seeders/RolesAndPermissionsSeeder.php`:
   ```php
   'super-admin' => [..., 'notices.view', 'notices.create', 'notices.update', 'notices.delete'],
   'editor'      => [..., 'notices.view', 'notices.create', 'notices.update'],
   'viewer'      => [..., 'notices.view'],
   ```
   Then run `php artisan db:seed --class=RolesAndPermissionsSeeder` (idempotent, safe in production).
3. **Policy**: `app/Policies/NoticePolicy.php` (auto-discovered). Check permissions explicitly:
   ```php
   public function update(Admin $admin, Notice $notice): bool
   {
       return $admin->hasPermissionTo('notices.update');
   }
   ```
4. **Form Requests**: `app/Http/Requests/Admin/StoreNoticeRequest.php`. Use `authorize()` → `$this->user('admin')->can('create', Notice::class)`. If you accept rich text, run it through `clean()` before saving.
5. **Controller** in `app/Http/Controllers/Admin/`. Call `Gate::authorize(...)` in every action, keep it thin, and move logic into `app/Actions/Admin/*`. Log important changes with `AuditLogger` or the `LogsActivity` trait on the model.
6. **Routes** in `routes/admin.php`, inside the `admin.password.changed` group. Add `->middleware('admin.confirm')` to destructive routes (delete, role changes).
7. **Views** in `resources/views/admin/notices/*` using `x-admin.page-header`, `x-admin.data-table`, `x-ui.*`. Add a sidebar entry in `components/admin/sidebar.blade.php` guarded by `can('viewAny', Notice::class)`.
8. **Tests**: guest redirect, 403 for roles without the permission, validation, CSRF.

File uploads (if a module needs them): validate extension **and** MIME (`mimes:` + `mimetypes:`), set `max:`, store on the private `local` disk with `Str::uuid()` names, strip EXIF (re-encode images), block executables, and serve files only through an authorised controller (`Storage::download()` after a policy check).

---

## 6. Rotating the admin path and keys

**Admin path** (do this if the URL leaks):
```bash
# .env
ADMIN_PATH=panel-<new random string>   # e.g. php -r "echo bin2hex(random_bytes(4));"
php artisan config:cache && php artisan route:cache
```
All admin sessions end, because the admin cookie is scoped to the old path. Tell your admins the new URL through a private channel. If `ADMIN_ROBOTS_DISALLOW=true`, robots.txt updates automatically.

**Application key** (`APP_KEY`): it encrypts sessions, cookies, 2FA secrets, recovery codes and the newsletter time-trap. Rotate it without losing encrypted data:
```bash
# 1. Move the current key to APP_PREVIOUS_KEYS (comma-separated) in .env
APP_PREVIOUS_KEYS=base64:OLD_KEY_HERE
# 2. Generate a new key
php artisan key:generate --force
php artisan config:cache
```
Laravel decrypts with previous keys and encrypts with the new one. Recovery codes are HMAC-hashed with `APP_KEY`, so after rotation every admin should regenerate them (Security → Regenerate recovery codes). Keep the old key in `APP_PREVIOUS_KEYS` as long as registrations saved with it exist (their Aadhaar number and medical history are encrypted); otherwise remove it after a reasonable period.

**Database and mail credentials**: change them at the provider, update `.env`, then run `php artisan config:cache` and `php artisan queue:restart`.

**Compromised admin account**: a super-admin opens Admin users → *Reset password* and *Reset 2FA*. Both revoke all of that admin's sessions.

---

## 7. Editing site content (CMS)

Admin → **Site content** edits the public pages without touching code. It's a sidebar sub-menu with one entry per page (Homepage, About School, …, Header & footer); each opens that page's sections:

- **Show / hide** any homepage section (hero, about, academics, campus life, news, principal, birthdays, gallery, admission banner).
- **Change text and links** in every section, plus site-wide parts: top bar, navigation menu, contact details, social links, footer and SEO.
- **Replace images** (JPG, PNG or WebP, up to 8 MB). Uploads are re-encoded and resized to at most 2400px, given random names and stored in `storage/app/public/cms`. Every image field also has **Choose from library**: a searchable picker with the uploaded photos the site uses now (newest first), the site photos and the icons, so one photo can be reused on several pages. When a save, reset or removed row leaves an upload unused by every section (shown or hidden), it is deleted automatically; a photo still used elsewhere is kept. `php artisan cms:prune-uploads [--dry-run]` sweeps any leftovers by hand.
- **Media** (sidebar): every uploaded photo and design image with its size and the sections that use it; click to open full size. Editors can delete an upload (after password confirmation): any section still using it gets its original design photo back (or the crest if the field has none). Design images are part of the code and cannot be deleted. Deletions are in the audit log.
- **Lists** (stages, news items, birthdays, gallery photos, menu links, footer columns) can be added to, reordered and removed.
- **Reset to default** returns a section to the content in `config/site.php` (asks for the password first).

Permissions: super-admin and editor can edit; viewer can only look. Every save, show/hide and reset is written to the audit log.

### Gallery page

Admin → **Gallery** works like an ACF repeater with a gallery field: each row is a category with its own photos. Add, rename and drag categories; add many photos at once, drag them into order or into another category, write captions under them, open one to add a longer text (shown in the lightbox), alt text or hide it, and press **Save gallery**. `/gallery` shows the categories and photos in exactly that order, with a filter (`/gallery?category={slug}` can be shared; the slug survives a rename) and a lightbox (`resources/js/site/gallery.js`, no library). The banner and heading are under Site content → Gallery.

Photos upload as soon as they are chosen (one request each, so the server's upload limit applies per photo) but appear on the site only after saving; uploads left unsaved for a day are deleted at the next save. **Choose existing** adds copies of photos already in the gallery or on other pages, so deleting one never affects the other. Files (JPG, PNG or WebP, up to 8 MB or the server's PHP limit if that is lower) are re-encoded as WebP and stored in `storage/app/public/gallery` with a 900px copy for the grid, apart from the Media library. The save sends one JSON document (`GalleryController@update` → `App\Actions\Cms\SaveGallery`) and deletes only what the admin removed, never what is merely missing from it. Permissions: `gallery.view`, `gallery.update`, `gallery.delete`.

### Fee Structure and Book List pages

`/fee-structure` and `/book-list` share the layout of Mandatory Public Disclosure (`layouts/disclosure.blade.php`), with one accordion per class (`x-site.disclosure-accordion`). Site content → Fee Structure / Book List edits everything. The **page name** (with the year) is one field: the banner, browser title, admin menu and every top bar, menu and footer link to the page follow it (`named_by` in `config/cms.php`), while the address stays the same. Each class is a repeater row with its own repeater of table rows; rows copied from a spreadsheet can be pasted into the first box. The columns (up to 8, shared by every class of the page) are a repeater too; rows store their text by a column's permanent slot, so renaming or moving a column keeps the data. Site content forms are sent as one JSON field (`App\Support\PackedForm`), so long lists are not cut off by PHP's `max_input_vars`.

### Uploaded images on Wasabi

With `UPLOADS_DISK=wasabi`, CMS and gallery uploads are stored in the Wasabi bucket instead of `storage/app/public`. The database holds only the path (`storage/gallery/x.jpg`), the same on either disk; `App\Support\SiteImage` turns it into a signed link, so the bucket can stay private. Needs `league/flysystem-aws-s3-v3` and the `WASABI_*` values in `.env`.

To switch: add the keys, run `php artisan cms:copy-uploads-to-wasabi`, set `UPLOADS_DISK=wasabi`, then `php artisan optimize`. Each environment uses its own folder in the bucket (`WASABI_FOLDER`, default `APP_ENV`); never share one, because saving content deletes uploads that installation's database does not use. Design photos (`public/images/site`) load from a WebP copy in the bucket's `site` folder, refreshed by every `deploy.sh`; after changing one by hand run `php artisan cms:copy-uploads-to-wasabi`. The logo and icons stay on the server.

Resumes and admission documents have their own switch: set `DOCUMENTS_DISK=wasabi`, run `php artisan optimize`, then `php artisan documents:move-to-wasabi`, which deletes each file from the server once its copy is verified. They go to a private `documents` folder, never get a link, and are still downloaded through the admin panel only. Keep the bucket private.

### Contact Us form and emails

`/contact` posts to `ContactController` → `SendContactMessage`. Each message is stored (Admin → **Messages**, with an unread count; delete needs the password and is audited) and two emails go out automatically right after the visitor's page loads (`defer()` → `App\Jobs\SendContactEmails`, no queue worker needed; a failed send is logged and never shown to the visitor):

1. **To the school office** (`CONTACT_ADMIN_EMAIL` in `.env`) with the full message. Reply-To is the visitor, so pressing Reply in the mail app answers them; the admin page also has **Reply by email**.
2. **Automatic reply to the visitor** (the Email field): thank-you message, reference number, received time (India time, `SITE_DISPLAY_TIMEZONE`), the school's phone, email and address, and a website button. Replies to it go to the school email. The message paragraphs and the signature are editable under Site content → Contact Us. It repeats only the first name, never the subject or message, because anyone can type any address into the form. At most 2 per address per hour.

Both are branded HTML emails with a plain-text version: `resources/views/mail/layout.blade.php` (navy header, embedded crest from `public/images/mail/crest.png`, inline styles only) and `resources/views/mail/contact/*.blade.php`, sent by `App\Mail\ContactReceipt` and `App\Mail\ContactOfficeNotice`.

Emails need a real mailer: set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` in `.env` (for Gmail: smtp.gmail.com, port 587, and an App Password), (other alerts still use `php artisan queue:work`). With `MAIL_MAILER=log` they are only written to `storage/logs/laravel.log`.

The page shows an embedded Google map above an **Open in Google Maps** button. The place is plain text (Admin → Site content → Contact Us, “Place shown on the map”; empty hides the map). The CSP allows the frame on this page only, and it loads when the visitor scrolls near it. Google may then set cookies in that frame.

### Resume form (job applications)

`/resume` works like Contact Us: `ResumeController` → `SubmitResume` → `App\Jobs\SendResumeEmails`. Each application appears in Admin → **Resumes** (search, download, delete with password). The school office (`CONTACT_ADMIN_EMAIL`) gets the details with the file attached, and the applicant gets an automatic reply. The subject list and the reply text are editable under Site content → Resume.

The file (PDF, JPG or PNG, up to 5 MB, `ResumeRequest::MAX_FILE_KILOBYTES`) is stored with a random name in `storage/app/private/resumes` (or on Wasabi, see above), never under `public/`. The only way to reach it is the admin download, which checks the `resumes.view` permission. Images are re-encoded (`App\Support\ImageSanitizer`, shared with the CMS uploads) and stored by `App\Support\PrivateUpload`; PDFs are kept as sent. Deleting an application also deletes its file, but not the copy already emailed to the office.

### Online Registration form (admissions)

`/online-registration` → `RegistrationController` → `SubmitRegistration`. Each request appears in Admin → **Registrations** with a reference number, which is also shown to the parent (the form has no email field, so there is no automatic reply). The class list and texts are editable under Site content → Online Registration.

It holds children's personal data, so:
- Aadhaar number and medical history are encrypted in the database (with `APP_KEY`: keep old keys in `APP_PREVIOUS_KEYS`, see §6, or they become unreadable).
- The office email has only name, class, parents and phone numbers; everything else, and the files, stay in the admin panel.
- `registrations.view` is given to super-admin and editor, not to viewer.
- Photo and DMC (up to 5 MB each) are in `storage/app/private/registrations`, handled like resume files.

The captcha code on Online Registration comes from the form token (`SpamGuard::code()`) and changes on every page view; it is replaced by reCAPTCHA when that is on. Both forms draw their fields with `x-site.form-field`.

How it works: `config/site.php` holds the defaults and `config/cms.php` is the schema of what is editable. The admin form, validation and saving are all generated from the schema. Saved sections live in the `site_sections` table and are merged over the defaults by `App\Services\Cms\SiteContent`, cached until the next save. All text is escaped on output. Links accept only `#`, `#anchor`, `/path`, `http(s)://`, `mailto:` and `tel:`.

**Making a new field editable:** output it in the Blade component from `$site[...]`, add its default to `config/site.php`, then add one line to that section's `fields` in `config/cms.php` (the field types are listed at the top of that file). No migration is needed.

**Adding a new homepage section:** add its defaults to `config/site.php`, a component in `components/site/`, a line in `site/home.blade.php` wrapped in `@if ($visible['key'] ?? true)`, and an entry in `config/cms.php` with `'group' => 'page', 'toggleable' => true`. Then add the key to `CMS_SECTIONS` in `tests/Feature/Admin/SiteContentTest.php`.

---
## 8. Security overview

| Area | Implementation |
|---|---|
| Admin auth | `admin` guard only (framework `web` guard removed), password → TOTP (forced enrolment) → forced password change |
| 2FA | Encrypted secret, replay-protected TOTP, 8 single-use HMAC-hashed recovery codes |
| Passwords | Argon2id; min 12, mixed case, number, symbol, HIBP `uncompromised()`, last 5 blocked |
| Brute force | Rate limits (login 5/min email+IP, 2FA 5/min, newsletter 5/h, contact, resume and registration forms 5/h each + 2 auto-replies/h per address, public 60/min, admin 120/min); lockout after 10 failures + email |
| Sessions | DB driver, encrypted; regenerate on login, invalidate on logout; 30 min idle timeout; separate admin cookie (SameSite=Strict, path-scoped); sessions list and revoke |
| Re-auth | Password confirmation (15 min) before delete, role/email change, 2FA changes, recovery codes, session revocation |
| HTTP | Nonce CSP (no unsafe-inline), HSTS, nosniff, XFO DENY, Referrer-Policy, Permissions-Policy, COOP/CORP |
| Audit | spatie/activitylog (who, what, IP, UA, before/after), read-only Audit Log page, daily `security` log channel (90 days) |
| Alerts | Email on new-device sign-in and on account lockout (queued) |

Known trade-off: `robots.txt` is public, so `Disallow: /<ADMIN_PATH>/` reveals the path. Set `ADMIN_ROBOTS_DISALLOW=false` to omit it. Admin responses always send `X-Robots-Tag: noindex` either way.
