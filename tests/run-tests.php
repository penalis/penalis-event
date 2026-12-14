<?php
/**
 * Plain-PHP unit tests for Penalis Event domain policy rules.
 *
 * Run via: `php tests/run-tests.php`
 *
 * @package Penalis_Event
 */

define( 'ABSPATH', __DIR__ . '/../' );

require_once __DIR__ . '/../includes/class-policy.php';

$passed = 0;
$failed = 0;

/**
 * Simple assertion helper.
 *
 * @param bool   $condition Assertion condition.
 * @param string $message   Description.
 * @return void
 */
function assert_true( $condition, $message ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

/**
 * Equality assertion helper.
 *
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  Description.
 * @return void
 */
function assert_same( $expected, $actual, $message ) {
	$ok = ( $expected === $actual );
	if ( ! $ok ) {
		$msg = sprintf( '%s (expected %s, got %s)', $message, var_export( $expected, true ), var_export( $actual, true ) );
		assert_true( false, $msg );
		return;
	}
	assert_true( true, $message );
}

// 1. Indonesian phone normalization & validation
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '0812-3456-7890' ), 'Normalizes leading 0 mobile number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '+62 812 3456 7890' ), 'Normalizes +62 mobile number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '6281234567890' ), 'Preserves canonical 628 number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '81234567890' ), 'Normalizes bare 8xx mobile number' );
assert_true( Penalis_Event_Policy::is_valid_phone( '6281234567890' ), 'Valid Indonesian mobile number accepted' );
assert_true( ! Penalis_Event_Policy::is_valid_phone( '12345' ), 'Short phone rejected' );

// 2. Instagram normalization & validation
assert_same( 'penalis.id', Penalis_Event_Policy::normalize_instagram( '@Penalis.ID' ), 'Strips @ and lowercases handle' );
assert_same( 'penalis.id', Penalis_Event_Policy::normalize_instagram( 'https://www.instagram.com/Penalis.ID/?hl=id' ), 'Extracts handle from full IG URL' );
assert_true( Penalis_Event_Policy::is_valid_instagram( 'penalis_komunitas.1' ), 'Valid IG handle accepted' );
assert_true( ! Penalis_Event_Policy::is_valid_instagram( 'bad handle!' ), 'Invalid IG handle rejected' );

// 3. Slug normalization
assert_same( 'hari-raya-tulisan', Penalis_Event_Policy::normalize_slug( 'Hari Raya Tulisan!' ), 'Normalizes series slug' );
assert_same( 'fragmen-2', Penalis_Event_Policy::normalize_slug( '  Fragmen 2  ' ), 'Normalizes edition slug' );

// 4. Ticket token generation, hashing, and extraction
$raw_token = Penalis_Event_Policy::generate_ticket_token();
assert_same( 48, strlen( $raw_token ), 'Generated ticket token is 48 hex chars (192 bits)' );
$hash = Penalis_Event_Policy::hash_ticket_token( $raw_token );
assert_same( 64, strlen( $hash ), 'Ticket token hash is 64-char SHA-256 hex' );
assert_same( $raw_token, Penalis_Event_Policy::extract_token_from_input( $raw_token ), 'Extracts bare token' );
assert_same( $raw_token, Penalis_Event_Policy::extract_token_from_input( 'https://penalis.com/event/t/' . $raw_token . '/' ), 'Extracts token from full ticket URL' );
assert_same( '', Penalis_Event_Policy::extract_token_from_input( 'not-a-valid-token' ), 'Rejects malformed token' );

