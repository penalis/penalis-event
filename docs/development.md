# Development, Testing, Release & QA Guide

---

## 1. Development Setup & Commands

### Prerequisites

- **WordPress 6.0+** with pretty permalinks enabled
- **PHP 8.2+**
- **Node.js 24 LTS** (`.nvmrc` pins `24`; minimum `22.12+`)
- **MySQL / MariaDB** with InnoDB enabled

### Common Commands

Run from the plugin root directory:

```bash
# Install PHP tooling (WPCS + test scripts)
composer install --no-interaction --prefer-dist --no-progress

# Install frontend build and lint dependencies
npm ci

# Lint TypeScript, run typecheck, and compile Vite bundles into build/
npm run check

# Development watch server (optional)
npm run dev

# Syntax-check plain admin/registration JS
node --check assets/js/admin.js assets/js/event-register.js

# PHP 8.2+ syntax lint across all shipped PHP files
find . -maxdepth 3 -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l

# Run WordPress Coding Standards lint and plain-PHP domain policy tests
composer check
```

Copy or symlink the plugin directory into `wp-content/plugins/penalis-event/` in your local WordPress installation and ensure `npm run build` has generated `build/manifest.json`.

---

## 2. Test Architecture

`tests/run-tests.php` executes without requiring a running WordPress instance or database because all pure business rules live in `Penalis_Event_Policy`. Current coverage includes:

- Indonesian phone number normalization (`08...`, `+62...`, `62...`, separators) and validation
- Instagram handle normalization and format validation
- Slug normalization and ticket code prefix normalization + formatting
- 192-bit token generation, SHA-256 hashing, and token extraction from `/event/t/<token>/` URLs or bare hex strings
- CSV formula injection neutralization (`=`, `+`, `-`, `@`, tab, CR)
- Indonesian date formatters (long `Minggu, 27 Desember 2026`, compact `Minggu, 27 Des 2026`), WIB time ranges, and WIB `datetime-local` <-> UTC conversions
- Real-time `effective_status()` transitions (`scheduled`, `open`, `full`, `closed` by deadline, `coming_soon`, legacy `upcoming`/`full` mapping) and `is_closed_by_deadline()`
- Custom Canva invitation config sanitization and clamping
- Safe legal URL sanitization (`privacy_url`, `terms_url`)
- Trusted proxy CIDR sanitization, IPv4/IPv6 CIDR matching, and anti-spoofing `resolve_client_ip()` resolution

Whenever you add or change pure domain logic in `Penalis_Event_Policy`, add matching assertions to `tests/run-tests.php`.

---

## 3. CI/CD & Release Pipeline

### Continuous Integration (`.github/workflows/ci.yml`)

Runs on every push and pull request targeting `main`:
1. **`php`** — `composer install`, PHP 8.2 syntax check across all tracked `.php` files, `composer lint` (`phpcs.xml.dist`), `php tests/run-tests.php`, and `bash -n scripts/deploy-release.sh`.
2. **`frontend`** — Node 24 (`.nvmrc`), `npm ci`, `node --check` on plain JS assets, `npm run check` (ESLint + `tsc --noEmit` + Vite build), and manifest validation proving `build/manifest.json` contains both `src/ticket.ts` and `src/checkin.ts` with existing output files.

### Automated Release & Atomic VPS Deploy (`.github/workflows/release.yml`)

Triggered when pushing a version tag (`v*`, e.g. `v1.0.0`):

1. **Version synchronization check** — Fails fast if the Git tag disagrees with any of:
   - `penalis-event.php` header `Version:`
   - `PENALIS_EVENT_VERSION` in `penalis-event.php`
   - `readme.txt` `Stable tag:`
   - `package.json` `"version"`
