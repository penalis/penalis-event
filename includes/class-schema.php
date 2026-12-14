<?php
/**
 * Custom InnoDB database schema and activation lifecycle.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages the three Penalis Event tables and rewrite rule flushes.
 */
final class Penalis_Event_Schema {

	public const SCHEMA_VERSION        = '7';
	public const OPTION_SCHEMA_VERSION = 'penalis_event_schema_version';
	public const OPTION_SETTINGS       = 'penalis_event_settings';
	public const OPTION_REMOVE_DATA    = 'penalis_event_remove_data_on_uninstall';

	/**
	 * Return full table name for event series.
	 *
	 * @return string
	 */
	public static function series_table() {
		global $wpdb;
		return $wpdb->prefix . 'penalis_event_series';
	}

	/**
	 * Return full table name for event editions (Fragmen).
	 *
	 * @return string
	 */
	public static function editions_table() {
		global $wpdb;
		return $wpdb->prefix . 'penalis_event_editions';
	}

	/**
	 * Return full table name for participant registrations.
	 *
	 * @return string
	 */
	public static function registrations_table() {
		global $wpdb;
		return $wpdb->prefix . 'penalis_event_registrations';
	}

	/**
	 * Plugin activation hook: create tables and flush rewrite rules.
	 *
	 * @return void
	 */
	public static function activate() {
		self::install_tables();
		Penalis_Event_Frontend::register_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation hook: flush rewrite rules without deleting data.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Run idempotent schema upgrades when version changes.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( self::SCHEMA_VERSION === (string) get_option( self::OPTION_SCHEMA_VERSION, '' ) ) {
			return;
		}

		self::install_tables();
		add_action( 'init', 'flush_rewrite_rules', 99 );
	}

	/**
	 * Create or update the three InnoDB tables via `dbDelta()`.
	 *
	 * @return void
	 */
	public static function install_tables() {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset       = $wpdb->get_charset_collate();
		$series        = self::series_table();
		$editions      = self::editions_table();
		$registrations = self::registrations_table();

		$sql_series = "CREATE TABLE {$series} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(160) NOT NULL,
			slug varchar(160) NOT NULL,
			description text NULL,
			thumbnail_id bigint(20) unsigned NOT NULL DEFAULT 0,
			seo_title text NULL,
			meta_description text NULL,
			og_image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY sort_order (sort_order)
		) ENGINE=InnoDB {$charset};";

