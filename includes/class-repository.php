<?php
/**
 * Database repository with atomic registration and check-in concurrency guards.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access layer for event series, editions, and registrations.
 */
final class Penalis_Event_Repository {
	/*
	 * =====================================================================
	 * Event Series
	 * =====================================================================
	 */

	/**
	 * Fetch all event series ordered by manual `sort_order`, then alphabetically.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_series() {
		global $wpdb;
		$table = Penalis_Event_Schema::series_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC, name ASC", ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Find one series by ID.
	 *
	 * @param int $series_id Series ID.
	 * @return array<string,mixed>|null
	 */
	public static function get_series( $series_id ) {
		global $wpdb;
		$table = Penalis_Event_Schema::series_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $series_id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Find one series by slug.
	 *
	 * @param string $slug Series slug.
	 * @return array<string,mixed>|null
	 */
	public static function get_series_by_slug( $slug ) {
		global $wpdb;
		$table = Penalis_Event_Schema::series_table();
		$slug  = Penalis_Event_Policy::normalize_slug( $slug );
		if ( '' === $slug ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s", $slug ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Create or update an event segment (series).
	 *
	 * @param array<string,mixed> $data Segment fields and optional SEO overrides.
	 * @return int|WP_Error Saved segment ID or error.
	 */
	public static function save_series( array $data ) {
		global $wpdb;
		$table      = Penalis_Event_Schema::series_table();
		$id         = isset( $data['id'] ) ? max( 0, (int) $data['id'] ) : 0;
		$name       = trim( sanitize_text_field( (string) ( $data['name'] ?? '' ) ) );
		$slug       = Penalis_Event_Policy::normalize_slug( '' !== trim( (string) ( $data['slug'] ?? '' ) ) ? (string) $data['slug'] : $name );
		$desc       = trim( sanitize_textarea_field( (string) ( $data['description'] ?? '' ) ) );
		$thumb_id   = isset( $data['thumbnail_id'] ) ? max( 0, (int) $data['thumbnail_id'] ) : 0;
		$sort_order = isset( $data['sort_order'] ) ? max( -9999, min( 9999, (int) $data['sort_order'] ) ) : 0;
		if ( $thumb_id > 0 && ( ! function_exists( 'wp_attachment_is_image' ) || ! wp_attachment_is_image( $thumb_id ) ) ) {
			$thumb_id = 0;
		}

		if ( '' === $name || '' === $slug ) {
			return new WP_Error( 'invalid_series', 'Nama dan slug segmen event wajib diisi.' );
		}

		$existing = self::get_series_by_slug( $slug );
		if ( $existing && (int) $existing['id'] !== $id ) {
			return new WP_Error( 'duplicate_slug', 'Slug segmen event sudah digunakan. Pilih slug lain.' );
		}

		$now         = gmdate( 'Y-m-d H:i:s' );
		$seo         = self::seo_fields( $data );
		$seo_formats = array_map( static fn( $value ) => is_int( $value ) ? '%d' : '%s', array_values( $seo ) );
		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				array(
					'name'         => $name,
					'slug'         => $slug,
					'description'  => $desc,
					'thumbnail_id' => $thumb_id,
					'sort_order'   => $sort_order,
					'updated_at'   => $now,
				) + $seo,
				array( 'id' => $id ),
				array_merge( array( '%s', '%s', '%s', '%d', '%d', '%s' ), $seo_formats ),
				array( '%d' )
			);
			return false === $updated ? new WP_Error( 'db_error', 'Gagal memperbarui segmen event.' ) : $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'name'         => $name,
				'slug'         => $slug,
				'description'  => $desc,
				'thumbnail_id' => $thumb_id,
				'sort_order'   => $sort_order,
				'created_at'   => $now,
				'updated_at'   => $now,
			) + $seo,
			array_merge( array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' ), $seo_formats )
		);

		return false === $inserted ? new WP_Error( 'db_error', 'Gagal membuat segmen event baru.' ) : (int) $wpdb->insert_id;
	}

	/**
	 * Normalize submitted overrides, preserving existing values on partial saves.
	 *
	 * @param array<string,mixed> $data Submitted series or edition payload.
	 * @return array<string,mixed>
	 */
	private static function seo_fields( array $data ): array {
		$fields = array();
		foreach ( array( 'seo_title', 'meta_description' ) as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$fields[ $key ] = sanitize_text_field( $data[ $key ] );
			}
		}
		if ( array_key_exists( 'og_image_id', $data ) ) {
			$fields['og_image_id'] = max( 0, (int) $data['og_image_id'] );
		}
		return $fields;
	}

	/*
	 * =====================================================================
	 * Event Editions (Fragmen)
	 * =====================================================================
	 */

