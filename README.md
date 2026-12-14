# Penalis Event

A self-contained WordPress plugin that provides an offline community event
directory, zero-friction participant registration, instant QR digital tickets,
personal invitation share cards, and a venue QR check-in console for the
[Penalis](https://penalis.com) literary community (`penalis.com/event/...`).

Penalis Event runs entirely inside WordPress using three custom InnoDB tables,
native capabilities (`edit_others_posts` for staff, `manage_options` for
settings), WordPress REST API endpoints, server-rendered PHP templates inside
the active theme, and lightweight vanilla TypeScript bundles compiled with
Vite — with no external SaaS backend and no React runtime overhead.

---

## Key Features

- **Public Event Directory & Theme-Native Routes (`/event/`)** — Renders inside
  the active WordPress theme (`get_header()` / `get_footer()`) under a strictly
  scoped `.penalis-event-root` container across `/event/` (segment catalog),
  `/event/<segmen>/` (segment detail & fragment grid), and
  `/event/<segmen>/<fragmen>/` (fragment detail, live quota bar, and
  registration form), with dual Light/Dark mode support
  (`html[data-theme="dark"]`, preserving white quiet zones on QR tickets and
  QRIS frames). The catalog, segments, and fragments have optional SEO titles,
  meta descriptions, and Open Graph images with automatic fallbacks.
- **Zero-Friction Public Registration** — Visitors register without creating an
  account, logging in, or verifying OTPs. Validates Indonesian phone/WhatsApp
  numbers (`+62`/`08` normalization), Instagram handles, attendance categories
  (*Hadir Sebagai*), optional email/notes, honeypot traps, and configurable
  Privacy Policy / Terms of Service consent. On smaller screens, the fragment
  header links directly to the form while registration is open. Append
  `#pendaftaran` to a fragment URL to link to its registration section, including
  its status when registration is unavailable.
- **Automated WIB Registration Windows & Coming Soon (`TBA`)** — Admins choose
  from 6 manual lifecycle states (`Draft`, `Coming Soon`, `Pendaftaran Dibuka`,
  `Pendaftaran Ditutup`, `Selesai`, `Dibatalkan`). When set to `open`,
  `Penalis_Event_Policy::effective_status()` automatically computes
  **Segera Dibuka**, **Pendaftaran Dibuka**, **Kuota Penuh**, or
  **Pendaftaran Ditutup** in real time from optional WIB `datetime-local`
  open/close windows and live seat counts. Planned editions marked **Coming
  Soon** render `TBA` for unannounced dates or venues.
- **Instant Boarding-Pass QR E-Ticket (`/event/t/<token>/`)** — Generates a
  192-bit bearer token (persisted only as a 64-char SHA-256 digest) and renders
  a strict no-PII ticket card with compact Indonesian dates (`Minggu, 27 Des
  2026`), QR Code, dynamic-height Canvas 2D PNG download, and copy-link action.
- **Personal Invitation Share Cards (QR-Free)** — Active tickets show a
  personalized Story preview next to the e-ticket on desktop and below it on
  mobile. Participants can share or download Story (`9:16`) and Feed (`1:1`)
  PNGs before check-in. In `wp-admin`, add a custom Story template before
  setting a fragment to **Pendaftaran Dibuka**.
  **Senja** is the preview fallback when the custom image is unavailable.
- **Community Support ("Dukung Penalis")** — Unified support section pairing
  voluntary QRIS donation cards (independently toggleable on event detail pages
  and E-Tickets, with an accessible `<dialog>` modal) and a global volunteer
  recruitment card.
- **Staff QR Check-in Scanner (`/event/check-in/`)** — Staff-only
  (`edit_others_posts`) two-column workspace with camera and USB HID scanning
  (`@zxing/browser`), 3.5-second scan debounce, Web Audio chime, ticket-code
  lookup and confirmation for manual check-in, and session history.
- **Centralized `wp-admin` Console (`Penalis Event`)** — Manage **Segmen
  Event**, **Fragmen** (including **Ulasan** & **Dokumentasi** links for
  finished events), participant search/filter, manual check-in, capacity-releasing
  cancellation, formula-safe UTF-8 CSV export, a 2-column vertical sidebar
  **Pengaturan** console (**Umum & Brand**, **Dukung Penalis**, **Registrasi &
  Fragmen**, **Keamanan & Data**), and a **Penalis Event — Agenda & Peserta**
  WP Dashboard widget on `/wp-admin/index.php`.
- **Concurrency, Cache & Proxy Safety** — Per-edition MySQL advisory lock
  (`GET_LOCK`) + transaction `SELECT ... FOR UPDATE` preventing last-seat
  overbooking and active phone duplicates; atomic conditional `UPDATE` check-in;
  `DONOTCACHEPAGE` + `Cache-Control: no-store, private` headers; and configurable
  rate limits with anti-spoofing IPv4/IPv6 CIDR trusted proxy resolution.

---

## Requirements

| Component | Version | Notes |
| --- | --- | --- |
| WordPress | 6.0+ | Requires pretty permalinks enabled |
| PHP | 8.2+ | Production runtime |
| MySQL / MariaDB | InnoDB | Required for `START TRANSACTION`, `FOR UPDATE`, and `GET_LOCK` |
| Node.js & npm | Node 22.12+ (`.nvmrc` pins `24`), npm 10+ | Build-time only (not needed on the WordPress server) |

---

## Quick Start

### Option A: Install from a Release ZIP

1. Download `penalis-event-<version>.zip` from
   [GitHub Releases](https://github.com/penalis/penalis-event/releases).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**, upload the
   ZIP, and activate **Penalis Event**.
3. Visit **Settings → Permalinks** and click **Save Changes** once.
4. Open **Penalis Event → Pengaturan** to configure defaults, then create your
   first **Segmen Event** and **Fragmen**.

### Option B: Build from Source

```bash
git clone https://github.com/penalis/penalis-event.git
cd penalis-event

npm ci
npm run build
```

Copy or symlink the plugin directory into `wp-content/plugins/penalis-event/`
(ensuring the generated `build/` directory is present) and activate the plugin.

---

## Development & Quality Checks

```bash
# Install dev & build dependencies
composer install
npm ci

# WPCS coding standards + plain-PHP domain & rate-limiter tests
composer check

# Frontend ESLint (--max-warnings=0), TypeScript check & Vite production build
npm run check

# Plain JS & deploy script syntax checks
node --check assets/js/admin.js assets/js/event-register.js
bash -n scripts/deploy-release.sh

# PHP 8.2 syntax lint across shipped & test PHP files
find . -maxdepth 3 -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

---

## Documentation

Detailed technical documentation is maintained in [`docs/`](docs/):

- [**Architecture & Data Model**](docs/architecture.md) — System overview, file
  map, InnoDB table schemas (v7), lifecycle & `effective_status()` state machine,
  public routes, Share Card & E-Ticket rendering, and Settings architecture.
- [**REST API & Frontend Contracts**](docs/rest-api.md) — Reference for
  `penalis-event/v1/register`, `penalis-event/v1/checkin`, and `penalis-event/v1/checkin/manual`, HTTP status codes,
  validation errors, and inline JSON bootstrap payloads.
- [**Security, Privacy & Concurrency Model**](docs/security.md) — Trust
  boundaries, 192-bit SHA-256 bearer tokens, no-PII ticket invariant, MySQL
  locks & transactions, rate limiting & trusted proxy CIDR matching, CSV safety,
  and full-page cache bypass.
- [**Development, Testing, Release & QA Guide**](docs/development.md) — Build
  commands, test suite structure, CI/CD release & atomic VPS deploy pipeline,
  version synchronization, and manual QA checklist.
- [**AI Agent Orientation (`AGENTS.md`)**](AGENTS.md) — Context, invariants, and
  working conventions for AI coding assistants.

---

## License

Licensed under the [GNU General Public License v2.0 or later](license.txt).
