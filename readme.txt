=== Penalis Event ===
Contributors: penalis
Tags: events, registration, tickets, qr-code, check-in, community
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offline community event registration, instant QR digital tickets, invitation share cards, and venue check-in console for Penalis.

== Description ==

Penalis Event adds a self-contained offline event directory, zero-friction participant registration, instant QR digital tickets, personal invitation share cards, and a browser-based venue QR check-in console to WordPress. It is built for the Penalis literary community (penalis.com) to manage recurring offline gatherings (**Segmen**) and individual editions (**Fragmen**) directly inside `wp-admin`.

Key features:

* **Public event directory & native theme integration (`/event/`).** Renders inside the active WordPress theme (`get_header()` / `get_footer()`) under a strictly scoped `.penalis-event-root` surface with clean URLs for the segment catalog (`/event/`), segment detail (`/event/<segmen>/`), and fragment registration page (`/event/<segmen>/<fragmen>/`), plus Open Graph metadata and fallback OG images.
* **Zero-friction public registration.** Visitors register without creating an account, logging in, or verifying OTPs. Each registration atomically checks seat capacity and active phone duplicates inside a MySQL advisory lock and `SELECT ... FOR UPDATE` transaction, then redirects immediately to the participant's personal E-Ticket.
* **Automatic registration windows (WIB) & Coming Soon (`TBA`).** Editions compute their real-time effective status (`Penalis_Event_Policy::effective_status()`) from optional WIB open/close timestamps and remaining capacity — transitioning automatically between **Segera Dibuka**, **Pendaftaran Dibuka**, **Kuota Penuh**, and **Pendaftaran Ditutup**. Planned editions without confirmed dates or venues can be published as **Coming Soon** with `TBA` metadata.
* **Instant Digital QR E-Ticket (`/event/t/<token>/`).** Boarding-pass ticket layout displaying attendee name, Instagram handle, attendance category, compact Indonesian date (`Minggu, 27 Des 2026`), time, venue, QR Code, and ticket ID — while never exposing phone number, email, or personal notes. Includes high-DPI dynamic-height PNG download via Canvas 2D and copy-link controls.
* **Personal Invitation Share Cards (QR-free).** Active tickets display a personalized Story preview and open a sharing dialog for Story (`9:16`) and Feed (`1:1`) PNGs. Each fragment needs a custom Story image before it can be saved as **Pendaftaran Dibuka**. Existing tickets can fall back to **Senja**.
* **Community Support ("Dukung Penalis").** Optional QRIS voluntary donation card & accessible `<dialog>` modal (configurable independently for event pages and E-Tickets) paired with a global volunteer recruitment card on event detail pages.
* **Venue QR Check-in Scanner (`/event/check-in/`).** Staff-only (`edit_others_posts`) workspace with rear-camera QR scanning (`@zxing/browser`), 3.5-second scan debounce, Web Audio feedback, ticket-code lookup and confirmation, and live session check-in history.
* **Centralized `wp-admin` console (`Penalis Event`).** Manage **Segmen Event**, **Fragmen** (with quick status transitions, Ulasan & Dokumentasi links for past events, and custom invitation templates), participant search/filter, manual check-in, capacity-releasing cancellation, formula-safe UTF-8 CSV export, and a 2-column vertical sidebar **Pengaturan** screen (**Umum & Brand**, **Dukung Penalis**, **Registrasi & Fragmen**, **Keamanan & Data**).

== Installation ==

1. Upload the `penalis-event` plugin folder (including the compiled `build/` and `assets/` directories) to `wp-content/plugins/penalis-event/`, or install the release ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate **Penalis Event** in **Plugins**. Activation creates three custom InnoDB tables (`{prefix}penalis_event_series`, `{prefix}penalis_event_editions`, `{prefix}penalis_event_registrations`) and flushes rewrite rules without seeding sample data.
3. Visit **Settings → Permalinks** and click **Save Changes** once if `/event/` returns a 404 on your server.
4. Configure **Penalis Event → Pengaturan** (brand assets, QRIS/volunteer, privacy/terms links, defaults, and rate-limit/proxy settings), then create your first **Segmen Event** and **Fragmen**.

Recommended site configuration:

* Ensure full-page and CDN caches (such as WP Super Cache or Cloudflare) bypass `/event/t/*`, `/event/check-in/`, and `/wp-json/penalis-event/*` (the plugin also emits `DONOTCACHEPAGE` and `Cache-Control: no-store, private` headers automatically).
* If WordPress sits behind Cloudflare or a reverse proxy without `real_ip` forwarding, configure **Trusted Proxy (IP / CIDR)** under **Penalis Event → Pengaturan → Keamanan & Data**.

== Frequently Asked Questions ==

= Do participants need a Penalis account to register for an event? =

No. Event registration is intentionally zero-friction: visitors fill out the short form on `/event/<segmen>/<fragmen>/`, accept the privacy policy, and receive their QR E-Ticket immediately.

= Does activating the plugin insert sample events? =

No. Activation is completely clean and non-destructive — it only creates the three empty InnoDB tables and registers the `/event/*` rewrite rules. Administrators add real segments and fragments (including past events marked `Selesai` with Ulasan and Dokumentasi links) directly from `wp-admin`.

= How are bearer ticket links protected? =

Each ticket receives a 192-bit cryptographically random token (`bin2hex( random_bytes( 24 ) )`). Only its 64-character SHA-256 digest is stored in MySQL. Ticket pages send `noindex, nofollow, noarchive` and `Cache-Control: no-store, private` headers and never output phone numbers, email addresses, or private notes.

= Can two people claim the last seat or check in the same ticket twice? =

No. Registration acquires a per-edition MySQL advisory lock (`GET_LOCK`) and executes inside a transaction using `SELECT ... FOR UPDATE` on the edition row. Check-in uses a single atomic conditional `UPDATE ... WHERE ticket_token_hash = %s AND status = 'confirmed' AND checked_in_at IS NULL`.

= What happens to event data when the plugin is uninstalled? =

By default, uninstalling the plugin preserves all database tables and settings so participant histories are never lost accidentally. Data removal on uninstall is strictly opt-in under **Penalis Event → Pengaturan → Keamanan & Data**.

== Changelog ==

= 1.6.0 =
* Security: Upgrade event registration and check-in rate limiting to an atomic hybrid fixed-window limiter (persistent object cache with MySQL GET_LOCK fallback).
* Improvement: Expose Penalis_Event_Frontend::get_open_event_announcement() directly for theme and sibling plugin integrations.
* Maintenance: Split the admin controller into modular domain coordinators, enforce WPCS and ESLint in CI, update WordPress 7.2 compatibility headers, migrate production deployment to scripts/deploy-release.sh, and align documentation.

= 1.5.0 =
* Feature: Check in e-tickets with a USB HID scanner or a camera. USB mode submits on Enter and restores input focus after clicks on blank areas. Camera mode starts on demand.
* Fix: Use the same edition lock for registration and cancellation, and roll back participant and capacity changes when a database write fails.

= 1.4.0 =
* Feature: Show a personal invitation alongside active e-tickets and require a custom Story template before opening registration. After check-in, show the e-ticket in a single column.
* Feature: Let staff look up a ticket ID and confirm check-in from the scanner. Add a confirmation prompt to manual check-in in WordPress Admin.
* Feature: Add optional SEO titles, descriptions, and Open Graph images for the catalog, segments, and fragments, with automatic text shown as placeholders. Schema v7 adds SEO fields to existing segment and fragment tables.
* Improvement: Add a mobile shortcut to registration, separate quota and deadline from the form, and use status-specific registration headings.
* Improvement: Align the downloadable e-ticket PNG with the on-page ticket layout and match consent validation copy to the legal links shown in the form.
* Fix: Use route-specific titles, descriptions, canonical URLs, and Open Graph tags on public event pages. Emit a single noindex rule on private ticket and scanner pages.
* Maintenance: Upgrade Vite to `8.4.2` and update GitHub links to the Penalis organization.

= 1.3.0 =
* Feature: Add the **Penalis Event — Agenda & Peserta** WP Dashboard widget on `/wp-admin/index.php` (`Penalis_Event_Admin::register_dashboard_widget()`) for administrators and editors, highlighting up to 2 open/upcoming editions with status badges, quota progress bars, check-in counts, and quick links to **Semua Event**, **Segmen Event**, and **Scanner Check-in**.
* Improvement: Switch the top-level admin menu icon from `dashicons-tickets-alt` to `dashicons-calendar-alt` so WordPress 7.2 renders the modern outline `core-admin/calendar` icon consistently alongside core menus.