2. **Quality gate** — Runs PHP 8.2 lint, `tests/run-tests.php`, plain JS syntax check, and `npm run check`.
3. **ZIP packaging & audit** — Produces `penalis-event-<version>.zip` containing only runtime files (`penalis-event.php`, `uninstall.php`, `readme.txt`, `license.txt`, `assets/`, `includes/`, `templates/`, `build/`). Rejects the release if `build/manifest.json` is missing or if `src/`, `tests/`, `docs/`, `node_modules/`, or `.github/` leaked into the archive.
4. **GitHub Release** — Publishes the release and attaches the ZIP asset.
5. **Production VPS Deploy (`deploy` job)** — Uses the `production` GitHub Environment secrets (`SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS`, `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `REMOTE_BASE`, `POST_DEPLOY_CMD`) to extract the release into `${REMOTE_BASE}/releases/penalis-event/<version>`, atomically swap `current`, execute `POST_DEPLOY_CMD`, verify HTTP `200` on `https://penalis.com/` and `https://penalis.com/event/`, automatically roll back on failure, and retain the 5 newest releases.

### Preparing a Release

1. Update version in all four places (`penalis-event.php` header + constant, `readme.txt` `Stable tag:` + `Changelog` + `Upgrade Notice`, `package.json`, `package-lock.json`).
2. Run all local quality checks (`php -l`, `php tests/run-tests.php`, `node --check`, `npm run check`).
3. Commit (`chore: release vX.Y.Z`) and create an annotated tag:
   ```bash
   git tag -a vX.Y.Z -m "Release vX.Y.Z"
   git push origin main vX.Y.Z
   ```

---

## 4. Manual QA Checklist Before Production Release

- [ ] **Clean activation:** Tables created cleanly, `/event/` loads without 404, no sample data inserted.
- [ ] **Public catalog:** `/event/` shows Segmen cards; `/event/<segmen>/` shows Fragmen cards with thumbnails, badges, and Ulasan/Dokumentasi links for finished editions.
- [ ] **Route metadata:** Check that public event pages emit one description, one canonical link, and one Open Graph title and URL for the current page. Check that tickets, the scanner, and event 404s only emit the page title and one `noindex` robots tag for SEO metadata. Confirm Rank Math still handles the site homepage.
- [ ] **SEO overrides:** Set and clear a title, description, and OG image for the catalog, a segment, and a fragment. Compare the title and description placeholders with the public page metadata after clearing the overrides. Confirm the visible page content and canonical URL retain their automatic values.
- [ ] **Registration lifecycle:** Verify `Coming Soon` (`TBA`), `Segera Dibuka` (future WIB open time), `Pendaftaran Dibuka` (with optional deadline note), `Kuota Penuh` (reopens when a seat is cancelled before deadline), and `Pendaftaran Ditutup` (deadline expired).
- [ ] **Registration quota panel:** Check that the quota card appears above the registration card and displays remaining seats, the occupancy bar, and the compact WIB deadline when configured. Verify full registration shows the filled capacity and a full bar in the quota card.
- [ ] **Registration shortcut:** On a phone, verify the date, time, and venue appear on separate rows. Check that **Daftar Sekarang** and direct links to `#pendaftaran` land at the start of the registration sidebar, with the quota card first when present. On desktop, verify the sidebar is visible and the shortcut is hidden.
- [ ] **Invitation template requirement:** Save a fragment without an image in Draft or Coming Soon. Verify both the edit form and quick **Buka Pendaftaran** action require an image when setting **Pendaftaran Dibuka**, including a future opening time. Add an image and retry.
- [ ] **E-Ticket & PNG:** Register a test participant and verify **Pendaftaran berhasil** appears above the cards, then reload and check **Tiket aktif**. Check that the desktop layout pairs equal-width 9:16 cards and aligned action rows. Repeat with a long participant name or venue and verify that the ticket can grow without clipping or shrinking its QR code. Verify that the ticket and its actions come first on mobile. Download the 960 px wide PNG and check the matching field order, long-text wrapping, and QR scan. Check the copy action and donation section. Open **Bagikan Undangan** and check that its initial Story matches the preview. Check the **Senja** fallback on a legacy ticket with no template. After check-in, verify the centered banner and e-ticket, and check that checked-in and cancelled tickets omit the preview and share action.
- [ ] **Check-in Scanner:** Open `/event/check-in/` as staff (verify guests are redirected to login). In **Kamera**, click **Aktifkan Kamera** and scan a QR code. After the 3.5-second debounce, repeat the scan and check that the ticket is already checked in. Switch to **Scanner USB** and verify camera capture stops. Set the scanner to USB HID keyboard with an Enter suffix, then scan a dummy QR code from a phone screen. Verify the full ticket URL submits once, the result appears in session history, and the field is cleared and ready for the next scan. To simulate a USB scanner, paste a dummy ticket URL and press Enter or click **Verifikasi Tiket**. For manual check-in, enter an unused ticket code, verify **Cari Tiket** shows the participant and fragment before attendance is recorded, then use **Konfirmasi Check-in**. Check that unknown, cancelled, and already checked-in tickets do not offer confirmation. Verify WP Admin remains available for lost or unreadable tickets.
- [ ] **USB scanner focus:** With **Scanner USB** selected, click a blank area of the check-in page and verify that the USB field regains focus. Verify that the manual field, buttons, links, and selected text retain their normal behavior. Switch to **Kamera** and verify that a blank-area click leaves focus alone.
- [ ] **WP Admin manual check-in:** In the participant list, verify the **Check-in** prompt shows the selected participant name and ticket code. Dismiss the prompt and confirm the status stays unchanged. Accept it and confirm attendance is recorded.
- [ ] **Admin console & Settings:** Verify all 4 Pengaturan tabs (`Umum & Brand`, `Dukung Penalis`, `Registrasi & Fragmen`, `Keamanan & Data`) save independently without overwriting other tabs, media pickers work, CSV export opens cleanly in Excel, and rate-limit reset restores defaults.
