<?php
/** Regression cases for capacity transactions, loaded by run-tests.php. */

define( 'ARRAY_A', 'ARRAY_A' );

require_once __DIR__ . '/../includes/class-schema.php';
require_once __DIR__ . '/../includes/class-repository.php';

class WP_Error {
	public function __construct( public string $code, string $message, array $data = array() ) {}
}

function get_option( $option, $default = false ) {
	return false;
}

function sanitize_text_field( $value ) {
	return trim( $value );
}

function sanitize_textarea_field( $value ) {
	return trim( $value );
}

class Penalis_Event_Transaction_Test_DB {
	public $prefix = 'test_';
	public $insert_id = 123;
	public $available = true;
	public $cancelled_rows = 1;
	public $count_result = '0';
	public $updated_rows = 1;
	public $commit_result = true;
	public $commands = array();

	public function prepare( $sql, ...$args ) {
		return $sql;
	}

	public function query( $sql ) {
		if ( str_starts_with( $sql, 'UPDATE' ) ) {
			assert_true( str_contains( $sql, "status IN ('confirmed', 'checked_in')" ), 'Cancellation checks the active status in the write' );
			$this->commands[] = 'cancel participant';
			return $this->cancelled_rows;
		}
		$this->commands[] = $sql;
		return 'COMMIT' !== $sql || $this->commit_result;
	}

	public function get_var( $sql ) {
		if ( str_contains( $sql, 'GET_LOCK' ) ) {
			$this->commands[] = 'acquire lock';
			return $this->available ? '1' : '0';
		}
		if ( str_contains( $sql, 'RELEASE_LOCK' ) ) {
			$this->commands[] = 'release lock';
			return '1';
		}
		if ( str_contains( $sql, "status IN ('confirmed', 'checked_in')" ) ) {
			$this->commands[] = 'count active participants';
			return $this->count_result;
		}
		if ( str_contains( $sql, 'FOR UPDATE' ) ) {
			$this->commands[] = 'lock edition';
			return '7';
		}
		return str_contains( $sql, 'COUNT(*)' ) ? '0' : '7';
	}

	public function get_row( $sql, $output ) {
		if ( ! str_contains( $sql, 'FOR UPDATE' ) ) {
			return null;
		}
		$this->commands[] = 'lock edition';
		return array(
			'status'                => Penalis_Event_Policy::STATUS_OPEN,
			'capacity'              => 1,
			'registration_count'    => 0,
			'attendance_categories' => 'Umum',
			'series_name'           => 'Bahas Karya',
			'slug'                  => 'fragmen-1',
		);
	}

	public function insert( $table, $data ) {
		$this->commands[] = 'insert participant';
		return 1;
	}

	public function update( $table, $data, $where, $format, $where_format ) {
		$this->commands[] = 'write count ' . $data['registration_count'];
		return $this->updated_rows;
	}
}

$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->available = false;
$result = Penalis_Event_Repository::cancel_registration( 123 );
assert_same( 'busy', $result->code, 'Cancellation rejects an unavailable edition lock' );
assert_same( array( 'acquire lock' ), $wpdb->commands, 'Busy cancellation does not open a transaction or write' );

$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->cancelled_rows = 0;
$result = Penalis_Event_Repository::cancel_registration( 123 );
assert_same( 'already_cancelled', $result->code, 'A concurrent cancellation cannot release a second seat' );
assert_same( array( 'cancel participant', 'ROLLBACK', 'release lock' ), array_slice( $wpdb->commands, -3 ), 'Cancellation rechecks status before recounting' );

$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->updated_rows = false;
$result = Penalis_Event_Repository::cancel_registration( 123 );
assert_same( 'db_error', $result->code, 'Count write failure is reported to the caller' );
assert_same( array( 'write count 0', 'ROLLBACK', 'release lock' ), array_slice( $wpdb->commands, -3 ), 'Count write failure rolls back cancellation' );

$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->updated_rows = 0;
assert_same( true, Penalis_Event_Repository::cancel_registration( 123 ), 'An already-correct stored count can still commit the cancellation' );
assert_same( array( 'acquire lock', 'START TRANSACTION', 'lock edition', 'cancel participant', 'count active participants', 'write count 0', 'COMMIT', 'release lock' ), $wpdb->commands, 'Cancellation commits the participant and count while holding the lock' );

$participant = array( 'name' => 'Writer', 'instagram' => 'writer', 'phone' => '081234567890', 'attendance_category' => 'Umum', 'privacy_consent' => true );
$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->updated_rows = false;
$result = Penalis_Event_Repository::register_participant( 7, $participant );
assert_same( 'db_error', $result->code, 'Registration returns no ticket when the count write fails' );
assert_same( array( 'insert participant', 'write count 1', 'ROLLBACK', 'release lock' ), array_slice( $wpdb->commands, -4 ), 'A failed count write rolls back the inserted ticket' );

$wpdb = new Penalis_Event_Transaction_Test_DB();
$wpdb->commit_result = false;
$result = Penalis_Event_Repository::register_participant( 7, $participant );
assert_same( 'db_error', $result->code, 'A failed commit does not return a ticket' );
assert_same( array( 'COMMIT', 'ROLLBACK', 'release lock' ), array_slice( $wpdb->commands, -3 ), 'A failed commit attempts rollback before releasing the lock' );