// 5. Ticket code formatting
assert_same( 'PEN-HRT2-0042', Penalis_Event_Policy::format_ticket_code( 'Hari Raya Tulisan', 'fragmen-2', 42 ), 'Formats readable ticket code' );
assert_same( 'PEN-BK1-0001', Penalis_Event_Policy::format_ticket_code( 'Bahas Karya', 'edisi-1', 1 ), 'Pads sequence to 4 digits' );
assert_same( 'PENA-HRT3-0002', Penalis_Event_Policy::normalize_ticket_code( ' pena–hrt3–0002 ' ), 'Normalizes typed ticket code and display dashes' );
assert_same( 'PEN-HRT-10000', Penalis_Event_Policy::normalize_ticket_code( 'PEN-HRT-10000' ), 'Accepts a fragment without a number and a longer ticket sequence' );
assert_same( '', Penalis_Event_Policy::normalize_ticket_code( 'https://penalis.com/event/t/' . str_repeat( 'a', 48 ) . '/' ), 'Rejects ticket URLs for code lookup' );
assert_same( '', Penalis_Event_Policy::normalize_ticket_code( str_repeat( 'a', 48 ) ), 'Rejects bearer tokens for code lookup' );
assert_same( '', Penalis_Event_Policy::normalize_ticket_code( array( 'PEN-HRT3-0002' ) ), 'Rejects non-string ticket codes' );

// 6. CSV formula injection neutralization
assert_same( "'=SUM(A1:A2)", Penalis_Event_Policy::sanitize_csv_cell( '=SUM(A1:A2)' ), 'Prefixes leading =' );
assert_same( "'+6281234", Penalis_Event_Policy::sanitize_csv_cell( '+6281234' ), 'Prefixes leading +' );
assert_same( "'@penalis", Penalis_Event_Policy::sanitize_csv_cell( '@penalis' ), 'Prefixes leading @' );
assert_same( 'Raka Pratama', Penalis_Event_Policy::sanitize_csv_cell( 'Raka Pratama' ), 'Leaves normal text untouched' );

// 7. Attendance category parsing
$cats = Penalis_Event_Policy::parse_categories( "Umum\nPemilik Karya\nUmum\n  Pembahas Karya " );
assert_same( array( 'Umum', 'Pemilik Karya', 'Pembahas Karya' ), $cats, 'Deduplicates and trims newline categories' );
assert_same( Penalis_Event_Policy::default_attendance_categories(), Penalis_Event_Policy::parse_categories( '' ), 'Falls back to default categories when empty' );

// 8. Indonesian date & time formatting
assert_same( 'Senin, 14 Desember 2026', Penalis_Event_Policy::format_indonesian_date( '2026-12-14' ), 'Formats Indonesian date' );
assert_same( '14:00 – 17:00 WIB', Penalis_Event_Policy::format_time_range( '14:00', '17:00' ), 'Formats WIB time range' );

// 9. Custom Canva invitation overlay config sanitization
$default_inv = Penalis_Event_Policy::sanitize_invitation_config( null );
assert_same( 50, $default_inv['x_percent'], 'Default x_percent is 50' );
assert_same( 22, $default_inv['y_percent'], 'Default y_percent is 22' );
assert_same( 'center', $default_inv['align'], 'Default align is center' );
assert_same( false, $default_inv['show_instagram'], 'Default show_instagram is false' );

$clamped_inv = Penalis_Event_Policy::sanitize_invitation_config(
	json_encode(
		array(
			'x_percent'         => 999,
			'y_percent'         => -10,
			'max_width_percent' => 10,
			'align'             => 'justify',
			'font_size'         => 200,
			'font_family'       => 'comic-sans',
			'text_color'        => 'not-a-hex',
			'show_instagram'    => '1',
			'instagram_color'   => '#aabbcc',
		)
	)
);
assert_same( 95, $clamped_inv['x_percent'], 'Clamps x_percent upper bound to 95' );
assert_same( 5, $clamped_inv['y_percent'], 'Clamps y_percent lower bound to 5' );
assert_same( 30, $clamped_inv['max_width_percent'], 'Clamps max_width_percent lower bound to 30' );
assert_same( 'center', $clamped_inv['align'], 'Rejects invalid align and falls back to center' );
assert_same( 110, $clamped_inv['font_size'], 'Clamps font_size upper bound to 110' );
assert_same( 'sans', $clamped_inv['font_family'], 'Rejects invalid font_family and falls back to sans' );
assert_same( '#18181B', $clamped_inv['text_color'], 'Rejects invalid hex text_color' );
assert_same( true, $clamped_inv['show_instagram'], 'Coerces truthy string show_instagram to true' );
assert_same( '#AABBCC', $clamped_inv['instagram_color'], 'Normalizes valid hex instagram_color to uppercase' );