		$sql_editions = "CREATE TABLE {$editions} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			series_id bigint(20) unsigned NOT NULL,
			name varchar(160) NOT NULL,
			slug varchar(160) NOT NULL,
			description longtext NULL,
			event_date date NULL,
			start_time varchar(8) NULL,
			end_time varchar(8) NULL,
			venue varchar(255) NULL,
			capacity int(10) unsigned NOT NULL DEFAULT 50,
			registration_count int(10) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'draft',
			registration_open_at datetime NULL,
			registration_close_at datetime NULL,
			attendance_categories longtext NOT NULL,
			documentation_url varchar(500) NULL,
			review_url varchar(500) NULL,
			thumbnail_id bigint(20) unsigned NOT NULL DEFAULT 0,
			seo_title text NULL,
			meta_description text NULL,
			og_image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			invitation_template_id bigint(20) unsigned NOT NULL DEFAULT 0,
			invitation_config longtext NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY series_slug (series_id, slug),
			KEY series_id (series_id),
			KEY status (status),
			KEY event_date (event_date)
		) ENGINE=InnoDB {$charset};";

		$sql_registrations = "CREATE TABLE {$registrations} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			edition_id bigint(20) unsigned NOT NULL,
			ticket_code varchar(40) NOT NULL,
			ticket_token_hash char(64) NOT NULL,
			name varchar(160) NOT NULL,
			instagram varchar(120) NOT NULL,
			normalized_instagram varchar(60) NOT NULL,
			email varchar(190) NULL,
			phone varchar(40) NOT NULL,
			normalized_phone varchar(24) NOT NULL,
			attendance_category varchar(120) NOT NULL,
			notes text NULL,
			status varchar(20) NOT NULL DEFAULT 'confirmed',
			registered_at datetime NOT NULL,
			checked_in_at datetime NULL,
			checked_in_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY ticket_code (ticket_code),
			UNIQUE KEY ticket_token_hash (ticket_token_hash),
			KEY edition_status (edition_id, status),
			KEY edition_phone_status (edition_id, normalized_phone, status),
			KEY normalized_instagram (normalized_instagram)
		) ENGINE=InnoDB {$charset};";

		dbDelta( $sql_series );
		dbDelta( $sql_editions );
		dbDelta( $sql_registrations );

		// Normalize legacy manual statuses: `upcoming` -> `coming_soon`, `full` -> `open`
		// (`full` is now computed dynamically by `Penalis_Event_Policy::effective_status()`).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "UPDATE {$editions} SET status = 'coming_soon' WHERE status = 'upcoming'" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "UPDATE {$editions} SET status = 'open' WHERE status = 'full'" );

		update_option( self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, false );
	}

	/**
	 * Canonical default settings for Penalis Event.
	 *
	 * @return array<string,mixed>
	 */
	public static function default_settings() {
		return array(
			// 1. Umum & Brand
			'home_heading'            => 'Event Penalis',
			'home_seo_title'          => '',
			'home_meta_description'   => '',
			'home_og_image_id'        => 0,
			'home_description'        => 'Ruang temu luring untuk merayakan karya tulis, membedah gagasan, dan saling menyapa bersama para pegiat literasi Penalis. Pilih segmen acara di bawah untuk melihat jadwal fragmen dan mendaftar.',
			'instagram_url'           => 'https://www.instagram.com/penaliscom',
			'default_og_image_id'     => 0,
			'brand_logo_id'           => 0,
			'brand_icon_id'           => 0,
			// 2. Dukung Penalis
			'support_section_heading' => 'Dukung Penalis',
			'donation_enabled'        => true,
			'donation_on_ticket'      => true,
			'qris_attachment_id'      => 0,
			'donation_heading'        => 'Donasi Sesuka Hati',
			'donation_description'    => 'Acara ini gratis. Jika berkenan, kamu dapat mendukung kami dengan berdonasi sesuka hati melalui QRIS.',
			'donation_dialog_lead'    => "Terima kasih telah mendukung kegiatan Penalis.\nDukungan sesuka hati dapat dikirim melalui QRIS berikut.",
			'volunteer_enabled'       => false,
			'volunteer_heading'       => 'Gabung Jadi Volunteer',
			'volunteer_description'   => 'Ingin ikut merawat ruang temu Penalis di balik layar? Bergabunglah menjadi volunteer bersama tim kami.',
			'volunteer_button_label'  => 'Join Volunteer',
			'volunteer_url'           => '',
			// 3. Registrasi & Fragmen
			'show_email_field'        => true,
			'privacy_url'             => '/kebijakan-privasi/',
			'terms_url'               => '',
			'default_capacity'        => 50,
			'ticket_code_prefix'      => 'PEN',
			'default_categories'      => Penalis_Event_Policy::default_attendance_categories(),
			// 4. Keamanan & Data
			'register_rate_limit'     => 15,
			'register_rate_window'    => 10,
			'checkin_rate_limit'      => 120,
			'checkin_rate_window'     => 1,
			'trusted_proxies'         => '',
		);
	}

	/**
	 * Read plugin settings with normalized defaults and safety clamps.
	 *
	 * @return array<string,mixed>
	 */
	public static function settings() {
		$defaults = self::default_settings();
		$stored   = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}

		$merged                            = array_merge( $defaults, $stored );
		$merged['home_heading']            = '' !== trim( (string) $merged['home_heading'] ) ? trim( (string) $merged['home_heading'] ) : $defaults['home_heading'];
		$merged['home_description']        = trim( (string) $merged['home_description'] );
		$merged['instagram_url']           = array_key_exists( 'instagram_url', $stored )
			? Penalis_Event_Policy::sanitize_link_path_or_url( (string) $stored['instagram_url'], '' )
			: $defaults['instagram_url'];
		$merged['default_og_image_id']     = max( 0, (int) $merged['default_og_image_id'] );
		$merged['home_seo_title']          = sanitize_text_field( $merged['home_seo_title'] );
		$merged['home_meta_description']   = sanitize_text_field( $merged['home_meta_description'] );
		$merged['home_og_image_id']        = max( 0, (int) $merged['home_og_image_id'] );
		$merged['brand_logo_id']           = max( 0, (int) $merged['brand_logo_id'] );
		$merged['brand_icon_id']           = max( 0, (int) $merged['brand_icon_id'] );
		$merged['support_section_heading'] = '' !== trim( (string) $merged['support_section_heading'] ) ? trim( (string) $merged['support_section_heading'] ) : $defaults['support_section_heading'];
		$merged['donation_enabled']        = ! empty( $merged['donation_enabled'] );
		$merged['donation_on_ticket']      = array_key_exists( 'donation_on_ticket', $stored ) ? ! empty( $stored['donation_on_ticket'] ) : $merged['donation_enabled'];
		$merged['qris_attachment_id']      = max( 0, (int) $merged['qris_attachment_id'] );
		$merged['donation_heading']        = '' !== trim( (string) $merged['donation_heading'] ) ? trim( (string) $merged['donation_heading'] ) : $defaults['donation_heading'];
		$merged['donation_description']    = trim( (string) $merged['donation_description'] );
		$merged['donation_dialog_lead']    = '' !== trim( (string) $merged['donation_dialog_lead'] ) ? trim( (string) $merged['donation_dialog_lead'] ) : $defaults['donation_dialog_lead'];
		$merged['volunteer_enabled']       = ! empty( $merged['volunteer_enabled'] );
		$merged['volunteer_heading']       = '' !== trim( (string) $merged['volunteer_heading'] ) ? trim( (string) $merged['volunteer_heading'] ) : $defaults['volunteer_heading'];
		$merged['volunteer_description']   = trim( (string) $merged['volunteer_description'] );
		$merged['volunteer_button_label']  = '' !== trim( (string) $merged['volunteer_button_label'] ) ? trim( (string) $merged['volunteer_button_label'] ) : $defaults['volunteer_button_label'];
		$merged['volunteer_url']           = trim( (string) $merged['volunteer_url'] );
		$merged['show_email_field']        = array_key_exists( 'show_email_field', $stored ) ? ! empty( $stored['show_email_field'] ) : true;
		$merged['privacy_url']             = Penalis_Event_Policy::sanitize_link_path_or_url( (string) $merged['privacy_url'], $defaults['privacy_url'] );
		$merged['terms_url']               = Penalis_Event_Policy::sanitize_link_path_or_url( (string) $merged['terms_url'], '' );
		$merged['default_capacity']        = max( 1, min( 5000, (int) $merged['default_capacity'] ) );
		$merged['ticket_code_prefix']      = Penalis_Event_Policy::normalize_ticket_prefix( (string) $merged['ticket_code_prefix'] );
		$merged['register_rate_limit']     = max( 1, min( 500, (int) $merged['register_rate_limit'] ) );
		$merged['register_rate_window']    = max( 1, min( 1440, (int) $merged['register_rate_window'] ) );
		$merged['checkin_rate_limit']      = max( 10, min( 2000, (int) $merged['checkin_rate_limit'] ) );
		$merged['checkin_rate_window']     = max( 1, min( 60, (int) $merged['checkin_rate_window'] ) );
		$merged['trusted_proxies']         = Penalis_Event_Policy::sanitize_trusted_proxies( (string) $merged['trusted_proxies'] );

		if ( empty( $merged['default_categories'] ) || ! is_array( $merged['default_categories'] ) ) {
			$merged['default_categories'] = $defaults['default_categories'];
		}

		return $merged;
	}

	/**
	 * Resolve QRIS image URL (Media Library override or bundled asset).
	 *
	 * @return string
	 */
	public static function qris_image_url() {
		$settings = self::settings();
		$id       = (int) $settings['qris_attachment_id'];

		if ( $id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = wp_get_attachment_image_url( $id, 'large' );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return PENALIS_EVENT_URL . 'assets/images/qris-penalis.webp';
	}

	/**
	 * Resolve brand wordmark logo URL for E-Ticket and Share Cards.
	 *
	 * @return string
	 */
	public static function brand_logo_url() {
		$settings = self::settings();
		$id       = (int) $settings['brand_logo_id'];

		if ( $id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return PENALIS_EVENT_URL . 'assets/images/logo.png';
	}

	/**
	 * Resolve brand watermark icon URL for Share Cards.
	 *
	 * @return string
	 */
	public static function brand_icon_url() {
		$settings = self::settings();
		$id       = (int) $settings['brand_icon_id'];

		if ( $id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return PENALIS_EVENT_URL . 'assets/images/icon.png';
	}

	/**
	 * Resolve default Open Graph share image URL for `/event/` pages.
	 *
	 * @return string Empty string when not configured.
	 */
	public static function default_og_image_url() {
		$settings = self::settings();
		$id       = (int) $settings['default_og_image_id'];

		if ( $id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$url = wp_get_attachment_image_url( $id, 'large' );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return '';
	}

	/**
	 * Resolve a page-specific Open Graph image, allowing fallback when it is unavailable.
	 *
	 * @param int $id Attachment ID.
	 * @return string
	 */
	public static function og_image_url( int $id ): string {
		return $id > 0 && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
	}
}
