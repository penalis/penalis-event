# REST API & Frontend Contracts

Reference for all WordPress REST endpoints exposed by **Penalis Event** under `/wp-json/penalis-event/v1/` and the inline JSON payloads embedded on server-rendered public templates.

---

## 1. Common Headers & Cache Policy

`Penalis_Event_Rest_Api::add_nocache_headers()` attaches the following response headers to every `/penalis-event/v1/*` route via `rest_post_dispatch`:

```http
Cache-Control: no-store, no-cache, must-revalidate, private
Pragma: no-cache
```

Both endpoints accept either `application/json` bodies (`get_json_params()`) or form-encoded bodies (`get_body_params()`).

---

## 2. Endpoints

### `POST /wp-json/penalis-event/v1/register`

Public endpoint that registers a participant for an open edition and immediately returns their bearer E-Ticket URL.

- **Authentication:** None (public).
- **Abuse protection:**
  - Honeypot field (`website`) must be empty; non-empty submissions return `400 penalis_event_blocked`.
  - Per-IP rate limit configured under **Penalis Event → Pengaturan → Keamanan & Data** (default: `15` attempts per `10` minutes).

#### Request Body

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `edition_id` | integer | Yes | Target fragment ID (`> 0`). |
| `name` | string | Yes | Participant full name (`2–120` chars). |
| `instagram` | string | Yes | Instagram handle (`@` optional; normalized lowercase `a-z0-9._`, `1–30` chars). |
| `phone` | string | Yes | Indonesian mobile/WhatsApp number (normalized to `628...`, `10–15` digits). |
| `attendance_category` | string | Yes | Must match one of the edition's configured `attendance_categories`. |
| `email` | string | No | Valid email address when provided (max `160` chars). |
| `notes` | string | No | Optional note for organizers (max `300` chars). |
| `privacy_consent` | boolean / `"1"` | Yes | Must be truthy. |
| `website` | string | No | Hidden honeypot field; must be empty. |

#### Responses

- **`201 Created`** — Registration succeeded:
  ```json
  {
    "ok": true,
    "ticketCode": "PEN-HRT2-0001",
    "ticketUrl": "https://penalis.com/event/t/<48-char-hex-token>/"
  }
  ```
- **`422 Unprocessable Entity`** — Field validation error (`field` identifies the input for inline highlighting):
  ```json
  {
    "ok": false,
    "code": "validation_error",
    "message": "Format nomor HP/WhatsApp tidak valid. Gunakan nomor Indonesia seperti 081234567890.",
    "field": "phone"
  }
  ```
- **`409 Conflict`** — Edition closed/full/scheduled/not open, or duplicate active phone registration:
  ```json
  {
    "ok": false,
    "code": "duplicate_phone",
    "message": "Nomor HP ini sudah terdaftar pada acara ini (Kode Tiket: PEN-HRT2-0001)...",
    "field": "phone",
    "ticketCode": "PEN-HRT2-0001"
  }
  ```
  Other `409` codes include `not_open` (with schedule-aware WIB open time or deadline-expired copy) and `full`.
- **`404 Not Found`** — Edition does not exist (`not_found`).
- **`429 Too Many Requests`** — Per-IP rate limit exceeded (`penalis_event_rate_limited`).
- **`503 Service Unavailable`** — Advisory lock acquisition timed out under heavy contention (`busy`).

---

### `POST /wp-json/penalis-event/v1/checkin`

Staff-only endpoint called by the venue QR Check-in Scanner (`/event/check-in/`) to mark a ticket holder as checked in.

- **Authentication:** Logged-in WordPress user with `edit_others_posts` (Editor or Administrator) plus valid `X-WP-Nonce` (`wp_rest`).
- **Rate limit:** Configured under **Keamanan & Data** (default: `120` check-in requests per minute per IP, shared with manual lookup and confirmation).

#### Request Body

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `token` | string | Yes | Either the full `/event/t/<token>/` URL scanned from the QR code or the bare 32–128 char hex token. |

#### Responses

Returns HTTP **`200 OK`** for structured scanner outcomes (with `code` indicating the UI state):

