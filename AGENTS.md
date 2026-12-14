# AGENTS.md — Penalis Event

Orientation for any AI agent working on **Penalis Event**, a self-contained WordPress plugin for Penalis offline community event registration, instant QR digital tickets, personal invitation share cards, and venue QR check-in.

Deeper reference documentation lives in [`docs/architecture.md`](docs/architecture.md), [`docs/rest-api.md`](docs/rest-api.md), [`docs/security.md`](docs/security.md), and [`docs/development.md`](docs/development.md).

Language convention: **code, comments, documentation, commit messages, and this file are English. User-facing copy (public pages & `wp-admin`) is Indonesian** (retaining familiar digital terms like *check-in*, *QR code*, *slug*, *draft*, *download*, *share*, *scanner*, *Coming Soon*, *TBA*). In Indonesian UI copy, always use **Segmen** (for `series`) and **Fragmen** (for `editions`).

---

## 1. Overview & Language Convention

Orientation for AI agents working on **Penalis Event**, a self-contained WordPress plugin for Penalis offline community event registration, instant QR digital tickets, personal invitation share cards, and venue QR check-in.

Penalis (*Penalis Komunitas Seni*) periodically hosts free offline literary gatherings (*Hari Raya Tulisan*, *Bahas Karya*, *Tahoe Isi*). Participants register in advance because venue seating is limited, and the Penalis team manages everything inside `wp-admin` alongside `penalis.com` rather than maintaining a separate web app.

