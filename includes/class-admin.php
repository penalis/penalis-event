<?php
/**
 * WordPress Admin management console coordinator for Penalis Event.
 *
 * Menu structure:
 * - Penalis Event (Semua Event + Fragmen detail/peserta + form)
 * - Segmen Event
 * - Scanner Check-in
 * - Pengaturan (administrators only)
 *
 * Domain screens and handlers live in focused submodules autoloaded via
 * `Penalis_Event_Admin_*`:
 * - `Penalis_Event_Admin_Widget` (`includes/class-admin-widget.php`)
 * - `Penalis_Event_Admin_Editions` (`includes/class-admin-editions.php`)
 * - `Penalis_Event_Admin_Series` (`includes/class-admin-series.php`)
 * - `Penalis_Event_Admin_Settings` (`includes/class-admin-settings.php`)
 * - `Penalis_Event_Admin_Actions` (`includes/class-admin-actions.php`)
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates hooks, menus, assets, shared SEO/notice helpers, and public facade
 * callbacks for all `wp-admin` screens in Penalis Event.
 */
final class Penalis_Event_Admin {

	public const MENU_SLUG     = 'penalis-event';
	public const SERIES_SLUG   = 'penalis-event-series';
	public const SCANNER_SLUG  = 'penalis-event-scanner';
	public const SETTINGS_SLUG = 'penalis-event-settings';