- **`checked_in`** — First valid scan; attendance recorded atomically:
  ```json
  {
    "ok": true,
    "code": "checked_in",
    "message": "Check-in berhasil! Peserta dipersilakan masuk.",
    "participant": {
      "ticketCode": "PEN-HRT2-0001",
      "name": "Siti Sukentari",
      "instagram": "@sukentari",
      "attendanceCategory": "Umum",
      "eventTitle": "Hari Raya Tulisan — Fragmen 2",
      "checkedInAt": "2026-12-27 15:04:12"
    }
  }
  ```
- **`already_checked_in`** — Attendance was already recorded (includes `participant.checkedInAt`).
- **`cancelled`** — Ticket was cancelled by organizers and is invalid for entry.
- **`invalid`** — Malformed input or unknown token hash.

Error statuses:
- **`401 Unauthorized`** / **`403 Forbidden`** — Guest or user without `edit_others_posts` (`penalis_event_forbidden`).
- **`429 Too Many Requests`** — Scanner rate limit exceeded (`penalis_event_rate_limited`).

### `POST /wp-json/penalis-event/v1/checkin/manual`

Uses the same staff permissions, REST nonce, and rate limit as `/checkin`.

- **Lookup:** Send JSON `{ "ticket_code": "PENA-HRT3-0002" }`. A valid, unused ticket returns `code: "ready"`, `participant` (name, ticket code, attendance category, and event title), and a `confirmation` nonce tied to the staff session and ticket code. Lookup leaves attendance untouched.
- **Confirm:** Send the same `ticket_code` and the returned `confirmation` in JSON. Confirmation atomically records attendance and returns the same outcome codes as the QR endpoint. A missing or expired nonce in a confirmation attempt requires a fresh lookup.
- The endpoint normalizes case and common dash variants. An invalid ticket code returns HTTP **400**, and an invalid confirmation returns HTTP **403**. Full ticket URLs and bare tokens are outside the accepted code format.

---

## 3. Inline Frontend Bootstrap Payloads

Server-rendered templates pass structured configuration to the vanilla TypeScript bundles via `<script type="application/json">` tags (no `wp_localize_script` scalar stringification pitfalls):

### `#penalis-event-ticket-data` (`templates/event-ticket.php` → `src/ticket.ts`)

| Key | Description |
| --- | --- |
| `ticketUrl` | Full bearer E-Ticket URL encoded into the QR canvas. |
| `editionUrl` | Public fragment page URL printed on QR-free Share Cards. |
| `ticketCode` | Human-readable code (e.g. `PEN-HRT2-0001`). |
| `seriesName`, `editionName` | Segment and fragment display names. |
| `participantName`, `instagram`, `attendanceCategory` | Public-safe ticket holder details (never includes phone, email, or notes). |
| `dateLabel` | Compact Indonesian date with weekday (`Minggu, 27 Des 2026`) for the E-Ticket PNG. |
| `shareDateLabel` | Full Indonesian date (`Minggu, 27 Desember 2026`) for Invitation Share Cards. |
| `timeLabel`, `venue` | Formatted WIB time range and venue string. |
| `status`, `statusLabel` | Registration status (`confirmed`, `checked_in`, `cancelled`) and uppercase pill label. |
| `logoUrl`, `iconUrl` | Resolved brand wordmark and watermark icon URLs from `Penalis_Event_Schema`. |
| `customTemplate` | Optional `{ imageUrl, thumbUrl, config }` for per-edition custom Canva Story `9:16` templates. |

### `#penalis-event-checkin-data` (`templates/event-checkin.php` → `src/checkin.ts`)

| Key | Description |
| --- | --- |
| `endpoint` | `rest_url( 'penalis-event/v1/checkin' )`. |
| `manualEndpoint` | `rest_url( 'penalis-event/v1/checkin/manual' )`. |
| `nonce` | `wp_create_nonce( 'wp_rest' )`. |

### `assets/js/event-register.js` (`templates/event-edition.php`)

Reads `data-endpoint`, `data-edition-id`, and `data-consent-error` from `#pe-register-form`. The consent error names the legal links shown in the form and uses the same copy as REST validation. The script submits via `fetch()`, highlights errors inline (`#pe-error-<field>`), and redirects to `result.ticketUrl` on HTTP `201`.
