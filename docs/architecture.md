# Architecture & Data Model

Technical reference for **Penalis Event**, covering repository layout, custom InnoDB database schemas, real-time edition lifecycle evaluation, public routing, E-Ticket & Share Card rendering, and the WordPress Admin console.

---

## 1. Repository & Runtime Layout

```text
penalis-event/
├── .github/
│   ├── dependabot.yml                 Weekly npm + monthly GitHub Actions updates
│   └── workflows/
│       ├── ci.yml                     PHP 8.2 lint, policy tests, TS check & Vite build
│       └── release.yml                Tag verification, ZIP packaging, GitHub Release & VPS deploy
├── assets/
│   ├── css/
│   │   ├── admin.css                  wp-admin console & 2-column vertical sidebar Settings styles
│   │   └── frontend.css               Strictly scoped public styles (.penalis-event-root + dark-mode overrides)
│   ├── images/
│   │   ├── icon.png                   Default Share Card watermark icon
│   │   ├── logo.png                   Default E-Ticket & Share Card brand logo
│   │   └── qris-penalis.webp          Default QRIS voluntary donation image
│   └── js/
│       ├── admin.js                   Auto-slug, confirm prompts, declarative Media Library pickers, Canva drag preview
│       └── event-register.js          Public registration form submit, inline error mapping, QRIS modal trigger
├── build/                             Vite production output & manifest.json (gitignored, bundled in release ZIP)
├── docs/                              Technical reference docs (architecture, rest-api, security, development)
├── includes/
│   ├── class-plugin.php               Boots Schema, Frontend, Rest_Api, and Admin on plugins_loaded
│   ├── class-schema.php               InnoDB tables (dbDelta), migrations, settings store & media URL resolvers
│   ├── class-policy.php               Pure PHP domain rules (WP-independent for fast unit tests)
│   ├── class-rate-limiter.php         Hybrid atomic IP rate limiter (object cache + GET_LOCK transient fallback) with trusted proxy CIDR support
│   ├── class-repository.php           CRUD & atomic transactional operations (GET_LOCK + FOR UPDATE)
│   ├── class-rest-api.php             Registration, QR check-in, and manual ticket-code check-in REST endpoints
│   ├── class-frontend.php             /event/* rewrite rules, router, OG/noindex meta, Vite manifest loader & open_event_announcement()
│   ├── class-admin.php                wp-admin console coordinator/facade (menus, assets, Scanner launcher, shared SEO fields & notices)
│   ├── class-admin-widget.php         WP Dashboard overview widget (`Penalis Event — Agenda & Peserta`)
│   ├── class-admin-editions.php       Semua Event list, Fragmen create/edit form & participant detail screen
│   ├── class-admin-series.php         Segmen Event create/edit/list screen
│   ├── class-admin-settings.php       2-column vertical sidebar Pengaturan (4 tabs) & save/reset handlers
│   └── class-admin-actions.php        admin-post.php CRUD/check-in/cancel handlers & UTF-8 CSV participant export
├── src/
│   ├── ticket.ts                      E-Ticket QR canvas, dynamic-height PNG renderer, copy link & Share Card trigger
│   ├── share-card.ts                  QR-free Story (9:16) & Feed (1:1) Canvas 2D generator + custom Canva template
│   ├── share-card-modal.ts            Accessible Share Card preview & Web Share / PNG download dialog
│   └── checkin.ts                     Camera and USB HID QR scanning, manual ticket-code lookup and confirmation, session history
├── templates/
│   ├── event-home.php                 /event/ — Segment catalog
│   ├── event-series.php               /event/<segmen>/ — Segment detail & fragment cards
│   ├── event-edition.php              /event/<segmen>/<fragmen>/ — Fragment detail, quota & registration form
│   ├── event-ticket.php               /event/t/<token>/ — Boarding-pass QR E-Ticket
│   ├── event-checkin.php              /event/check-in/ — Staff two-column QR check-in workspace
│   └── partials/
│       ├── support-section.php        Unified "Dukung Penalis" section (QRIS + Volunteer cards)
│       ├── donation-modal.php         Standalone QRIS card for E-Ticket page
│       └── qris-dialog.php            Shared accessible <dialog> QRIS popup
├── tests/
│   ├── run-tests.php                  Plain-PHP unit tests for Penalis_Event_Policy & rate limiter
│   └── repository-transactions.php    Atomic registration capacity & transaction lock tests
├── AGENTS.md                          AI agent orientation (CLAUDE.md symlinked to AGENTS.md)
├── README.md                          GitHub repository overview
├── readme.txt                         WordPress plugin directory metadata & changelog
├── license.txt                        GNU GPL v2.0 or later
├── penalis-event.php                  Plugin bootstrap & Penalis_Event_ autoloader
└── uninstall.php                      Opt-in data removal (tables + options)
```