= 1.2.1 =
* Polish: Align public `.penalis-event-root` outer padding, `.pe-container` max-width (`calc(var(--pn-site-width, 1280px) - (var(--pn-gutter, 24px) * 2))`), and outer container border (`var(--pn-border, var(--penalis-border))`) with the Penalis Theme floating header and card surfaces across desktop and mobile.
* Maintenance: Upgrade Vite to `8.4.1` (`#4`).

= 1.2.0 =
* Feature: Add dual Light/Dark mode support across public `/event/*` pages (`html[data-theme="dark"] .penalis-event-root`), preserving white `#ffffff` quiet zones on QR E-Ticket and QRIS frames so codes remain scannable.
* Feature: Add configurable optional email field toggle for public event registration forms under **Penalis Event → Pengaturan**.
* Fix: Clarify donation heading and dialog lead copy in the QRIS donation modal.

= 1.1.0 =
* Feature: Add configurable `sort_order` ordering for **Segmen Event** (`SCHEMA_VERSION` 6, with `sort_order` column and index on `{prefix}penalis_event_series`) editable in `wp-admin` and applied across public `/event/` listings.
* Feature: Add configurable Instagram URL (`instagram_url`) under **Penalis Event → Pengaturan → Umum & Brand** and render the community Instagram link consistently across `/event/`, `/event/<segmen>/`, and `/event/<segmen>/<fragmen>/`.
* Fix: Refine Indonesian registration form labels, slot terminology, consent copy, and client-side validation messages on `/event/<segmen>/<fragmen>/`.
* Maintenance: Upgrade `@zxing/browser` to `0.2.1`, TypeScript to `7.0.2`, and Vite to `8.4.0`.

= 1.0.0 =
* Initial production release of **Penalis Event**.
* Feature: Add public `/event/`, `/event/<segmen>/`, `/event/<segmen>/<fragmen>/`, `/event/t/<token>/`, and `/event/check-in/` routes styled inside the active WordPress theme under `.penalis-event-root`, with Open Graph metadata and fallback OG image support.
* Feature: Add zero-friction public registration with Indonesian phone/WhatsApp and Instagram normalization, honeypot protection, configurable per-IP rate limiting with anti-spoofing trusted proxy CIDR resolution, and atomic MySQL `GET_LOCK` + `FOR UPDATE` seat and duplicate enforcement.
* Feature: Add real-time `effective_status()` computation supporting WIB (`Asia/Jakarta`) open/close registration schedules (`datetime-local`), automatic **Segera Dibuka** / **Kuota Penuh** / **Pendaftaran Ditutup** transitions, and **Coming Soon** with `TBA` date/venue metadata.
* Feature: Add boarding-pass Digital QR E-Ticket with compact Indonesian date formatting (`Minggu, 27 Des 2026`), dynamic-height Canvas 2D PNG download, SHA-256 hashed bearer tokens, and strict no-PII rendering.
* Feature: Add QR-free personal Invitation Share Card generator (Story `9:16` & Feed `1:1` in **Kertas**, **Senja**, **Malam** themes) plus per-edition custom Canva Story (`9:16`) templates with live drag-and-drop preview in `wp-admin`.
* Feature: Add **Dukung Penalis** community support section combining optional QRIS voluntary donations (separately toggleable for event pages and E-Tickets, with responsive `<dialog>` modal) and global volunteer recruitment cards.
* Feature: Add staff-only (`edit_others_posts`) browser camera QR Check-in Scanner (`/event/check-in/`) with `@zxing/browser`, 3.5-second debounce, Web Audio chime, manual token/URL input fallback, and live session scan history.
* Feature: Add `wp-admin` management console for **Segmen Event**, **Fragmen** (including Ulasan & Dokumentasi links for finished editions), participant management, manual check-in, capacity-releasing cancellation, formula-safe UTF-8 CSV export, and a 2-column vertical sidebar **Pengaturan** screen (**Umum & Brand**, **Dukung Penalis**, **Registrasi & Fragmen**, **Keamanan & Data**).
