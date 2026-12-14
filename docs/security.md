# Security, Privacy & Concurrency Model

This document describes the trust boundaries, cryptographic invariants, concurrency locks, rate limiting, and cache-bypass protections enforced by **Penalis Event**.

---

## 1. Trust Boundaries & Authorization

| Surface | Required Capability | Enforcement Layer |
| --- | --- | --- |
| `/event/`, `/event/<segmen>/`, `/event/<segmen>/<fragmen>/` | Public (`draft` requires `edit_others_posts`) | `Penalis_Event_Frontend::resolve_route()` |
| `/event/t/<token>/` | Possession of unguessable 192-bit bearer token | `Penalis_Event_Repository::lookup_ticket_by_token()` |
| `/event/check-in/` | `edit_others_posts` (guests redirected to login, non-staff get HTTP `403`) | `Penalis_Event_Frontend::resolve_route()` |
| `POST /penalis-event/v1/register` | Public + honeypot + per-IP rate limit | `Penalis_Event_Rest_Api::handle_register()` |
| `POST /penalis-event/v1/checkin` | `edit_others_posts` + `X-WP-Nonce` + per-IP rate limit | `Penalis_Event_Rest_Api::can_checkin()` |
| `POST /penalis-event/v1/checkin/manual` | Same staff permissions, REST nonce, and rate-limit bucket as QR check-in | `Penalis_Event_Rest_Api::can_checkin()` |
| `Penalis Event` admin screens (Segmen, Fragmen, Peserta, CSV) | `edit_others_posts` + WordPress nonces on every `admin_post_` handler | `Penalis_Event_Admin` |
| `Penalis Event → Pengaturan` | `manage_options` (Administrators only) + nonces | `Penalis_Event_Admin::render_settings_page()`, `handle_save_settings()`, `handle_reset_security_settings()` |

---

## 2. Bearer E-Ticket Security & No-PII Invariant

1. **192-bit Cryptographic Tokens:** Every registration generates a raw bearer token via `bin2hex( random_bytes( 24 ) )` (48 lowercase hex characters = 192 bits of entropy).
2. **Hash-Only Storage:** The raw token is **never** written to MySQL. Only `hash( 'sha256', $raw_token )` (64-char hex digest) is persisted in `ticket_token_hash` (with a `UNIQUE` index). Even a read-only database compromise cannot reconstruct valid ticket URLs.
3. **Strict No-PII Public Rendering:** `Penalis_Event_Repository::lookup_ticket_by_token()` and `templates/event-ticket.php` intentionally exclude `phone`, `normalized_phone`, `email`, and `notes`. Only display name, Instagram handle, attendance category, event schedule/venue, ticket status, and QR Code are shown.
4. **Search Engine & Cache Exclusion:** `/event/t/<token>/` emits:
   - `<meta name="robots" content="noindex, nofollow, noarchive">`
   - `DONOTCACHEPAGE`
   - `nocache_headers()` and `Cache-Control: no-store, no-cache, must-revalidate, private`
5. **QR-Free Social Sharing:** The inline invitation preview and **Bagikan Undangan** dialog use an invitation payload with the public event URL. The QR code and bearer token URL stay in the private ticket UI.

---

## 3. Concurrency & Race-Condition Protections

### Atomic Seat Capacity & Duplicate Prevention (`register_participant`)

1. Acquires a per-edition MySQL advisory lock:
   ```sql
   SELECT GET_LOCK('penalis_event_reg_<edition_id>', 5)
   ```
   Released unconditionally inside a `finally` block (`RELEASE_LOCK`).