---

## 2. Database Schema (Schema v7, InnoDB)

Managed by `Penalis_Event_Schema::install_tables()` via `dbDelta()`, tracked in option `penalis_event_schema_version` (`'7'`).

### `{prefix}penalis_event_series` (Segmen Event)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint unsigned` PK | Auto-increment |
| `name` | `varchar(160)` | Segment display name (e.g. *Hari Raya Tulisan*) |
| `slug` | `varchar(160)` UNIQUE | URL segment `/event/<slug>/` |
| `description` | `text NULL` | Segment description |
| `thumbnail_id` | `bigint unsigned` | Optional Media Library attachment ID (`0` if unset) |
| `seo_title`, `meta_description` | `text` | Optional title and description overrides for public metadata |
| `og_image_id` | `bigint unsigned` | Optional Open Graph attachment ID (`0` if unset) |
| `sort_order` | `int` INDEX | Manual display order on `/event/` (ascending, ties broken by `name ASC`, default `0`) |
| `created_at`, `updated_at` | `datetime` | UTC timestamps |

### `{prefix}penalis_event_editions` (Fragmen)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint unsigned` PK | Auto-increment |
| `series_id` | `bigint unsigned` INDEX | Parent segment ID |
| `name` | `varchar(160)` | Fragment name (e.g. *Fragmen 2*) |
| `slug` | `varchar(160)` | Unique within `series_id` (`UNIQUE (series_id, slug)`) |
| `description` | `longtext NULL` | Fragment description |
| `event_date` | `date NULL` INDEX | Event date (`YYYY-MM-DD`, `NULL` for TBA) |
| `start_time`, `end_time` | `varchar(8) NULL` | WIB time range (`HH:MM`) |
| `venue` | `varchar(255) NULL` | Location/venue (`NULL` or empty for TBA) |
| `capacity` | `int unsigned` | Maximum seats (default `50`) |
| `registration_count` | `int unsigned` | Active (`confirmed` + `checked_in`) seat count |
| `status` | `varchar(20)` INDEX | Stored manual status (`draft`, `coming_soon`, `open`, `closed`, `finished`, `cancelled`) |
| `registration_open_at` | `datetime NULL` | Optional UTC timestamp when registration opens automatically |
| `registration_close_at` | `datetime NULL` | Optional UTC timestamp when registration closes automatically |
| `attendance_categories` | `longtext` | JSON array of allowed *Hadir Sebagai* options |
| `documentation_url` | `varchar(500) NULL` | IG Story Highlights link (shown when `finished`) |
| `review_url` | `varchar(500) NULL` | Penalis recap post link (shown when `finished`) |
| `thumbnail_id` | `bigint unsigned` | Optional fragment thumbnail attachment ID |
| `seo_title`, `meta_description` | `text` | Optional title and description overrides for public metadata |
| `og_image_id` | `bigint unsigned` | Optional Open Graph attachment ID (`0` if unset) |
| `invitation_template_id` | `bigint unsigned` | Custom Story `9:16` background attachment ID. Required when saving the manual `open` status. |
| `invitation_config` | `longtext NULL` | JSON overlay positioning/style config (`x_percent`, `y_percent`, `font_size`, etc.) |
| `created_at`, `updated_at` | `datetime` | UTC timestamps |