	/**
	 * Fetch editions joined with their series info.
	 *
	 * @param array<string,mixed> $args Optional filters (`series_id`, `public_only`).
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_editions( array $args = array() ) {
		global $wpdb;
		$editions = Penalis_Event_Schema::editions_table();
		$series   = Penalis_Event_Schema::series_table();
		$where    = array( '1=1' );
		$params   = array();

		if ( ! empty( $args['series_id'] ) ) {
			$where[]  = 'e.series_id = %d';
			$params[] = (int) $args['series_id'];
		}

		if ( ! empty( $args['public_only'] ) ) {
			$where[] = "e.status <> 'draft'";
		}

		$sql = "SELECT e.*, s.name AS series_name, s.slug AS series_slug
			FROM {$editions} e
			INNER JOIN {$series} s ON s.id = e.series_id
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY COALESCE(e.event_date, "9999-12-31") DESC, e.id DESC';

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $sql, ARRAY_A );
		}

		return is_array( $rows ) ? array_map( array( __CLASS__, 'hydrate_edition' ), $rows ) : array();
	}

	/**
	 * Get one edition by ID (joined with series).
	 *
	 * @param int $edition_id Edition ID.
	 * @return array<string,mixed>|null
	 */
	public static function get_edition( $edition_id ) {
		global $wpdb;
		$editions = Penalis_Event_Schema::editions_table();
		$series   = Penalis_Event_Schema::series_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table names.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.*, s.name AS series_name, s.slug AS series_slug, s.description AS series_description
				FROM {$editions} e
				INNER JOIN {$series} s ON s.id = e.series_id
				WHERE e.id = %d",
				(int) $edition_id
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return is_array( $row ) ? self::hydrate_edition( $row ) : null;
	}

	/**
	 * Get one edition by series slug and edition slug.
	 *
	 * @param string $series_slug  Series slug.
	 * @param string $edition_slug Edition slug.
	 * @return array<string,mixed>|null
	 */
	public static function get_edition_by_slugs( $series_slug, $edition_slug ) {
		global $wpdb;
		$editions     = Penalis_Event_Schema::editions_table();
		$series       = Penalis_Event_Schema::series_table();
		$series_slug  = Penalis_Event_Policy::normalize_slug( $series_slug );
		$edition_slug = Penalis_Event_Policy::normalize_slug( $edition_slug );

		if ( '' === $series_slug || '' === $edition_slug ) {
			return null;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table names.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.*, s.name AS series_name, s.slug AS series_slug, s.description AS series_description
				FROM {$editions} e
				INNER JOIN {$series} s ON s.id = e.series_id
				WHERE s.slug = %s AND e.slug = %s",
				$series_slug,
				$edition_slug
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return is_array( $row ) ? self::hydrate_edition( $row ) : null;
	}

	/**
	 * Create or update an event edition.
	 *
	 * @param array<string,mixed> $data Edition fields.
	 * @return int|WP_Error Saved edition ID or error.
	 */
	public static function save_edition( array $data ) {
		global $wpdb;
		$table     = Penalis_Event_Schema::editions_table();
		$id        = isset( $data['id'] ) ? max( 0, (int) $data['id'] ) : 0;
		$series_id = isset( $data['series_id'] ) ? max( 0, (int) $data['series_id'] ) : 0;
		$name      = trim( sanitize_text_field( (string) ( $data['name'] ?? '' ) ) );
		$slug      = Penalis_Event_Policy::normalize_slug( '' !== trim( (string) ( $data['slug'] ?? '' ) ) ? (string) $data['slug'] : $name );
		$desc      = trim( wp_kses_post( (string) ( $data['description'] ?? '' ) ) );
		$date      = trim( sanitize_text_field( (string) ( $data['event_date'] ?? '' ) ) );
		$start     = substr( trim( sanitize_text_field( (string) ( $data['start_time'] ?? '' ) ) ), 0, 5 );
		$end       = substr( trim( sanitize_text_field( (string) ( $data['end_time'] ?? '' ) ) ), 0, 5 );
		$venue     = trim( sanitize_text_field( (string) ( $data['venue'] ?? '' ) ) );
		$capacity  = max( 1, (int) ( $data['capacity'] ?? 50 ) );
		$status    = Penalis_Event_Policy::normalize_manual_status( (string) ( $data['status'] ?? Penalis_Event_Policy::STATUS_DRAFT ) );
		$open_utc  = Penalis_Event_Policy::wib_local_to_utc( (string) ( $data['registration_open_at'] ?? '' ) );
		$close_utc = Penalis_Event_Policy::wib_local_to_utc( (string) ( $data['registration_close_at'] ?? '' ) );
		$cats      = Penalis_Event_Policy::parse_categories( $data['attendance_categories'] ?? array() );
		$doc_url   = esc_url_raw( trim( (string) ( $data['documentation_url'] ?? '' ) ) );
		$rev_url   = esc_url_raw( trim( (string) ( $data['review_url'] ?? '' ) ) );
		$thumb_id  = isset( $data['thumbnail_id'] ) ? max( 0, (int) $data['thumbnail_id'] ) : 0;
		if ( $thumb_id > 0 && ( ! function_exists( 'wp_attachment_is_image' ) || ! wp_attachment_is_image( $thumb_id ) ) ) {
			$thumb_id = 0;
		}
		$tpl_id = isset( $data['invitation_template_id'] ) ? max( 0, (int) $data['invitation_template_id'] ) : 0;
		if ( $tpl_id > 0 && ( ! function_exists( 'wp_attachment_is_image' ) || ! wp_attachment_is_image( $tpl_id ) ) ) {
			$tpl_id = 0;
		}
		$inv_cfg = Penalis_Event_Policy::sanitize_invitation_config( $data['invitation_config'] ?? null );

		if ( $series_id <= 0 || ! self::get_series( $series_id ) ) {
			return new WP_Error( 'invalid_series', 'Pilih segmen event yang valid.' );
		}

		if ( '' === $name || '' === $slug ) {
			return new WP_Error( 'invalid_edition', 'Nama dan slug Fragmen wajib diisi.' );
		}
		$template_error = self::validate_open_invitation( $status, $tpl_id );
		if ( is_wp_error( $template_error ) ) {
			return $template_error;
		}

		if ( '' !== $date && 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return new WP_Error( 'invalid_date', 'Format tanggal acara tidak valid.' );
		}

		if ( null === $open_utc || null === $close_utc ) {
			return new WP_Error( 'invalid_reg_window', 'Format jadwal buka atau tutup pendaftaran tidak valid.' );
		}

		if ( '' !== $open_utc && '' !== $close_utc && $close_utc <= $open_utc ) {
			return new WP_Error( 'invalid_reg_window', 'Waktu tutup pendaftaran harus lebih lambat dari waktu buka pendaftaran.' );
		}

		// Ensure slug uniqueness within the same series.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table name.
		$dup_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE series_id = %d AND slug = %s AND id <> %d",
				$series_id,
				$slug,
				$id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $dup_id > 0 ) {
			return new WP_Error( 'duplicate_slug', 'Slug Fragmen ini sudah dipakai dalam segmen yang sama.' );
		}

		$now = gmdate( 'Y-m-d H:i:s' );

		if ( $id > 0 ) {
			$existing = self::get_edition( $id );
			if ( ! $existing ) {
				return new WP_Error( 'not_found', 'Fragmen event tidak ditemukan.' );
			}
			if ( $capacity < (int) $existing['registration_count'] ) {
				return new WP_Error(
					'capacity_too_low',
					sprintf( 'Kapasitas tidak boleh lebih kecil dari jumlah peserta terdaftar saat ini (%d).', (int) $existing['registration_count'] )
				);
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				array(
					'series_id'              => $series_id,
					'name'                   => $name,
					'slug'                   => $slug,
					'description'            => $desc,
					'event_date'             => '' !== $date ? $date : null,
					'start_time'             => '' !== $start ? $start : null,
					'end_time'               => '' !== $end ? $end : null,
					'venue'                  => $venue,
					'capacity'               => $capacity,
					'status'                 => $status,
					'registration_open_at'   => '' !== $open_utc ? $open_utc : null,
					'registration_close_at'  => '' !== $close_utc ? $close_utc : null,
					'attendance_categories'  => wp_json_encode( $cats ),
					'documentation_url'      => '' !== $doc_url ? $doc_url : null,
					'review_url'             => '' !== $rev_url ? $rev_url : null,
					'thumbnail_id'           => $thumb_id,
					'invitation_template_id' => $tpl_id,
					'invitation_config'      => wp_json_encode( $inv_cfg ),
					'updated_at'             => $now,
				) + self::seo_fields( $data ),
				array( 'id' => $id )
			);

			return false === $updated ? new WP_Error( 'db_error', 'Gagal memperbarui fragmen event.' ) : $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'series_id'              => $series_id,
				'name'                   => $name,
				'slug'                   => $slug,
				'description'            => $desc,
				'event_date'             => '' !== $date ? $date : null,
				'start_time'             => '' !== $start ? $start : null,
				'end_time'               => '' !== $end ? $end : null,
				'venue'                  => $venue,
				'capacity'               => $capacity,
				'registration_count'     => 0,
				'status'                 => $status,
				'registration_open_at'   => '' !== $open_utc ? $open_utc : null,
				'registration_close_at'  => '' !== $close_utc ? $close_utc : null,
				'attendance_categories'  => wp_json_encode( $cats ),
				'documentation_url'      => '' !== $doc_url ? $doc_url : null,
				'review_url'             => '' !== $rev_url ? $rev_url : null,
				'thumbnail_id'           => $thumb_id,
				'invitation_template_id' => $tpl_id,
				'invitation_config'      => wp_json_encode( $inv_cfg ),
				'created_at'             => $now,
				'updated_at'             => $now,
			) + self::seo_fields( $data )
		);