// 10. WIB datetime-local <-> UTC conversion & effective status logic
assert_same( '2026-12-01 03:00:00', Penalis_Event_Policy::wib_local_to_utc( '2026-12-01T10:00' ), 'Converts WIB 10:00 to UTC 03:00' );
assert_same( '2026-12-01T10:00', Penalis_Event_Policy::utc_to_wib_input( '2026-12-01 03:00:00' ), 'Converts UTC 03:00 back to WIB 10:00 input' );
assert_same( 'Selasa, 1 Desember 2026 pukul 10:00 WIB', Penalis_Event_Policy::format_wib_datetime( '2026-12-01 03:00:00' ), 'Formats Indonesian WIB datetime' );
assert_same( '', Penalis_Event_Policy::wib_local_to_utc( '' ), 'Empty datetime-local returns empty string' );
assert_same( null, Penalis_Event_Policy::wib_local_to_utc( '2026-99-99T99:99' ), 'Malformed datetime-local returns null' );

$base_edition = array(
	'status'                => Penalis_Event_Policy::STATUS_OPEN,
	'capacity'              => 50,
	'registration_count'    => 10,
	'registration_open_at'  => '2026-12-01 03:00:00', // 1 Dec 2026 10:00 WIB
	'registration_close_at' => '2026-12-08 16:59:00', // 8 Dec 2026 23:59 WIB
);

$before_open  = Penalis_Event_Policy::parse_utc_timestamp( '2026-12-01 02:59:59' );
$exact_open   = Penalis_Event_Policy::parse_utc_timestamp( '2026-12-01 03:00:00' );
$during_open  = Penalis_Event_Policy::parse_utc_timestamp( '2026-12-05 12:00:00' );
$after_close  = Penalis_Event_Policy::parse_utc_timestamp( '2026-12-08 16:59:00' );

assert_same( Penalis_Event_Policy::STATUS_SCHEDULED, Penalis_Event_Policy::effective_status( $base_edition, $before_open ), 'Before open window is scheduled (Segera Dibuka)' );
assert_same( Penalis_Event_Policy::STATUS_OPEN, Penalis_Event_Policy::effective_status( $base_edition, $exact_open ), 'At exact open window becomes open' );
assert_same( Penalis_Event_Policy::STATUS_OPEN, Penalis_Event_Policy::effective_status( $base_edition, $during_open ), 'During open window with seats available is open' );
assert_same( Penalis_Event_Policy::STATUS_CLOSED, Penalis_Event_Policy::effective_status( $base_edition, $after_close ), 'At/after close deadline becomes closed even with seats available' );
assert_true( Penalis_Event_Policy::is_closed_by_deadline( $base_edition, $after_close ), 'Detects deadline closure accurately' );

$full_edition = array_merge( $base_edition, array( 'registration_count' => 50 ) );
assert_same( Penalis_Event_Policy::STATUS_FULL, Penalis_Event_Policy::effective_status( $full_edition, $during_open ), 'Full quota during open window becomes full' );
assert_same( Penalis_Event_Policy::STATUS_CLOSED, Penalis_Event_Policy::effective_status( $full_edition, $after_close ), 'After close deadline takes precedence over full' );

$coming_soon = array_merge( $base_edition, array( 'status' => Penalis_Event_Policy::STATUS_COMING_SOON ) );
assert_same( Penalis_Event_Policy::STATUS_COMING_SOON, Penalis_Event_Policy::effective_status( $coming_soon, $during_open ), 'Coming Soon stays coming_soon regardless of timestamps' );

$legacy_upcoming = array_merge( $base_edition, array( 'status' => 'upcoming' ) );
assert_same( Penalis_Event_Policy::STATUS_COMING_SOON, Penalis_Event_Policy::effective_status( $legacy_upcoming, $during_open ), 'Legacy upcoming maps to coming_soon' );