	/**
	 * Register WordPress admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		add_action( 'admin_post_penalis_event_save_series', array( __CLASS__, 'handle_save_series' ) );
		add_action( 'admin_post_penalis_event_save_edition', array( __CLASS__, 'handle_save_edition' ) );
		add_action( 'admin_post_penalis_event_set_status', array( __CLASS__, 'handle_set_status' ) );
		add_action( 'admin_post_penalis_event_manual_checkin', array( __CLASS__, 'handle_manual_checkin' ) );
		add_action( 'admin_post_penalis_event_cancel_registration', array( __CLASS__, 'handle_cancel_registration' ) );
		add_action( 'admin_post_penalis_event_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'admin_post_penalis_event_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_penalis_event_reset_security_settings', array( __CLASS__, 'handle_reset_security_settings' ) );
	}

	/**
	 * Register top-level menu and submenus.
	 *
	 * @return void
	 */
	public static function register_menus() {
		add_menu_page(
			'Penalis Event',
			'Penalis Event',
			'edit_others_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_events_page' ),
			'dashicons-calendar-alt',
			27
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Semua Event — Penalis Event',
			'Semua Event',
			'edit_others_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_events_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Segmen Event — Penalis Event',
			'Segmen Event',
			'edit_others_posts',
			self::SERIES_SLUG,
			array( __CLASS__, 'render_series_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Scanner Check-in — Penalis Event',
			'Scanner Check-in',
			'edit_others_posts',
			self::SCANNER_SLUG,
			array( __CLASS__, 'render_scanner_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Pengaturan — Penalis Event',
			'Pengaturan',
			'manage_options',
			self::SETTINGS_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on Penalis Event pages.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'index.php' === $hook && current_user_can( 'edit_others_posts' ) && function_exists( 'wp_add_inline_style' ) ) {
			wp_add_inline_style( 'dashboard', Penalis_Event_Admin_Widget::dashboard_widget_css() );
			return;
		}

		if ( false === strpos( (string) $hook, 'penalis-event' ) ) {
			return;
		}

		$css_path = PENALIS_EVENT_DIR . 'assets/css/admin.css';
		wp_enqueue_style(
			'penalis-event-admin',
			PENALIS_EVENT_URL . 'assets/css/admin.css',
			array(),
			is_readable( $css_path ) ? (string) filemtime( $css_path ) : PENALIS_EVENT_VERSION
		);

		if (
			false !== strpos( (string) $hook, self::SETTINGS_SLUG )
			|| false !== strpos( (string) $hook, self::MENU_SLUG )
			|| false !== strpos( (string) $hook, self::SERIES_SLUG )
		) {
			wp_enqueue_media();
		}

		$js_path = PENALIS_EVENT_DIR . 'assets/js/admin.js';
		wp_enqueue_script(
			'penalis-event-admin',
			PENALIS_EVENT_URL . 'assets/js/admin.js',
			array(),
			is_readable( $js_path ) ? (string) filemtime( $js_path ) : PENALIS_EVENT_VERSION,
			true
		);
	}

	/**
	 * Register the Penalis Event overview widget on the main WP Dashboard.
	 *
	 * @return void
	 */
	public static function register_dashboard_widget() {
		Penalis_Event_Admin_Widget::register();
	}

	/**
	 * Render the Penalis Event overview widget on `/wp-admin/index.php`.
	 *
	 * @return void
	 */
	public static function render_dashboard_widget() {
		Penalis_Event_Admin_Widget::render();
	}

	/**
	 * Router for `penalis-event` main page (list, edition form, or edition detail).
	 *
	 * @return void
	 */
	public static function render_events_page() {
		Penalis_Event_Admin_Editions::render_events_page();
	}

	/**
	 * Render Series Management screen (`penalis-event-series`).
	 *
	 * @return void
	 */
	public static function render_series_page() {
		Penalis_Event_Admin_Series::render_series_page();
	}

	/**
	 * Render Scanner Check-in launcher screen (`penalis-event-scanner`).
	 *
	 * @return void
	 */
	public static function render_scanner_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		$checkin_url = Penalis_Event_Frontend::checkin_url();
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Scanner Check-in</h1>
					<p class="pe-admin-subtitle">Gunakan ponsel atau laptop panitia yang sudah login di WordPress untuk memindai QR Code tiket peserta di lokasi.</p>
				</div>
			</div>

			<div class="pe-admin-card" style="max-width: 680px;">
				<h2>Buka Halaman Scanner di Browser</h2>
				<p>Halaman scanner check-in hanya dapat diakses oleh akun <strong>Editor</strong> atau <strong>Administrator</strong> Penalis yang sedang login. Pastikan akses kamera diizinkan oleh browser (dan situs berjalan di HTTPS saat produksi).</p>
				<p>
					<code><?php echo esc_html( $checkin_url ); ?></code>
				</p>
				<p style="margin-top: 1.25rem;">
					<a class="button button-primary button-hero" href="<?php echo esc_url( $checkin_url ); ?>" target="_blank" rel="noopener noreferrer">Buka Scanner Check-in</a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings tabs registry divided into primary and system/sensitive groups.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function settings_tabs() {
		return Penalis_Event_Admin_Settings::settings_tabs();
	}

	/**
	 * Render Settings screen (`penalis-event-settings`, administrators only)
	 * using Layout A (2-column vertical sidebar).
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		Penalis_Event_Admin_Settings::render_settings_page();
	}

	/**
	 * Render optional metadata fields shared by all public page editors.
	 *
	 * @param string              $route  Route identifier (`home`, `series`, `edition`).
	 * @param array<string,mixed> $fields Stored record/settings fields.
	 * @return void
	 */
	public static function render_seo_fields( string $route, array $fields ): void {
		$prefix    = 'home' === $route ? 'home_' : '';
		$automatic = Penalis_Event_Frontend::automatic_seo_text( $route, $fields );
		$title_key = $prefix . 'seo_title';
		$desc_key  = $prefix . 'meta_description';
		$image_key = $prefix . 'og_image_id';
		$image_id  = (int) ( $fields[ $image_key ] ?? 0 );
		$image_url = Penalis_Event_Schema::og_image_url( $image_id );
		?>
		<p class="description">Opsional. Judul dan deskripsi otomatis muncul di kolom kosong berdasarkan data halaman yang tersimpan.</p>
		<div class="pe-stack-form">
			<div class="pe-admin-field">
				<label for="pe-<?php echo esc_attr( $title_key ); ?>">Judul SEO</label>
				<input type="text" id="pe-<?php echo esc_attr( $title_key ); ?>" name="<?php echo esc_attr( $title_key ); ?>" class="widefat" value="<?php echo esc_attr( (string) ( $fields[ $title_key ] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $automatic['page_title'] ); ?>">
			</div>
			<div class="pe-admin-field">
				<label for="pe-<?php echo esc_attr( $desc_key ); ?>">Meta Description</label>
				<textarea id="pe-<?php echo esc_attr( $desc_key ); ?>" name="<?php echo esc_attr( $desc_key ); ?>" rows="3" class="widefat" placeholder="<?php echo esc_attr( $automatic['description'] ); ?>"><?php echo esc_textarea( (string) ( $fields[ $desc_key ] ?? '' ) ); ?></textarea>
			</div>
			<div class="pe-admin-field" role="group" aria-labelledby="pe-<?php echo esc_attr( $image_key ); ?>">
				<span id="pe-<?php echo esc_attr( $image_key ); ?>">Gambar OG</span>
				<div class="pe-media-picker" data-pe-media-picker data-picker-title="Pilih Gambar OG" data-picker-mode="clearable">
					<input type="hidden" name="<?php echo esc_attr( $image_key ); ?>" value="<?php echo esc_attr( (string) $image_id ); ?>" data-pe-media-input>
					<div class="pe-media-preview pe-media-preview--wide" data-pe-media-preview-wrap <?php echo '' === $image_url ? 'hidden' : ''; ?>>
						<img 
						<?php
						if ( '' !== $image_url ) :
							?>
							src="<?php echo esc_url( $image_url ); ?>"<?php endif; ?> alt="Pratinjau gambar OG" data-pe-media-img>
					</div>
					<div class="pe-row-actions">
						<button type="button" class="button" data-pe-media-pick><?php echo '' !== $image_url ? 'Ganti Gambar' : 'Pilih dari Media Library'; ?></button>
						<button type="button" class="button button-link-delete" data-pe-media-clear <?php echo '' === $image_url ? 'hidden' : ''; ?>>Hapus Gambar</button>
					</div>
				</div>
				<p class="description">Ditampilkan saat tautan halaman dibagikan. Ukuran yang disarankan 1200&times;630 px.</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Read SEO fields after the caller has checked the form nonce.
	 *
	 * @param string $prefix Optional POST field prefix (`home_` or empty).
	 * @return array<string,mixed>
	 */
	public static function posted_seo_fields( string $prefix = '' ): array {
		$fields = array();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by calling admin_post handler.
		foreach ( array( 'seo_title', 'meta_description' ) as $name ) {
			$key = $prefix . $name;
			if ( isset( $_POST[ $key ] ) ) {
				$fields[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}

		$image_key = $prefix . 'og_image_id';
		if ( isset( $_POST[ $image_key ] ) && is_scalar( $_POST[ $image_key ] ) ) {
			$fields[ $image_key ] = absint( $_POST[ $image_key ] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return $fields;
	}

	/**
	 * Save event series.
	 *
	 * @return void
	 */
	public static function handle_save_series() {
		Penalis_Event_Admin_Actions::handle_save_series();
	}

	/**
	 * Save event edition.
	 *
	 * @return void
	 */
	public static function handle_save_edition() {
		Penalis_Event_Admin_Actions::handle_save_edition();
	}

	/**
	 * Quick-change edition lifecycle status.
	 *
	 * @return void
	 */
	public static function handle_set_status() {
		Penalis_Event_Admin_Actions::handle_set_status();
	}

	/**
	 * Manual participant check-in from wp-admin table.
	 *
	 * @return void
	 */
	public static function handle_manual_checkin() {
		Penalis_Event_Admin_Actions::handle_manual_checkin();
	}

	/**
	 * Cancel a registration and free up a seat.
	 *
	 * @return void
	 */
	public static function handle_cancel_registration() {
		Penalis_Event_Admin_Actions::handle_cancel_registration();
	}

	/**
	 * Export participant list for an edition as UTF-8 CSV with formula neutralization.
	 *
	 * @return void
	 */
	public static function handle_export_csv() {
		Penalis_Event_Admin_Actions::handle_export_csv();
	}

	/**
	 * Save plugin settings for the active tab (administrators only).
	 *
	 * @return void
	 */
	public static function handle_save_settings() {
		Penalis_Event_Admin_Settings::handle_save_settings();
	}

	/**
	 * Reset rate-limit and trusted-proxy settings to canonical defaults.
	 *
	 * @return void
	 */
	public static function handle_reset_security_settings() {
		Penalis_Event_Admin_Settings::handle_reset_security_settings();
	}

	/**
	 * Render admin success/error notice banners from query parameters.
	 *
	 * @return void
	 */
	public static function render_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['pe_error'] ) ? sanitize_text_field( wp_unslash( $_GET['pe_error'] ) ) : '';
		if ( '' !== $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = isset( $_GET['pe_notice'] ) ? sanitize_key( wp_unslash( $_GET['pe_notice'] ) ) : '';
		$map    = array(
			'series_saved'   => 'Segmen event berhasil disimpan.',
			'edition_saved'  => 'Fragmen event berhasil disimpan.',
			'status_updated' => 'Status acara berhasil diperbarui.',
			'checked_in'     => 'Peserta berhasil ditandai hadir (check-in).',
			'cancelled'      => 'Registrasi peserta telah dibatalkan dan kuota diperbarui.',
			'settings_saved' => 'Pengaturan Penalis Event berhasil disimpan.',
			'security_reset' => 'Batas percobaan dan daftar proxy berhasil dikembalikan ke default.',
		);

		if ( '' !== $notice && isset( $map[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $map[ $notice ] ) . '</p></div>';
		}
	}
}