Core UX invariants (do not break these):
- **Zero-friction registration:** No account, no login, no OTP, no required email. A visitor fills Name, Instagram, Indonesian Phone/WhatsApp, Attendance Category (*Hadir Sebagai*), optional Email/Notes, and Privacy Policy (plus optional Terms of Service) consent, and immediately receives their digital QR ticket.
- **Native site look:** Public `/event/...` pages render inside the main WordPress theme via `get_header()` / `get_footer()`, styled under `.penalis-event-root` (matching `penalis.com`'s 1280px `--penalis-surface` container and `#7c3aed` / `#0f766e` tokens, plus `html[data-theme="dark"]` dual Light/Dark mode tokens that explicitly preserve `#ffffff` quiet zones on `.pe-qris-frame` and `.pe-ticket-qr-frame`) so CSS never bleeds into the theme.
- **Lightweight frontend:** Server-rendered PHP templates + vanilla TypeScript bundles built with Vite (`src/ticket.ts` and `src/checkin.ts`). Do **not** pull in React unless a future feature genuinely demands it.
- **Clean activation:** Activating the plugin creates empty tables and flushes rewrite rules — never auto-seed sample data.

---

## 2. Architecture & File Map

- `penalis-event.php` — Plugin bootstrap, `PENALIS_EVENT_VERSION`, `Penalis_Event_` autoloader, activation/deactivation hooks (requires PHP 8.2+, WP 6.0+).
- `uninstall.php` — Opt-in cleanup only (`penalis_event_remove_data_on_uninstall === '1'`).
- `includes/class-plugin.php` — Boots `Schema`, `Frontend`, `Rest_Api`, and `Admin`.
- `includes/class-schema.php` — Three custom InnoDB tables via `dbDelta()` (`SCHEMA_VERSION = '7'`), idempotent migrations (`upcoming` -> `coming_soon`, `full` -> `open`), centralized settings (`default_settings()`, `settings()`), and Media Library resolvers (`qris_image_url()`, `brand_logo_url()`, `brand_icon_url()`, `default_og_image_url()`).
- `includes/class-policy.php` — Pure PHP domain rules (manual vs real-time `effective_status()`, WIB `Asia/Jakarta` <-> UTC datetime helpers, Indonesian long/short date & time formatters, Indonesian phone & IG normalization, slug & ticket prefix normalization, 192-bit bearer token generation + SHA-256 hashing, token extraction from URL or bare hex, ticket code formatting, safe legal URL sanitization, IPv4/IPv6 CIDR trusted proxy & client IP resolution, CSV formula neutralization, custom Canva invitation config sanitization). Keep this class free of WordPress runtime dependencies so plain-PHP unit tests stay fast.
- `includes/class-rate-limiter.php` — Hybrid atomic IP rate limiter (`wp_cache_add()` + `wp_cache_incr()` with external object cache / Redis; MySQL `GET_LOCK` fixed-window transient fallback in local dev) using configurable limits/windows and anti-spoofing trusted proxy IP resolution.
- `includes/class-repository.php` — CRUD and atomic concurrency operations for series, editions, and registrations.
- `includes/class-rest-api.php` — `/wp-json/penalis-event/v1/register` (public + honeypot + configurable rate limit), plus staff `/checkin` and `/checkin/manual` routes (`edit_others_posts` + `X-WP-Nonce` + shared check-in rate limit).
- `includes/class-frontend.php` — Rewrite rules, query vars, template router, OG/noindex meta tags, `DONOTCACHEPAGE` + `nocache_headers()`, and Vite `build/manifest.json` loader.
- `includes/class-admin.php` — `wp-admin` **Penalis Event** coordinator/facade (`Semua Event`, `Segmen Event`, `Scanner Check-in`, **Pengaturan**, shared SEO fields & admin notices) delegating to focused modules: `includes/class-admin-widget.php` (`Penalis_Event_Admin_Widget`), `includes/class-admin-editions.php` (`Penalis_Event_Admin_Editions`), `includes/class-admin-series.php` (`Penalis_Event_Admin_Series`), `includes/class-admin-settings.php` (`Penalis_Event_Admin_Settings` across 4 tabs: `Umum & Brand`, `Dukung Penalis`, `Registrasi & Fragmen`, `Keamanan & Data`), and `includes/class-admin-actions.php` (`Penalis_Event_Admin_Actions` for `admin-post.php` and CSV export).
- `templates/` — `event-home.php`, `event-series.php`, `event-edition.php`, `event-ticket.php`, `event-checkin.php`, and `partials/` (`support-section.php`, `donation-modal.php`, `qris-dialog.php`).
- `assets/` — Scoped `css/frontend.css` (with `html[data-theme="dark"]` dark-mode overrides and white QR/QRIS quiet zones), `css/admin.css`, `js/event-register.js`, `js/admin.js`, and default `images/` (`qris-penalis.webp`, `logo.png`, `icon.png`).
- `src/` — Vite TypeScript entrypoints and modules:
  - `src/ticket.ts` (`qrcode` + dynamic-height Canvas 2D PNG E-Ticket renderer + copy-link + Share Card modal trigger)
  - `src/share-card.ts` & `src/share-card-modal.ts` (QR-free invitation Share Card generator for Story `9:16` / Feed `1:1` + custom Canva Story `9:16` template rendering)
  - `src/checkin.ts` (`@zxing/browser` rear-camera QR scanner + USB HID keyboard input + 3.5s scan debounce + Web Audio chime + manual ticket-code lookup and confirmation + session history)
- `tests/run-tests.php` — Plain-PHP domain policy and repository transaction tests.

---

## 3. Public Routes & Capabilities

| Route | Purpose | Access | Caching |
| --- | --- | --- | --- |
| `/event/` | Segment catalog | Public | `DONOTCACHEPAGE` |
| `/event/<segmen>/` | Segment overview + fragment cards | Public | `DONOTCACHEPAGE` |
| `/event/<segmen>/<fragmen>/` | Fragment details, quota, registration form, Dukung Penalis | Public (`draft` visible to staff only) | `DONOTCACHEPAGE` + `nocache_headers()` |
| `/event/t/<token>/` | Digital QR ticket (bearer credential) | Anyone with token (`noindex`) | `DONOTCACHEPAGE` + `Cache-Control: no-store, private` |
| `/event/check-in/` | Camera and USB QR scanner for venue staff | `edit_others_posts` (redirects guests to login) | `DONOTCACHEPAGE` + `Cache-Control: no-store, private` |

Admin capabilities:
- `edit_others_posts` (Editor & Administrator): Manage Segmen, Fragmen, Participants, Manual Check-in, Cancel, CSV Export, QR Scanner.
- `manage_options` (Administrator only): **Pengaturan** (`penalis-event-settings`).

---

## 4. Security, Privacy & Concurrency Invariants

1. **Bearer ticket tokens:** Raw 48-char hex tokens (192 bits) are **never** stored in MySQL; only `ticket_token_hash` (64-char SHA-256 hex) is persisted.
2. **No PII on public ticket page:** `lookup_ticket_by_token()` and `templates/event-ticket.php` must **never** expose phone number, email address, or personal notes.
3. **Single-source-of-truth effective status:** Stored status is never overwritten to `full`; `Penalis_Event_Policy::effective_status()` evaluates WIB schedule windows and `registration_count >= capacity` in real time for display and inside the registration transaction so cancellations or capacity increases reopen registration automatically before the deadline.
4. **Atomic capacity & duplicate enforcement:** Registration and cancellation acquire the same per-edition MySQL advisory lock (`GET_LOCK('penalis_event_reg_<id>', 5)`) before starting a transaction and locking the edition row with `SELECT ... FOR UPDATE`. Registration checks active duplicates by `normalized_phone`. Both paths roll back participant and capacity changes together on failure.
5. **Atomic check-in:** QR scans and manual ticket-code confirmations use the same conditional update (`status = 'confirmed' AND checked_in_at IS NULL`). Manual lookup is read-only and confirmation requires the nonce returned for that ticket code.
6. **Trusted proxy anti-spoofing:** Proxy headers (`CF-Connecting-IP`, `X-Forwarded-For`) are honored ONLY when `REMOTE_ADDR` matches a configured IP/CIDR entry in `trusted_proxies`.
7. **CSV safety:** Always emit UTF-8 BOM (`\xEF\xBB\xBF`) and pass every cell through `Penalis_Event_Policy::sanitize_csv_cell()` to neutralize `=`, `+`, `-`, `@`, `\t`, `\r`.
8. **Cache bypass:** All `/wp-json/penalis-event/*` responses and dynamic `/event/*` routes must never be cached by WP Super Cache or reverse proxies.

---

## 5. Verification Gates & Release Checklist

When bumping the plugin version, update all four places together (verified automatically by `.github/workflows/release.yml`):
1. `penalis-event.php` header `Version:`
2. `PENALIS_EVENT_VERSION` in `penalis-event.php`
3. `readme.txt` `Stable tag:` and `== Changelog ==`
4. `package.json` and `package-lock.json` `"version"`

Run all quality checks from the plugin root directory before finishing any task:

```bash
composer check                                                            # WPCS lint (phpcs.xml.dist) + policy tests
npm run check                                                             # eslint --max-warnings=0 && tsc --noEmit && vite build
node --check assets/js/admin.js assets/js/event-register.js               # Plain JS syntax check
bash -n scripts/deploy-release.sh                                         # Deploy script syntax check
find . -maxdepth 3 -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

Note: `build/` is gitignored; make sure `npm run build` has been run locally after editing `src/*.ts`. Release ZIPs built by `.github/workflows/release.yml` automatically compile and bundle `build/`.