assert_true( ! in_array( Penalis_Event_Policy::STATUS_FULL, Penalis_Event_Policy::admin_edition_statuses(), true ), 'Kuota Penuh is not selectable manually by admin' );

assert_same( 'Minggu, 27 Des 2026', Penalis_Event_Policy::format_short_indonesian_date( '2026-12-27' ), 'Formats compact Indonesian date with weekday for E-Ticket' );
assert_same( 'Rabu, 5 Agu 2026', Penalis_Event_Policy::format_short_indonesian_date( '2026-08-05' ), 'Formats compact Indonesian date with weekday without leading zero' );
assert_same( '', Penalis_Event_Policy::format_short_indonesian_date( '2026-02-31' ), 'Rejects invalid calendar date in compact formatter' );
assert_same( '', Penalis_Event_Policy::format_short_indonesian_date( '' ), 'Empty date returns empty compact label' );

// Settings helpers: ticket prefix, legal URL sanitization, trusted proxy & IP resolution.
assert_same( 'PEN', Penalis_Event_Policy::normalize_ticket_prefix( '' ), 'Empty ticket prefix falls back to PEN' );
assert_same( 'PEN', Penalis_Event_Policy::normalize_ticket_prefix( 'A' ), 'Single-char ticket prefix falls back to PEN' );
assert_same( 'HRT26', Penalis_Event_Policy::normalize_ticket_prefix( ' hrt-26! ' ), 'Normalizes ticket prefix to uppercase alphanumeric' );
assert_same( 'ABCDEF', Penalis_Event_Policy::normalize_ticket_prefix( 'abcdefghij' ), 'Clamps ticket prefix to max 6 chars' );
assert_same( 'PNL-HRT2-0007', Penalis_Event_Policy::format_ticket_code( 'Hari Raya Tulisan', 'fragmen-2', 7, 'pnl' ), 'Formats ticket code with custom prefix' );

assert_same( '/ketentuan-layanan/', Penalis_Event_Policy::sanitize_link_path_or_url( '/ketentuan-layanan/' ), 'Accepts safe relative legal path' );
assert_same( 'https://penalis.com/kebijakan-privasi/', Penalis_Event_Policy::sanitize_link_path_or_url( 'https://penalis.com/kebijakan-privasi/' ), 'Accepts HTTPS legal URL' );
assert_same( '/fallback/', Penalis_Event_Policy::sanitize_link_path_or_url( 'javascript:alert(1)', '/fallback/' ), 'Rejects javascript: URL with fallback' );
assert_same( '', Penalis_Event_Policy::sanitize_link_path_or_url( '//evil.example/path', '' ), 'Rejects protocol-relative URL' );

assert_same( "127.0.0.1\n173.245.48.0/20\n2400:cb00::/32", Penalis_Event_Policy::sanitize_trusted_proxies( "127.0.0.1, invalid-ip\n173.245.48.0/20\n173.245.48.0/20\n2400:cb00::/32\n10.0.0.1/99" ), 'Sanitizes valid IPv4/IPv6/CIDR proxy entries and drops invalid/duplicate ones' );
assert_true( Penalis_Event_Policy::ip_in_cidr( '173.245.48.42', '173.245.48.0/20' ), 'Matches IPv4 inside CIDR range' );
assert_true( ! Penalis_Event_Policy::ip_in_cidr( '173.245.64.1', '173.245.48.0/20' ), 'Rejects IPv4 outside CIDR range' );
assert_true( Penalis_Event_Policy::ip_in_cidr( '2400:cb00:2048:1::6814:155', '2400:cb00::/32' ), 'Matches IPv6 inside CIDR range' );