### `{prefix}penalis_event_registrations` (Peserta)

| Column | Type | Notes |
| --- | --- | --- |
| `id` | `bigint unsigned` PK | Auto-increment |
| `edition_id` | `bigint unsigned` | Target fragment ID |
| `ticket_code` | `varchar(40)` UNIQUE | Human-readable code (e.g. `PEN-HRT2-0001`) |
| `ticket_token_hash` | `char(64)` UNIQUE | SHA-256 hex digest of the 192-bit raw bearer token |
| `name` | `varchar(160)` | Participant full name |
| `instagram` | `varchar(120)` | Display handle (`@username`) |
| `normalized_instagram` | `varchar(60)` INDEX | Bare lowercase handle (`username`) |
| `email` | `varchar(190) NULL` | Optional email |
| `phone` | `varchar(40)` | Raw submitted phone string |
| `normalized_phone` | `varchar(24)` | Normalized Indonesian digits (`628...`) for duplicate detection |
| `attendance_category` | `varchar(120)` | Selected *Hadir Sebagai* category |
| `notes` | `text NULL` | Optional organizer notes |
| `status` | `varchar(20)` | `confirmed`, `checked_in`, `cancelled` |
| `registered_at` | `datetime` | UTC registration timestamp |
| `checked_in_at` | `datetime NULL` | UTC check-in timestamp |
| `checked_in_by` | `bigint unsigned` | WP user ID of staff member who performed check-in |
| `created_at`, `updated_at` | `datetime` | UTC timestamps |

Composite indexes: `KEY edition_status (edition_id, status)`, `KEY edition_phone_status (edition_id, normalized_phone, status)`.

---

## 3. Edition Status Model (`effective_status`)

Administrators choose from **6 manual statuses** (`Penalis_Event_Policy::admin_edition_statuses()`):
`draft`, `coming_soon`, `open`, `closed`, `finished`, `cancelled`.

Legacy values are normalized automatically during schema upgrade and hydration (`upcoming` → `coming_soon`, `full` → `open`).

When the stored status is `open`, `Penalis_Event_Policy::effective_status( $edition, $now_ts )` computes the live state in strict priority order:

1. `registration_open_at` is set and `now < registration_open_at` → **`scheduled`** (*Segera Dibuka*)
2. `registration_close_at` is set and `now >= registration_close_at` → **`closed`** (*Pendaftaran Ditutup*, flagged via `is_closed_by_deadline()`)
3. `registration_count >= capacity` → **`full`** (*Kuota Penuh*)
4. Otherwise → **`open`** (*Pendaftaran Dibuka*)

Because `status` in MySQL stays `open`, no WP-Cron job is needed and seat cancellations or capacity bumps automatically reopen registration if still before the close deadline.

---

## 4. Public Routing & Asset Loading

`Penalis_Event_Frontend` registers five rewrite rules (`top` priority):

1. `^event/?$` → `templates/event-home.php`
2. `^event/check-in/?$` → `templates/event-checkin.php` (enqueues Vite `src/checkin.ts`)
3. `^event/t/([a-fA-F0-9]{32,128})/?$` → `templates/event-ticket.php` (enqueues Vite `src/ticket.ts`)
4. `^event/([^/]+)/([^/]+)/?$` → `templates/event-edition.php` (enqueues `assets/js/event-register.js`)
5. `^event/([^/]+)/?$` → `templates/event-series.php`

All routes share `assets/css/frontend.css`, scoped under `.penalis-event-root` (including `html[data-theme="dark"]` dark-mode token and component overrides that preserve `#ffffff` quiet zones on `.pe-qris-frame` and `.pe-ticket-qr-frame` so QR codes remain scannable), and render inside the active WordPress theme via `get_header()` / `get_footer()`.