2. Opens an InnoDB transaction (`START TRANSACTION`) and locks the edition row with `SELECT ... FOR UPDATE`.
3. Re-evaluates `Penalis_Event_Policy::effective_status( $edition )` against the locked row (verifying status, WIB open/close schedule, and `registration_count < capacity`).
4. Checks active duplicate phone numbers (`normalized_phone = %s AND status IN ('confirmed', 'checked_in')`).
5. Inserts the registration row, increments `registration_count = registration_count + 1` on the edition row, and commits (`COMMIT`). On any validation failure or database error, executes `ROLLBACK`.
6. Cancellation (`cancel_registration()`) takes the same advisory and edition row locks before changing an active registration. It recounts confirmed and checked-in participants and commits that count with the cancellation. A busy lock leaves the registration untouched. A failed write or commit returns a database error and attempts rollback. A successful cancellation can reopen a seat before the deadline.

### Atomic Check-In by QR or Ticket Code

Prevents double check-ins when two staff scanners scan the same QR code simultaneously by executing a single conditional update:

```sql
UPDATE {prefix}penalis_event_registrations
SET status = 'checked_in',
    checked_in_at = %s,
    checked_in_by = %d
WHERE ticket_token_hash = %s
  AND status = 'confirmed'
  AND checked_in_at IS NULL
```

Manual lookup uses the unique `ticket_code` and only reads the registration. It returns a confirmation nonce tied to the selected ticket code and staff session for eligible registrations. Confirmation uses the same conditional update with `ticket_code` in place of `ticket_token_hash`. Only the caller whose `UPDATE` affects `1` row receives `code: 'checked_in'`; concurrent check-ins return `already_checked_in` after reading the committed state.

---

## 4. Rate Limiting & Anti-Spoofing Proxy IP Resolution

- `Penalis_Event_Rate_Limiter::hit( $bucket, $limit, $window_seconds )` enforces atomic fixed-window counters keyed by `md5( $bucket . '|' . $ip )`: when a persistent external object cache (Redis in production) is active, it increments atomically in the `penalis_event_rl` cache group via `wp_cache_add()` + `wp_cache_incr()`; otherwise it falls back to a MySQL `GET_LOCK()`-serialized transient counter in local development.
- Limits and window durations are administrator-configurable under **Pengaturan → Keamanan & Data** with server-side safety clamps (`register`: 1–500 req / 1–1440 min; `checkin`: 10–2000 req / 1–60 min).
- `Penalis_Event_Policy::resolve_client_ip()` prevents `X-Forwarded-For` / `CF-Connecting-IP` spoofing:
  - When `trusted_proxies` is empty (default), proxy headers are **completely ignored** and `REMOTE_ADDR` is returned verbatim.
  - When `trusted_proxies` is configured with validated IPv4/IPv6 addresses or CIDR blocks (e.g. Cloudflare ranges or `127.0.0.1`), proxy headers are inspected **only if `REMOTE_ADDR` matches one of those trusted entries**.
  - `CF-Connecting-IP` is preferred when valid; otherwise `X-Forwarded-For` is walked from right to left, picking the first valid IP that is not itself a trusted proxy.

---

## 5. Input Sanitization, Output Escaping & CSV Safety

- All HTML output uses `esc_html()`, `esc_attr()`, `esc_url()`, or `esc_textarea()`.
- Legal links (`privacy_url`, `terms_url`) pass through `Penalis_Event_Policy::sanitize_link_path_or_url()`, accepting only safe relative paths (`/path`) or `http(s)://` URLs and rejecting `javascript:`, `data:`, and protocol-relative `//` URLs.
- Participant CSV exports (`handle_export_csv()`) emit a UTF-8 BOM (`\xEF\xBB\xBF`) for Excel compatibility and neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`) via `Penalis_Event_Policy::sanitize_csv_cell()`.

---

## 6. Full-Page Cache & CDN Compatibility

Production `penalis.com` runs WP Super Cache + Redis behind Nginx/Cloudflare. Every `/event/*` route defines `DONOTCACHEPAGE`, dynamic routes (`/event/<segmen>/<fragmen>/`, `/event/t/<token>/`, `/event/check-in/`) emit `nocache_headers()`, and bearer/scanner/REST routes explicitly send `Cache-Control: no-store, no-cache, must-revalidate, private`.
