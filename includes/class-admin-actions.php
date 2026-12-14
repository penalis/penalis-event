<?php
/**
 * WordPress Admin POST & CSV export action handlers for Penalis Event.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles `admin-post.php` submissions and CSV participant exports for Penalis Event.
 */
final class Penalis_Event_Admin_Actions {

	/**
	 * Save event series.
	 *
	 * @return void
	 */
	public static function handle_save_series() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_series' );

		$result = Penalis_Event_Repository::save_series(
			array(
				'id'           => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0,
				'name'         => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'slug'         => isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'description'  => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'thumbnail_id' => isset( $_POST['thumbnail_id'] ) ? absint( $_POST['thumbnail_id'] ) : 0,
				'sort_order'   => isset( $_POST['sort_order'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['sort_order'] ) ) : 0,
			) + Penalis_Event_Admin::posted_seo_fields()
		);

		$base = admin_url( 'admin.php?page=' . Penalis_Event_Admin::SERIES_SLUG );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'series_saved', $base ) );
		exit;
	}

	/**
	 * Save event edition.
	 *
	 * @return void
	 */
	public static function handle_save_edition() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_edition' );

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$result = Penalis_Event_Repository::save_edition(
			array(
				'id'                     => $id,
				'series_id'              => isset( $_POST['series_id'] ) ? absint( $_POST['series_id'] ) : 0,
				'name'                   => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'slug'                   => isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'description'            => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'event_date'             => isset( $_POST['event_date'] ) ? wp_unslash( $_POST['event_date'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'start_time'             => isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'end_time'               => isset( $_POST['end_time'] ) ? wp_unslash( $_POST['end_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'venue'                  => isset( $_POST['venue'] ) ? wp_unslash( $_POST['venue'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'capacity'               => isset( $_POST['capacity'] ) ? absint( $_POST['capacity'] ) : 50,
				'status'                 => isset( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : 'draft', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'registration_open_at'   => isset( $_POST['registration_open_at'] ) ? wp_unslash( $_POST['registration_open_at'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'registration_close_at'  => isset( $_POST['registration_close_at'] ) ? wp_unslash( $_POST['registration_close_at'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'attendance_categories'  => isset( $_POST['attendance_categories'] ) ? wp_unslash( $_POST['attendance_categories'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'documentation_url'      => isset( $_POST['documentation_url'] ) ? wp_unslash( $_POST['documentation_url'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'review_url'             => isset( $_POST['review_url'] ) ? wp_unslash( $_POST['review_url'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'thumbnail_id'           => isset( $_POST['thumbnail_id'] ) ? absint( $_POST['thumbnail_id'] ) : 0,
				'invitation_template_id' => isset( $_POST['invitation_template_id'] ) ? absint( $_POST['invitation_template_id'] ) : 0,
				'invitation_config'      => array(
					'x_percent'         => isset( $_POST['invitation_x_percent'] ) ? wp_unslash( $_POST['invitation_x_percent'] ) : 50, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'y_percent'         => isset( $_POST['invitation_y_percent'] ) ? wp_unslash( $_POST['invitation_y_percent'] ) : 22, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'max_width_percent' => isset( $_POST['invitation_max_width_percent'] ) ? wp_unslash( $_POST['invitation_max_width_percent'] ) : 82, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'align'             => isset( $_POST['invitation_align'] ) ? wp_unslash( $_POST['invitation_align'] ) : 'center', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'font_size'         => isset( $_POST['invitation_font_size'] ) ? wp_unslash( $_POST['invitation_font_size'] ) : 58, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'font_family'       => isset( $_POST['invitation_font_family'] ) ? wp_unslash( $_POST['invitation_font_family'] ) : 'sans', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'text_color'        => isset( $_POST['invitation_text_color'] ) ? wp_unslash( $_POST['invitation_text_color'] ) : '#18181B', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'show_instagram'    => ! empty( $_POST['invitation_show_instagram'] ),
					'instagram_color'   => isset( $_POST['invitation_instagram_color'] ) ? wp_unslash( $_POST['invitation_instagram_color'] ) : '#5E6670', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				),
			) + Penalis_Event_Admin::posted_seo_fields()
		);

		if ( is_wp_error( $result ) ) {
			$back = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition-form' . ( $id > 0 ? '&id=' . $id : '' ) );
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $back ) );
			exit;
		}

		$target = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition&id=' . (int) $result );
		wp_safe_redirect( add_query_arg( 'pe_notice', 'edition_saved', $target ) );
		exit;
	}

	/**
	 * Quick-change edition lifecycle status.
	 *
	 * @return void
	 */
	public static function handle_set_status() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		check_admin_referer( 'penalis_event_set_status_' . $edition_id );

		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$result = Penalis_Event_Repository::set_edition_status( $edition_id, $status );
		$target = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'status_updated', $target ) );
		exit;
	}

	/**
	 * Manual participant check-in from wp-admin table.
	 *
	 * @return void
	 */
	public static function handle_manual_checkin() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		$reg_id     = isset( $_POST['registration_id'] ) ? absint( $_POST['registration_id'] ) : 0;
		check_admin_referer( 'penalis_event_manual_checkin_' . $reg_id );

		$result = Penalis_Event_Repository::manual_checkin( $reg_id, get_current_user_id() );
		$target = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'checked_in', $target ) );
		exit;
	}

	/**
	 * Cancel a registration and free up a seat.
	 *
	 * @return void
	 */
	public static function handle_cancel_registration() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		$reg_id     = isset( $_POST['registration_id'] ) ? absint( $_POST['registration_id'] ) : 0;
		check_admin_referer( 'penalis_event_cancel_registration_' . $reg_id );

		$result = Penalis_Event_Repository::cancel_registration( $reg_id );
		$target = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'cancelled', $target ) );
		exit;
	}

	/**
	 * Export participant list for an edition as UTF-8 CSV with formula neutralization.
	 *
	 * @return void
	 */
	public static function handle_export_csv() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edition_id = isset( $_GET['edition_id'] ) ? absint( $_GET['edition_id'] ) : 0;
		check_admin_referer( 'penalis_event_export_csv_' . $edition_id );

		$edition = Penalis_Event_Repository::get_edition( $edition_id );
		if ( ! $edition ) {
			wp_die( esc_html( 'Acara tidak ditemukan.' ) );
		}

		$rows     = Penalis_Event_Repository::list_registrations( $edition_id );
		$filename = sprintf(
			'peserta-%s-%s-%s.csv',
			sanitize_file_name( (string) $edition['series_slug'] ),
			sanitize_file_name( (string) $edition['slug'] ),
			gmdate( 'Ymd' )
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}

		// UTF-8 BOM so Microsoft Excel opens Indonesian characters cleanly.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv(
			$out,
			array(
				'Kode Tiket',
				'Nama Lengkap',
				'Instagram',
				'Nomor HP',
				'Email',
				'Hadir Sebagai',
				'Status',
				'Waktu Daftar (WIB)',
				'Waktu Check-in (WIB)',
				'Catatan',
			)
		);

		foreach ( $rows as $row ) {
			$cells = array(
				(string) $row['ticket_code'],
				(string) $row['name'],
				(string) $row['instagram'],
				(string) $row['phone'],
				(string) ( $row['email'] ?? '' ),
				(string) $row['attendance_category'],
				Penalis_Event_Policy::registration_status_label( (string) $row['status'] ),
				get_date_from_gmt( (string) $row['registered_at'], 'Y-m-d H:i:s' ),
				! empty( $row['checked_in_at'] ) ? get_date_from_gmt( (string) $row['checked_in_at'], 'Y-m-d H:i:s' ) : '',
				(string) ( $row['notes'] ?? '' ),
			);

			fputcsv( $out, array_map( array( 'Penalis_Event_Policy', 'sanitize_csv_cell' ), $cells ) );
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