Penalis Event supplies the document title, meta description, canonical URL, and Open Graph tags for public pages. Optional SEO title, meta description, and OG image overrides are available in the catalog settings (**Pengaturan → Umum & Brand**) and in the segment and fragment editors. Blank fields fall back independently to the route's automatic values. The SEO title and meta description inputs show those values as placeholders based on the saved page content. Open Graph images fall back to the page thumbnail where available, then to the configured default. Canonical URLs always come from the resolved route. Rank Math's frontend metadata integration is disabled on recognized event routes, and the plugin replaces the default WordPress canonical output for those requests.

Tickets, the check-in scanner, draft previews, and not-found event pages emit one WordPress robots tag with `noindex, nofollow, noarchive`. These routes omit description, canonical, and Open Graph tags. Public event pages retain the site's WordPress robots policy.

---

## 5. E-Ticket PNG & Invitation Share Cards

- **On-page e-ticket (`templates/event-ticket.php`):** The participant name uses the full width, with the Instagram handle and attendance category on a wrapping line below it. Date and time share a row, the venue gets a full row, and the ticket ID sits directly under the QR check-in hint.
- **Downloadable E-Ticket PNG (`src/ticket.ts`):** Uses the same information order as the on-page ticket. The Canvas 2D renderer measures wrapped text before setting the height and keeps the width at 960 px. The QR code retains its scan margin, with the ticket ID centered on one line below the check-in hint.
- **QR-Free Share Cards (`src/share-card.ts`, `src/share-card-modal.ts`):**
  - **Inline preview:** Active (`confirmed`) tickets show a personalized Story image beside the e-ticket on desktop and below it on mobile. On desktop, both columns have equal widths and the e-ticket targets the same 9:16 ratio, growing vertically when its content needs extra space. The preview and **Bagikan Undangan** dialog use the same renderer and default to **Desain Acara**, with **Senja** as fallback. After check-in, the banner and e-ticket appear in a centered single column. Checked-in and cancelled tickets omit the preview and share action.
  - **Built-in Themes:** Story (`9:16`, 1080×1920) and Feed (`1:1`, 1080×1080) across **Kertas**, **Senja**, and **Malam** themes, displaying attendee name, full Indonesian date, time, venue, and `/event/...` URL without exposing the QR code or bearer token.
  - **Custom Canva Story Template (`9:16`):** When configured on an edition in `wp-admin` (with interactive drag-and-drop preview in `assets/js/admin.js`), appears as the **Desain Acara** theme (Story `9:16` only) overlaying the participant's name (and optional Instagram handle) at the configured percentage coordinates.
  - **Opening registration:** Both the edition form and the quick status action enforce the custom image requirement in the repository. This includes scheduled registration configured with manual `open` status. Other manual statuses can be saved without an image.

---

## 6. Centralized Settings (`penalis_event_settings`)

Stored as a single normalized option array in `Penalis_Event_Schema::settings()` (plus opt-in uninstall flag `penalis_event_remove_data_on_uninstall`) and managed via a 2-column vertical sidebar screen (`?page=penalis-event-settings&tab=...`) divided into two groups:

- **Pengaturan Utama:**
  - `general` (**Umum & Brand**) — `/event/` heading, description, default OG image, E-Ticket/Share Card brand logo & watermark icon.
  - `support` (**Dukung Penalis**) — Support section heading, independent event-page & E-Ticket QRIS donation toggles, QRIS image, copy & dialog lead, and global volunteer card toggle/copy/button label/URL.
  - `registration` (**Registrasi & Fragmen**) — Privacy Policy URL, optional Terms of Service URL, default edition capacity, ticket code prefix (`2–6` uppercase alphanumeric chars), and default attendance categories.
- **Sensitif & Sistem:**
  - `security` (**Keamanan & Data**) — Per-IP registration & check-in rate limits/windows (with reset-to-default action), trusted proxy IP/CIDR list with live `REMOTE_ADDR` readout, and opt-in uninstall data removal.

Each tab saves via per-tab merge in `Penalis_Event_Admin::handle_save_settings()`, so saving one tab never overwrites settings managed on other tabs.