assert_same( '203.0.113.50', Penalis_Event_Policy::resolve_client_ip( '203.0.113.50', '198.51.100.9', '198.51.100.9', '' ), 'Ignores proxy headers when no trusted proxies are configured' );
assert_same( '203.0.113.50', Penalis_Event_Policy::resolve_client_ip( '203.0.113.50', '198.51.100.9', '198.51.100.9', '127.0.0.1' ), 'Ignores spoofed proxy headers from untrusted peer' );
assert_same( '198.51.100.9', Penalis_Event_Policy::resolve_client_ip( '173.245.48.42', '198.51.100.9', '192.0.2.1', '173.245.48.0/20' ), 'Honors CF-Connecting-IP when peer matches trusted proxy CIDR' );
assert_same( '198.51.100.44', Penalis_Event_Policy::resolve_client_ip( '127.0.0.1', '', '192.0.2.1, 198.51.100.44, 10.0.0.5', "127.0.0.1\n10.0.0.0/8" ), 'Picks rightmost non-trusted X-Forwarded-For hop' );

require __DIR__ . '/repository-transactions.php';

// 6. Rate limiter hybrid fixed-window tests (transient fallback + external object cache).
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( (string) $str );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}
$GLOBALS['penalis_event_test_transients'] = array();
$GLOBALS['penalis_event_test_cache']      = array();
$GLOBALS['penalis_event_test_ext_cache']  = false;
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return array_key_exists( $key, $GLOBALS['penalis_event_test_transients'] ) ? $GLOBALS['penalis_event_test_transients'][ $key ] : false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value, $expiration = 0 ) {
		$GLOBALS['penalis_event_test_transients'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'wp_using_ext_object_cache' ) ) {
	function wp_using_ext_object_cache() {
		return ! empty( $GLOBALS['penalis_event_test_ext_cache'] );
	}
}
if ( ! function_exists( 'wp_cache_get' ) ) {
	function wp_cache_get( $key, $group = '' ) {
		$k = $group . ':' . $key;
		return array_key_exists( $k, $GLOBALS['penalis_event_test_cache'] ) ? $GLOBALS['penalis_event_test_cache'][ $k ] : false;
	}
}
if ( ! function_exists( 'wp_cache_add' ) ) {
	function wp_cache_add( $key, $data, $group = '', $expire = 0 ) {
		$k = $group . ':' . $key;
		if ( array_key_exists( $k, $GLOBALS['penalis_event_test_cache'] ) ) {
			return false;
		}
		$GLOBALS['penalis_event_test_cache'][ $k ] = $data;
		return true;
	}
}
if ( ! function_exists( 'wp_cache_incr' ) ) {
	function wp_cache_incr( $key, $offset = 1, $group = '' ) {
		$k = $group . ':' . $key;
		if ( ! array_key_exists( $k, $GLOBALS['penalis_event_test_cache'] ) ) {
			return false;
		}
		$GLOBALS['penalis_event_test_cache'][ $k ] = (int) $GLOBALS['penalis_event_test_cache'][ $k ] + (int) $offset;
		return $GLOBALS['penalis_event_test_cache'][ $k ];
	}
}

require_once __DIR__ . '/../includes/class-rate-limiter.php';

$_SERVER['REMOTE_ADDR'] = '198.51.100.77';
$GLOBALS['penalis_event_test_ext_cache'] = false;
assert_true( Penalis_Event_Rate_Limiter::hit( 'register', 2, 60 ), 'Transient fallback rate limiter allows slot 1' );
assert_true( Penalis_Event_Rate_Limiter::hit( 'register', 2, 60 ), 'Transient fallback rate limiter allows slot 2' );
assert_true( ! Penalis_Event_Rate_Limiter::hit( 'register', 2, 60 ), 'Transient fallback rate limiter blocks slot 3' );

$GLOBALS['penalis_event_test_ext_cache'] = true;
assert_true( Penalis_Event_Rate_Limiter::hit( 'checkin', 2, 60 ), 'Object-cache rate limiter allows slot 1' );
assert_true( Penalis_Event_Rate_Limiter::hit( 'checkin', 2, 60 ), 'Object-cache rate limiter allows slot 2' );
assert_true( ! Penalis_Event_Rate_Limiter::hit( 'checkin', 2, 60 ), 'Object-cache rate limiter blocks slot 3' );

echo sprintf( "Penalis Event tests: %d passed, %d failed\n", $passed, $failed );
exit( $failed > 0 ? 1 : 0 );