		return false === $inserted ? new WP_Error( 'db_error', 'Gagal membuat fragmen event baru.' ) : (int) $wpdb->insert_id;
	}

	/**
	 * Quick-update the lifecycle status of an edition.
	 *
	 * @param int    $edition_id Edition ID.
	 * @param string $status     Target status.
	 * @return true|WP_Error
	 */
	public static function set_edition_status( $edition_id, $status ) {
		global $wpdb;
		$edition = self::get_edition( $edition_id );
		if ( ! $edition ) {
			return new WP_Error( 'not_found', 'Fragmen event tidak ditemukan.' );
		}

		$status = sanitize_key( (string) $status );
		if ( ! in_array( $status, Penalis_Event_Policy::admin_edition_statuses(), true ) ) {
			return new WP_Error( 'invalid_status', 'Status event tidak valid.' );
		}

		$template_id    = (int) $edition['invitation_template_id'];
		$template_error = self::validate_open_invitation( $status, $template_id );
		if ( is_wp_error( $template_error ) ) {
			return $template_error;
		}

		$where = array( 'id' => (int) $edition_id );
		if ( Penalis_Event_Policy::STATUS_OPEN === $status ) {
			// A concurrent edit may have removed or replaced the validated template.
			$where['invitation_template_id'] = $template_id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			Penalis_Event_Schema::editions_table(),
			array(
				'status'     => $status,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			$where,
			array( '%s', '%s' ),
			array_fill( 0, count( $where ), '%d' )
		);
		if ( false === $updated ) {
			return new WP_Error( 'db_error', 'Gagal memperbarui status Fragmen.' );
		}
		if ( 0 === $updated && Penalis_Event_Policy::STATUS_OPEN === $status ) {
			$current = self::get_edition( $edition_id );
			if ( ! $current || $status !== $current['status'] || $template_id !== (int) $current['invitation_template_id'] ) {
				return new WP_Error( 'edition_changed', 'Fragmen berubah saat status disimpan. Muat ulang halaman dan coba lagi.' );
			}
		}

		return true;
	}

	/**
	 * Ensure editions opening registration configure a valid custom invitation image.
	 *
	 * @param string $status      Target edition manual status.
	 * @param int    $template_id Invitation background attachment ID.
	 * @return true|WP_Error
	 */
	private static function validate_open_invitation( $status, $template_id ) {
		if ( Penalis_Event_Policy::STATUS_OPEN === $status && ! (
			$template_id > 0 && wp_attachment_is_image( $template_id ) && wp_get_attachment_image_url( $template_id, 'full' )
		) ) {
			return new WP_Error( 'invitation_template_required', 'Pilih gambar Template Undangan Kustom di Edit Fragmen sebelum membuka pendaftaran.' );
		}

		return true;
	}

	/*
	 * =====================================================================
	 * Atomic Participant Registration & Venue Check-In
	 * =====================================================================
	 */

	/**
	 * Register a participant atomically with capacity and duplicate enforcement.
	 *
	 * Uses a per-edition MySQL advisory lock plus an InnoDB `FOR UPDATE` row
	 * lock so two simultaneous last-slot submissions can never overbook capacity
	 * or create two active registrations for the same phone number.
	 *
	 * @param int                 $edition_id Edition ID.
	 * @param array<string,mixed> $input      Raw participant form input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function register_participant( $edition_id, array $input ) {
		global $wpdb;

		$settings   = Penalis_Event_Schema::settings();
		$edition_id = max( 0, (int) $edition_id );
		$name       = trim( sanitize_text_field( (string) ( $input['name'] ?? '' ) ) );
		$raw_ig     = trim( sanitize_text_field( (string) ( $input['instagram'] ?? '' ) ) );
		$norm_ig    = Penalis_Event_Policy::normalize_instagram( $raw_ig );
		$raw_phone  = trim( sanitize_text_field( (string) ( $input['phone'] ?? '' ) ) );
		$norm_phone = Penalis_Event_Policy::normalize_phone( $raw_phone );
		$show_email = ! empty( $settings['show_email_field'] );
		$raw_email  = $show_email ? trim( (string) ( $input['email'] ?? '' ) ) : '';
		$email      = '' !== $raw_email ? trim( sanitize_email( $raw_email ) ) : '';
		$category   = trim( sanitize_text_field( (string) ( $input['attendance_category'] ?? '' ) ) );
		$notes      = trim( sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) ) );
		$consent    = ! empty( $input['privacy_consent'] );

		if ( $edition_id <= 0 ) {
			return new WP_Error( 'not_found', 'Acara tidak ditemukan.', array( 'status' => 404 ) );
		}
		if ( '' === $name || strlen( $name ) < 2 || strlen( $name ) > 120 ) {
			return new WP_Error(
				'validation_error',
				'Masukkan nama lengkap kamu (2–120 karakter).',
				array(
					'status' => 422,
					'field'  => 'name',
				)
			);
		}
		if ( ! Penalis_Event_Policy::is_valid_instagram( $norm_ig ) ) {
			return new WP_Error(
				'validation_error',
				'Masukkan username Instagram yang valid (contoh: @username).',
				array(
					'status' => 422,
					'field'  => 'instagram',
				)
			);
		}
		if ( ! Penalis_Event_Policy::is_valid_phone( $norm_phone ) ) {
			return new WP_Error(
				'validation_error',
				'Masukkan nomor HP/WhatsApp Indonesia yang valid (contoh: 08123456789).',
				array(
					'status' => 422,
					'field'  => 'phone',
				)
			);
		}
		if ( '' !== $raw_email && ! is_email( $email ) ) {
			return new WP_Error(
				'validation_error',
				'Format alamat email tidak valid.',
				array(
					'status' => 422,
					'field'  => 'email',
				)
			);
		}
		if ( ! $consent ) {
			$msg = Penalis_Event_Policy::registration_consent_error( '' !== (string) ( $settings['terms_url'] ?? '' ) );
			return new WP_Error(
				'validation_error',
				$msg,
				array(
					'status' => 422,
					'field'  => 'privacy_consent',
				)
			);
		}

		$lock_name = 'penalis_event_reg_' . $edition_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$acquired = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );
		if ( 1 !== $acquired ) {
			return new WP_Error( 'busy', 'Pendaftaran sedang padat. Silakan coba beberapa detik lagi.', array( 'status' => 503 ) );
		}

		$editions_table = Penalis_Event_Schema::editions_table();
		$series_table   = Penalis_Event_Schema::series_table();
		$regs_table     = Penalis_Event_Schema::registrations_table();
		$transaction    = false;
		$write_error    = new WP_Error( 'db_error', 'Gagal menyimpan pendaftaran. Silakan coba lagi.', array( 'status' => 500 ) );

		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$transaction = false !== $wpdb->query( 'START TRANSACTION' );
			if ( ! $transaction ) {
				return $write_error;
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table names.
			$edition = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT e.*, s.name AS series_name, s.slug AS series_slug
					FROM {$editions_table} e
					INNER JOIN {$series_table} s ON s.id = e.series_id
					WHERE e.id = %d
					FOR UPDATE",
					$edition_id
				),
				ARRAY_A
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			if ( ! is_array( $edition ) ) {
				return new WP_Error( 'not_found', 'Acara tidak ditemukan.', array( 'status' => 404 ) );
			}

			$effective_status = Penalis_Event_Policy::effective_status( $edition );
			if ( Penalis_Event_Policy::STATUS_OPEN !== $effective_status ) {
				$error_code = Penalis_Event_Policy::STATUS_FULL === $effective_status ? 'full' : 'not_open';
				return new WP_Error( $error_code, self::closed_status_message( $effective_status, $edition ), array( 'status' => 409 ) );
			}

			$allowed_categories = Penalis_Event_Policy::parse_categories( $edition['attendance_categories'] );
			if ( ! in_array( $category, $allowed_categories, true ) ) {
				return new WP_Error(
					'validation_error',
					'Pilih kategori kehadiran yang tersedia.',
					array(
						'status' => 422,
						'field'  => 'attendance_category',
					)
				);
			}

			// Duplicate check by canonical normalized phone within this edition.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table name.
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, ticket_code, name, status FROM {$regs_table}
					WHERE edition_id = %d AND normalized_phone = %s AND status IN ('confirmed', 'checked_in')
					LIMIT 1",
					$edition_id,
					$norm_phone
				),
				ARRAY_A
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			if ( is_array( $existing ) ) {
				return new WP_Error(
					'duplicate_registration',
					sprintf(
						'Nomor HP ini sudah terdaftar untuk acara ini (Kode Tiket: %s). Jika tiketmu hilang, tunjukkan nama dan nomor HP ke panitia saat registrasi ulang di lokasi.',
						(string) $existing['ticket_code']
					),
					array(
						'status'     => 409,
						'ticketCode' => (string) $existing['ticket_code'],
					)
				);
			}

			$current_count = (int) $edition['registration_count'];
			$capacity      = (int) $edition['capacity'];

			if ( $current_count >= $capacity ) {
				return new WP_Error( 'full', 'Maaf, kuota peserta untuk acara ini sudah penuh.', array( 'status' => 409 ) );
			}

			// Compute next sequence number for human-readable ticket code.
			$settings      = Penalis_Event_Schema::settings();
			$ticket_prefix = (string) ( $settings['ticket_code_prefix'] ?? 'PEN' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$total_rows  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$regs_table} WHERE edition_id = %d", $edition_id ) );
			$seq         = $total_rows + 1;
			$ticket_code = Penalis_Event_Policy::format_ticket_code( (string) $edition['series_name'], (string) $edition['slug'], $seq, $ticket_prefix );

			// Ensure ticket code is unique even if earlier rows existed.
			while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$regs_table} WHERE ticket_code = %s", $ticket_code ) ) > 0 ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				++$seq;
				$ticket_code = Penalis_Event_Policy::format_ticket_code( (string) $edition['series_name'], (string) $edition['slug'], $seq, $ticket_prefix );
			}

			$raw_token  = Penalis_Event_Policy::generate_ticket_token();
			$token_hash = Penalis_Event_Policy::hash_ticket_token( $raw_token );
			$now        = gmdate( 'Y-m-d H:i:s' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$regs_table,
				array(
					'edition_id'           => $edition_id,
					'ticket_code'          => $ticket_code,
					'ticket_token_hash'    => $token_hash,
					'name'                 => $name,
					'instagram'            => '@' . $norm_ig,
					'normalized_instagram' => $norm_ig,
					'email'                => '' !== $email ? $email : null,
					'phone'                => $raw_phone,
					'normalized_phone'     => $norm_phone,
					'attendance_category'  => $category,
					'notes'                => '' !== $notes ? $notes : null,
					'status'               => Penalis_Event_Policy::REG_CONFIRMED,
					'registered_at'        => $now,
					'checked_in_at'        => null,
					'checked_in_by'        => 0,
					'created_at'           => $now,
					'updated_at'           => $now,
				)
			);

			if ( false === $inserted ) {
				return $write_error;
			}

			$registration_id = (int) $wpdb->insert_id;
			$next_count      = $current_count + 1;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$editions_table,
				array(
					'registration_count' => $next_count,
					'updated_at'         => $now,
				),
				array( 'id' => $edition_id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			if ( 1 !== $updated ) {
				return $write_error;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				return $write_error;
			}
			$transaction = false;

			return array(
				'id'         => $registration_id,
				'ticketCode' => $ticket_code,
				'token'      => $raw_token,
				'ticketUrl'  => Penalis_Event_Frontend::ticket_url( $raw_token ),
			);
		} catch ( Exception $e ) {
			return new WP_Error( 'db_error', 'Terjadi kesalahan saat memproses pendaftaran.', array( 'status' => 500 ) );
		} finally {
			if ( $transaction ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( 'ROLLBACK' );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
	}

	/**
	 * Safe minimal ticket lookup for the public `/event/t/<token>` page.
	 *
	 * Never returns phone number, email address, or personal notes.
	 *
	 * @param string $raw_token Raw bearer token.
	 * @return array<string,mixed>|null
	 */
	public static function lookup_ticket_by_token( $raw_token ) {
		global $wpdb;
		$token = Penalis_Event_Policy::extract_token_from_input( $raw_token );
		if ( '' === $token ) {
			return null;
		}

		$hash     = Penalis_Event_Policy::hash_ticket_token( $token );
		$regs     = Penalis_Event_Schema::registrations_table();
		$editions = Penalis_Event_Schema::editions_table();
		$series   = Penalis_Event_Schema::series_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB table query with Schema helper table names.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT r.ticket_code, r.name, r.instagram, r.attendance_category, r.status AS registration_status,
					r.checked_in_at, r.registered_at,
					e.name AS edition_name, e.slug AS edition_slug, e.event_date, e.start_time, e.end_time, e.venue, e.status AS edition_status,
					e.invitation_template_id, e.invitation_config,
					s.name AS series_name, s.slug AS series_slug
				FROM {$regs} r
				INNER JOIN {$editions} e ON e.id = r.edition_id
				INNER JOIN {$series} s ON s.id = e.series_id
				WHERE r.ticket_token_hash = %s
				LIMIT 1",
				$hash
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $row ) || Penalis_Event_Policy::REG_DUPLICATE === (string) $row['registration_status'] ) {
			return null;
		}

		return $row;
	}

	/**
	 * Atomically check in a participant by raw token or ticket URL.
	 *
	 * @param string $raw_input Raw token or scanned QR URL.
	 * @param int    $staff_id  Authenticated staff WP user ID.
	 * @return array<string,mixed>
	 */
	public static function checkin_by_token( $raw_input, $staff_id ) {
		$token = Penalis_Event_Policy::extract_token_from_input( $raw_input );
		if ( '' === $token ) {
			return array(
				'ok'      => false,
				'code'    => 'invalid',
				'message' => 'Format QR / token tiket tidak valid.',
			);
		}

		return self::process_checkin( Penalis_Event_Policy::hash_ticket_token( $token ), $staff_id, false, true );
	}

	/**
	 * Look up or check in a participant by normalized ticket code.
	 *
	 * @param string $ticket_code Normalized ticket code.
	 * @param int    $staff_id    Authenticated staff WP user ID.
	 * @param bool   $confirm     Whether to record check-in.
	 * @return array<string,mixed>
	 */
	public static function checkin_by_ticket_code( $ticket_code, $staff_id, $confirm ) {
		return self::process_checkin( $ticket_code, $staff_id, true, $confirm );
	}

	/**
	 * Shared atomic check-in or read-only ticket lookup handler.
	 *
	 * @param string $identifier Ticket code or SHA-256 token hash.
	 * @param int    $staff_id   Authenticated staff WP user ID.
	 * @param bool   $by_code    True to match `ticket_code`, false to match `ticket_token_hash`.
	 * @param bool   $confirm    Whether to persist `checked_in` status.
	 * @return array<string,mixed>
	 */
	private static function process_checkin( $identifier, $staff_id, $by_code, $confirm ) {
		global $wpdb;
		$column   = $by_code ? 'ticket_code' : 'ticket_token_hash';
		$regs     = Penalis_Event_Schema::registrations_table();
		$editions = Penalis_Event_Schema::editions_table();
		$series   = Penalis_Event_Schema::series_table();
		$affected = 0;

		if ( $confirm ) {
			$now = gmdate( 'Y-m-d H:i:s' );
			// A scan and a manual confirmation can race on the same registration.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Atomic check-in conditional update against Schema table and whitelisted column.
			$affected = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$regs}
					SET status = %s, checked_in_at = %s, checked_in_by = %d, updated_at = %s
					WHERE {$column} = %s AND status = %s AND checked_in_at IS NULL",
					Penalis_Event_Policy::REG_CHECKED_IN,
					$now,
					(int) $staff_id,
					$now,
					$identifier,
					Penalis_Event_Policy::REG_CONFIRMED
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB lookup with Schema helper table names and whitelisted column.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT r.id, r.ticket_code, r.name, r.instagram, r.attendance_category, r.status, r.checked_in_at,
					e.name AS edition_name, s.name AS series_name
				FROM {$regs} r
				INNER JOIN {$editions} e ON e.id = r.edition_id
				INNER JOIN {$series} s ON s.id = e.series_id
				WHERE r.{$column} = %s
				LIMIT 1",
				$identifier
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $row ) ) {
			return array(
				'ok'      => false,
				'code'    => 'invalid',
				'message' => 'Tiket tidak ditemukan atau tidak valid.',
			);
		}

		$participant = array(
			'name'               => (string) $row['name'],
			'attendanceCategory' => (string) $row['attendance_category'],
			'ticketCode'         => (string) $row['ticket_code'],
			'eventTitle'         => (string) $row['series_name'] . ' — ' . (string) $row['edition_name'],
			'checkedInAt'        => (string) ( $row['checked_in_at'] ?? '' ),
		);
		if ( ! $by_code ) {
			$participant['instagram'] = (string) $row['instagram'];
		}

		if ( 1 === (int) $affected ) {
			return array(
				'ok'          => true,
				'code'        => 'checked_in',
				'message'     => 'Check-in berhasil! Peserta dipersilakan masuk.',
				'participant' => $participant,
			);
		}

		if ( Penalis_Event_Policy::REG_CHECKED_IN === (string) $row['status'] || ! empty( $row['checked_in_at'] ) ) {
			return array(
				'ok'          => false,
				'code'        => 'already_checked_in',
				'message'     => 'Tiket ini sudah pernah check-in sebelumnya.',
				'participant' => $participant,
			);
		}

		if ( Penalis_Event_Policy::REG_CANCELLED === (string) $row['status'] ) {
			return array(
				'ok'          => false,
				'code'        => 'cancelled',
				'message'     => 'Registrasi tiket ini telah dibatalkan.',
				'participant' => $participant,
			);
		}

		if ( ! $confirm && Penalis_Event_Policy::REG_CONFIRMED === (string) $row['status'] ) {
			return array(
				'ok'          => true,
				'code'        => 'ready',
				'message'     => 'Tiket valid. Cocokkan nama peserta dan Fragmen.',
				'participant' => $participant,
			);
		}

		return array(
			'ok'      => false,
			'code'    => 'invalid',
			'message' => 'Tiket tidak valid untuk check-in.',
		);
	}

	/**
	 * Manual check-in from wp-admin participant table (lost ticket fallback).
	 *
	 * @param int $registration_id Registration ID.
	 * @param int $staff_id        Staff WP user ID.
	 * @return true|WP_Error
	 */
	public static function manual_checkin( $registration_id, $staff_id ) {
		global $wpdb;
		$regs = Penalis_Event_Schema::registrations_table();
		$now  = gmdate( 'Y-m-d H:i:s' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom InnoDB conditional update using Schema helper table name.
		$affected = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$regs}
				SET status = %s, checked_in_at = %s, checked_in_by = %d, updated_at = %s
				WHERE id = %d AND status = %s AND checked_in_at IS NULL",
				Penalis_Event_Policy::REG_CHECKED_IN,
				$now,
				(int) $staff_id,
				$now,
				(int) $registration_id,
				Penalis_Event_Policy::REG_CONFIRMED
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( 1 !== (int) $affected ) {
			return new WP_Error( 'cannot_checkin', 'Peserta tidak dapat check-in (mungkin sudah hadir atau dibatalkan).' );
		}

		return true;
	}

	/**
	 * Cancel a confirmed registration and release its capacity slot atomically.
	 *
	 * @param int $registration_id Registration ID.
	 * @return true|WP_Error
	 */
	public static function cancel_registration( $registration_id ) {
		global $wpdb;
		$regs            = Penalis_Event_Schema::registrations_table();
		$editions        = Penalis_Event_Schema::editions_table();
		$registration_id = (int) $registration_id;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$edition_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT edition_id FROM {$regs} WHERE id = %d", $registration_id ) );
		if ( $edition_id <= 0 ) {
			return new WP_Error( 'not_found', 'Data peserta tidak ditemukan.' );
		}

		$lock_name = 'penalis_event_reg_' . $edition_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$acquired = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );
		if ( 1 !== $acquired ) {
			return new WP_Error( 'busy', 'Pendaftaran sedang padat. Coba batalkan kembali dalam beberapa detik.', array( 'status' => 503 ) );
		}

		$transaction = false;
		$error       = new WP_Error( 'db_error', 'Gagal membatalkan pendaftaran. Silakan coba lagi.', array( 'status' => 500 ) );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$transaction = false !== $wpdb->query( 'START TRANSACTION' );
			if ( ! $transaction ) {
				return $error;
			}

			// Lock the edition before touching a participant, as in registration.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$locked_edition = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$editions} WHERE id = %d FOR UPDATE", $edition_id ) );
			if ( (int) $locked_edition !== $edition_id ) {
				return $error;
			}

			$now = gmdate( 'Y-m-d H:i:s' );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Transactional InnoDB update and active count query with Schema helper table names.
			$cancelled = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$regs} SET status = %s, updated_at = %s
					WHERE id = %d AND edition_id = %d AND status IN ('confirmed', 'checked_in')",
					Penalis_Event_Policy::REG_CANCELLED,
					$now,
					$registration_id,
					$edition_id
				)
			);
			if ( false === $cancelled ) {
				return $error;
			}
			if ( 0 === $cancelled ) {
				return new WP_Error( 'already_cancelled', 'Registrasi ini sudah dibatalkan.' );
			}

			$active_count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$regs} WHERE edition_id = %d AND status IN ('confirmed', 'checked_in')",
					$edition_id
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( null === $active_count ) {
				return $error;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$editions,
				array(
					'registration_count' => (int) $active_count,
					'updated_at'         => $now,
				),
				array( 'id' => $edition_id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			// An already-correct count can produce zero affected rows.
			if ( false === $updated ) {
				return $error;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				return $error;
			}
			$transaction = false;
			return true;
		} catch ( Exception $e ) {
			return $error;
		} finally {
			if ( $transaction ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( 'ROLLBACK' );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
	}

	/**
	 * Query participant registrations for an edition (for wp-admin table & CSV export).
	 *
	 * @param int                 $edition_id Edition ID.
	 * @param array<string,mixed> $filters    Optional `search`, `status`, `category`.
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_registrations( $edition_id, array $filters = array() ) {
		global $wpdb;
		$regs   = Penalis_Event_Schema::registrations_table();
		$where  = array( 'edition_id = %d' );
		$params = array( (int) $edition_id );

		$status = isset( $filters['status'] ) ? sanitize_key( (string) $filters['status'] ) : '';
		if ( '' !== $status && in_array( $status, array( 'confirmed', 'checked_in', 'cancelled' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		} else {
			$where[] = "status <> 'duplicate'";
		}

		$category = isset( $filters['category'] ) ? trim( sanitize_text_field( (string) $filters['category'] ) ) : '';
		if ( '' !== $category ) {
			$where[]  = 'attendance_category = %s';
			$params[] = $category;
		}

		$search = isset( $filters['search'] ) ? trim( sanitize_text_field( (string) $filters['search'] ) ) : '';
		if ( '' !== $search ) {
			$like       = '%' . $wpdb->esc_like( $search ) . '%';
			$norm_phone = Penalis_Event_Policy::normalize_phone( $search );
			$phone_like = '' !== $norm_phone ? '%' . $wpdb->esc_like( $norm_phone ) . '%' : $like;
			$where[]    = '(name LIKE %s OR instagram LIKE %s OR phone LIKE %s OR normalized_phone LIKE %s OR ticket_code LIKE %s)';
			$params[]   = $like;
			$params[]   = $like;
			$params[]   = $like;
			$params[]   = $phone_like;
			$params[]   = $like;
		}

		$sql = "SELECT * FROM {$regs} WHERE " . implode( ' AND ', $where ) . ' ORDER BY registered_at DESC, id DESC';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Compute live stats for an edition (capacity, registered, checked_in, available).
	 *
	 * @param array<string,mixed> $edition Hydrated edition row.
	 * @return array{capacity:int,registered:int,checked_in:int,available:int,cancelled:int}
	 */
	public static function edition_stats( array $edition ) {
		global $wpdb;
		$regs       = Penalis_Event_Schema::registrations_table();
		$edition_id = (int) $edition['id'];

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live edition count aggregation using Schema helper table name.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS cnt FROM {$regs} WHERE edition_id = %d GROUP BY status",
				$edition_id
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$by_status = array();
		foreach ( (array) $rows as $row ) {
			$by_status[ (string) $row['status'] ] = (int) $row['cnt'];
		}

		$confirmed  = (int) ( $by_status['confirmed'] ?? 0 );
		$checked_in = (int) ( $by_status['checked_in'] ?? 0 );
		$cancelled  = (int) ( $by_status['cancelled'] ?? 0 );
		$registered = $confirmed + $checked_in;
		$capacity   = (int) $edition['capacity'];

		return array(
			'capacity'   => $capacity,
			'registered' => $registered,
			'checked_in' => $checked_in,
			'available'  => max( 0, $capacity - $registered ),
			'cancelled'  => $cancelled,
		);
	}

	/**
	 * Hydrate JSON fields and integer types on an edition row.
	 *
	 * @param array<string,mixed> $row Raw DB row.
	 * @return array<string,mixed>
	 */
	private static function hydrate_edition( array $row ) {
		$row['id']                     = (int) $row['id'];
		$row['series_id']              = (int) $row['series_id'];
		$row['capacity']               = max( 1, (int) $row['capacity'] );
		$row['registration_count']     = max( 0, (int) $row['registration_count'] );
		$row['status']                 = Penalis_Event_Policy::normalize_manual_status( (string) ( $row['status'] ?? Penalis_Event_Policy::STATUS_DRAFT ) );
		$row['attendance_categories']  = Penalis_Event_Policy::parse_categories( $row['attendance_categories'] ?? '' );
		$row['thumbnail_id']           = max( 0, (int) ( $row['thumbnail_id'] ?? 0 ) );
		$row['invitation_template_id'] = max( 0, (int) ( $row['invitation_template_id'] ?? 0 ) );
		$row['invitation_config']      = Penalis_Event_Policy::sanitize_invitation_config( $row['invitation_config'] ?? null );
		$row['effective_status']       = Penalis_Event_Policy::effective_status( $row );

		return $row;
	}

	/**
	 * Friendly Indonesian explanation when an edition is not open for registration.
	 *
	 * @param string              $status  Effective edition status.
	 * @param array<string,mixed> $edition Optional edition row for schedule-aware messaging.
	 * @return string
	 */
	private static function closed_status_message( $status, array $edition = array() ) {
		if ( Penalis_Event_Policy::STATUS_SCHEDULED === $status ) {
			$open_label = Penalis_Event_Policy::format_wib_datetime( $edition['registration_open_at'] ?? null );
			if ( '' !== $open_label ) {
				return sprintf( 'Pendaftaran belum dibuka. Akan dibuka pada %s.', $open_label );
			}
			return 'Pendaftaran untuk acara ini belum dibuka.';
		}

		if ( Penalis_Event_Policy::STATUS_CLOSED === $status && ! empty( $edition ) && Penalis_Event_Policy::is_closed_by_deadline( $edition ) ) {
			return 'Waktu pendaftaran untuk acara ini telah berakhir.';
		}

		$messages = array(
			Penalis_Event_Policy::STATUS_FULL        => 'Maaf, kuota peserta untuk acara ini sudah penuh.',
			Penalis_Event_Policy::STATUS_CLOSED      => 'Pendaftaran untuk acara ini sedang ditutup.',
			Penalis_Event_Policy::STATUS_COMING_SOON => 'Acara ini masih Coming Soon. Pendaftaran belum dibuka.',
			Penalis_Event_Policy::STATUS_UPCOMING    => 'Acara ini masih Coming Soon. Pendaftaran belum dibuka.',
			Penalis_Event_Policy::STATUS_FINISHED    => 'Acara ini sudah selesai dilaksanakan.',
			Penalis_Event_Policy::STATUS_CANCELLED   => 'Acara ini telah dibatalkan.',
		);

		return isset( $messages[ $status ] ) ? $messages[ $status ] : 'Pendaftaran tidak tersedia untuk acara ini.';
	}
}
