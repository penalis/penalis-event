<?php
/**
 * WordPress Admin management console for Penalis Event.
 *
 * Menu structure:
 * - Penalis Event (Semua Event + Fragmen detail/peserta + form)
 * - Seri Event
 * - Scanner Check-in
 * - Pengaturan (administrators only)
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and handles all `wp-admin` screens for Penalis Event.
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
			wp_add_inline_style( 'dashboard', self::dashboard_widget_css() );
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
		if ( ! current_user_can( 'edit_others_posts' ) || ! function_exists( 'wp_add_dashboard_widget' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'penalis_event_overview_widget',
			'Penalis Event — Agenda & Peserta',
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	/**
	 * Scoped CSS for the Penalis Event WP Dashboard widget.
	 *
	 * @return string
	 */
	private static function dashboard_widget_css() {
		return '.pe-dw-card{padding:12px;border:1px solid #dcdcde;border-radius:6px;background:#f6f7f7;margin-bottom:10px;}' .
			'.pe-dw-card:last-of-type{margin-bottom:0;}' .
			'.pe-dw-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:4px;}' .
			'.pe-dw-title{font-weight:600;font-size:13px;color:#1d2327;text-decoration:none;}' .
			'.pe-dw-title:hover{color:#7c3aed;}' .
			'.pe-dw-badge{flex-shrink:0;font-size:11px;font-weight:600;padding:2px 8px;border-radius:99px;}' .
			'.pe-dw-badge--open{background:#dcfce7;color:#166534;}' .
			'.pe-dw-badge--upcoming{background:#ede9fe;color:#5b21b6;}' .
			'.pe-dw-meta{margin:0 0 10px;font-size:12px;color:#646970;}' .
			'.pe-dw-bar{height:6px;border-radius:99px;background:#e2e4e7;overflow:hidden;margin-bottom:6px;}' .
			'.pe-dw-bar__fill{height:100%;border-radius:99px;background:#7c3aed;}' .
			'.pe-dw-stats{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:#50575e;}' .
			'.pe-dw-empty{margin:0 0 10px;padding:12px;border-radius:6px;border:1px dashed #c3c4c7;background:#f6f7f7;font-size:12.5px;color:#50575e;}' .
			'.pe-dw-foot{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;padding-top:10px;border-top:1px solid #f0f0f1;font-size:12px;}' .
			'.pe-dw-foot a{text-decoration:none;font-weight:500;}';
	}

	/**
	 * Render the Penalis Event overview widget on `/wp-admin/index.php`.
	 *
	 * @return void
	 */
	public static function render_dashboard_widget() {
		$all_editions = Penalis_Event_Repository::list_editions();
		$open         = array();
		$upcoming     = array();

		foreach ( $all_editions as $ed ) {
			$eff = (string) ( $ed['effective_status'] ?? $ed['status'] );
			if ( Penalis_Event_Policy::STATUS_OPEN === $eff ) {
				$open[] = $ed;
			} elseif ( Penalis_Event_Policy::STATUS_UPCOMING === $eff ) {
				$upcoming[] = $ed;
			}
		}

		$featured = array_slice( array_merge( $open, $upcoming ), 0, 2 );
		?>
		<?php if ( empty( $featured ) ) : ?>
			<div class="pe-dw-empty">
				<p style="margin:0 0 8px;">Belum ada event yang sedang dibuka atau akan datang saat ini (total <?php echo esc_html( number_format_i18n( count( $all_editions ) ) ); ?> fragmen tercatat).</p>
				<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Baru</a>
			</div>
		<?php else : ?>
			<?php foreach ( $featured as $edition ) : ?>
				<?php
				$eff        = (string) ( $edition['effective_status'] ?? $edition['status'] );
				$stats      = Penalis_Event_Repository::edition_stats( $edition );
				$pct        = $stats['capacity'] > 0 ? min( 100, (int) round( ( $stats['registered'] / $stats['capacity'] ) * 100 ) ) : 0;
				$detail_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] );
				$title      = trim( (string) ( $edition['series_name'] ?? '' ) . ' — ' . (string) ( $edition['name'] ?? '' ), " —" );
				$meta_parts = array_filter(
					array(
						! empty( $edition['event_date'] ) ? wp_date( 'j M Y', strtotime( (string) $edition['event_date'] ) ) : '',
						trim( (string) ( $edition['venue'] ?? '' ) ),
					)
				);
				$badge_cls  = Penalis_Event_Policy::STATUS_OPEN === $eff ? 'pe-dw-badge--open' : 'pe-dw-badge--upcoming';
				?>
				<div class="pe-dw-card">
					<div class="pe-dw-top">
						<a class="pe-dw-title" href="<?php echo esc_url( $detail_url ); ?>"><?php echo esc_html( $title ); ?></a>
						<span class="pe-dw-badge <?php echo esc_attr( $badge_cls ); ?>">
							<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $eff ) ); ?>
						</span>
					</div>
					<?php if ( ! empty( $meta_parts ) ) : ?>
						<p class="pe-dw-meta"><?php echo esc_html( implode( ' · ', $meta_parts ) ); ?></p>
					<?php endif; ?>
					<div class="pe-dw-bar" aria-hidden="true">
						<div class="pe-dw-bar__fill" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div>
					</div>
					<div class="pe-dw-stats">
						<span>
							<strong><?php echo esc_html( number_format_i18n( $stats['registered'] ) ); ?></strong> / <?php echo esc_html( number_format_i18n( $stats['capacity'] ) ); ?> terdaftar
							<?php if ( $stats['checked_in'] > 0 ) : ?>
								&middot; <?php echo esc_html( number_format_i18n( $stats['checked_in'] ) ); ?> hadir
							<?php endif; ?>
						</span>
						<a class="button button-small" href="<?php echo esc_url( $detail_url ); ?>">Kelola</a>
					</div>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="pe-dw-foot">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">Semua Event</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Segmen Event</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SCANNER_SLUG ) ); ?>">Scanner Check-in &rarr;</a>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Admin Page Renderers
	// -------------------------------------------------------------------------

	/**
	 * Router for `penalis-event` main page (list, edition form, or edition detail).
	 *
	 * @return void
	 */
	public static function render_events_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'list';

		if ( 'edition-form' === $view ) {
			self::render_edition_form();
			return;
		}

		if ( 'edition' === $view ) {
			self::render_edition_detail();
			return;
		}

		self::render_editions_list();
	}

	/**
	 * Render overview & list of all event editions.
	 *
	 * @return void
	 */
	private static function render_editions_list() {
		$series_list = Penalis_Event_Repository::list_series();
		$editions    = Penalis_Event_Repository::list_editions();

		$open_count = 0;
		$total_regs = 0;
		foreach ( $editions as $ed ) {
			if ( Penalis_Event_Policy::STATUS_OPEN === (string) ( $ed['effective_status'] ?? $ed['status'] ) ) {
				++$open_count;
			}
			$total_regs += (int) $ed['registration_count'];
		}
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Penalis Event</h1>
					<p class="pe-admin-subtitle">Kelola segmen acara luring, fragmen, kuota pendaftaran, tiket QR, dan kehadiran peserta langsung dari WordPress.</p>
				</div>
				<div class="pe-admin-actions">
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>" target="_blank" rel="noopener noreferrer">Lihat Halaman Publik</a>
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>" target="_blank" rel="noopener noreferrer">Buka Scanner Check-in</a>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Baru</a>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-stat-grid">
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Segmen Event</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) count( $series_list ) ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Total Fragmen</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) count( $editions ) ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Sedang Dibuka</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $open_count ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Total Peserta Terdaftar</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $total_regs ); ?></strong>
				</div>
			</div>

			<?php if ( empty( $series_list ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<h2>Mulai dengan Membuat Segmen Event</h2>
					<p>Segmen Event adalah nama acara rutin Penalis seperti <em>Hari Raya Tulisan</em>, <em>Bahas Karya</em>, atau <em>Tahoe Isi</em>. Setelah membuat segmen, kamu dapat menambahkan Fragmen di dalamnya.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Buat Segmen Event Pertama</a>
				</div>
			<?php elseif ( empty( $editions ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<h2>Belum Ada Fragmen Event</h2>
					<p>Segmen event sudah siap. Buat Fragmen pertama agar formulir pendaftaran publik mulai tersedia.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Pertama</a>
				</div>
			<?php else : ?>
				<div class="pe-admin-card pe-admin-card--flush">
					<table class="wp-list-table widefat fixed striped pe-admin-table">
						<thead>
							<tr>
								<th style="width: 28%;">Acara / Fragmen</th>
								<th style="width: 24%;">Jadwal &amp; Lokasi</th>
								<th style="width: 16%;">Kuota</th>
								<th style="width: 14%;">Status</th>
								<th style="width: 18%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $editions as $edition ) : ?>
								<?php
								$detail_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] );
								$edit_url   = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form&id=' . (int) $edition['id'] );
								$public_url = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
								$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
								$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
								$cap        = max( 1, (int) $edition['capacity'] );
								$reg        = (int) $edition['registration_count'];
								$pct        = min( 100, (int) round( ( $reg / $cap ) * 100 ) );
								?>
								<tr>
									<td>
										<span class="pe-admin-series-tag"><?php echo esc_html( (string) $edition['series_name'] ); ?></span>
										<strong><a href="<?php echo esc_url( $detail_url ); ?>"><?php echo esc_html( (string) $edition['name'] ); ?></a></strong>
										<div class="pe-admin-slug">/event/<?php echo esc_html( (string) $edition['series_slug'] . '/' . (string) $edition['slug'] ); ?>/</div>
									</td>
									<td>
										<div><?php echo '' !== $date_label ? esc_html( $date_label ) : '<span class="pe-admin-muted">Tanggal belum diatur</span>'; ?></div>
										<?php if ( '' !== $time_label ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( $time_label ); ?></div>
										<?php endif; ?>
										<?php if ( ! empty( $edition['venue'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( (string) $edition['venue'] ); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<strong><?php echo esc_html( $reg . ' / ' . $cap ); ?></strong>
										<div class="pe-admin-bar"><span style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></span></div>
									</td>
									<td>
										<?php $eff_status = (string) ( $edition['effective_status'] ?? $edition['status'] ); ?>
										<span class="pe-pill pe-pill--<?php echo esc_attr( $eff_status ); ?>">
											<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $eff_status ) ); ?>
										</span>
									</td>
									<td>
										<div class="pe-row-actions">
											<a class="button button-small button-primary" href="<?php echo esc_url( $detail_url ); ?>">Peserta</a>
											<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>">Edit</a>
											<a class="button button-small" href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer">Publik</a>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Create / Edit Edition form.
	 *
	 * @return void
	 */
	private static function render_edition_form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id          = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$edition     = $id > 0 ? Penalis_Event_Repository::get_edition( $id ) : null;
		$series_list = Penalis_Event_Repository::list_series();
		$settings    = Penalis_Event_Schema::settings();

		$default_cats = $edition
			? (array) $edition['attendance_categories']
			: (array) $settings['default_categories'];

		$ed_thumb_id  = (int) ( $edition['thumbnail_id'] ?? 0 );
		$ed_thumb_url = ( $ed_thumb_id > 0 && wp_attachment_is_image( $ed_thumb_id ) )
			? (string) wp_get_attachment_image_url( $ed_thumb_id, 'medium' )
			: '';
		if ( '' === $ed_thumb_url ) {
			$ed_thumb_id = 0;
		}

		$inv_tpl_id  = (int) ( $edition['invitation_template_id'] ?? 0 );
		$inv_tpl_url = ( $inv_tpl_id > 0 && wp_attachment_is_image( $inv_tpl_id ) )
			? (string) wp_get_attachment_image_url( $inv_tpl_id, 'full' )
			: '';
		if ( '' === $inv_tpl_url ) {
			$inv_tpl_id = 0;
		}
		$inv_cfg = isset( $edition['invitation_config'] ) && is_array( $edition['invitation_config'] )
			? $edition['invitation_config']
			: Penalis_Event_Policy::default_invitation_config();
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<p class="pe-admin-back"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">&larr; Kembali ke Semua Event</a></p>
					<h1><?php echo $edition ? 'Edit Fragmen Event' : 'Buat Fragmen Event Baru'; ?></h1>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<?php if ( empty( $series_list ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<p>Kamu perlu membuat minimal satu <strong>Segmen Event</strong> terlebih dahulu sebelum membuat Fragmen.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Buka Segmen Event</a>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-admin-card pe-admin-form">
					<input type="hidden" name="action" value="penalis_event_save_edition">
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) ( $edition['id'] ?? 0 ) ); ?>">
					<?php wp_nonce_field( 'penalis_event_save_edition' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pe-ed-series">Segmen Event *</label></th>
							<td>
								<select id="pe-ed-series" name="series_id" required class="regular-text">
									<?php foreach ( $series_list as $series ) : ?>
										<option value="<?php echo esc_attr( (string) $series['id'] ); ?>" <?php selected( (int) ( $edition['series_id'] ?? 0 ), (int) $series['id'] ); ?>>
											<?php echo esc_html( (string) $series['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-name">Nama Fragmen *</label></th>
							<td>
								<input id="pe-ed-name" name="name" type="text" required class="regular-text" value="<?php echo esc_attr( (string) ( $edition['name'] ?? '' ) ); ?>" placeholder="Contoh: Fragmen 2" data-pe-slug-source="#pe-ed-slug">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-slug">Slug URL *</label></th>
							<td>
								<input id="pe-ed-slug" name="slug" type="text" required class="regular-text" value="<?php echo esc_attr( (string) ( $edition['slug'] ?? '' ) ); ?>" placeholder="fragmen-2" <?php echo $edition ? 'data-pe-slug-locked="1"' : ''; ?>>
								<p class="description">Menjadi bagian URL: <code>/event/&lt;segmen&gt;/&lt;slug&gt;/</code></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-status">Status Acara</label></th>
							<td>
								<?php $selected_status = Penalis_Event_Policy::normalize_manual_status( (string) ( $edition['status'] ?? Penalis_Event_Policy::STATUS_DRAFT ) ); ?>
								<select id="pe-ed-status" name="status">
									<?php foreach ( Penalis_Event_Policy::admin_edition_statuses() as $st ) : ?>
										<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $selected_status, $st ); ?>>
											<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $st ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Pilih <strong>Coming Soon</strong> jika jadwal/lokasi masih TBA. Saat dipilih <strong>Pendaftaran Dibuka</strong>, sistem otomatis beralih ke <em>Segera Dibuka</em>, <em>Kuota Penuh</em>, atau <em>Pendaftaran Ditutup</em> sesuai jadwal pendaftaran &amp; kuota.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-reg-open">Jadwal Pendaftaran (WIB)</label></th>
							<td>
								<div class="pe-inline-fields">
									<label for="pe-ed-reg-open">Dibuka:</label>
									<input id="pe-ed-reg-open" name="registration_open_at" type="datetime-local" value="<?php echo esc_attr( Penalis_Event_Policy::utc_to_wib_input( $edition['registration_open_at'] ?? null ) ); ?>">
									<label for="pe-ed-reg-close">Ditutup:</label>
									<input id="pe-ed-reg-close" name="registration_close_at" type="datetime-local" value="<?php echo esc_attr( Penalis_Event_Policy::utc_to_wib_input( $edition['registration_close_at'] ?? null ) ); ?>">
								</div>
								<p class="description">Opsional (zona WIB). Pendaftaran otomatis dibuka pada waktu buka dan ditutup saat batas waktu habis atau kuota penuh — mana saja yang lebih dulu. Kosongkan jika ingin buka/tutup secara manual.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-date">Tanggal &amp; Waktu</label></th>
							<td>
								<div class="pe-inline-fields">
									<input id="pe-ed-date" name="event_date" type="date" value="<?php echo esc_attr( (string) ( $edition['event_date'] ?? '' ) ); ?>">
									<input name="start_time" type="time" value="<?php echo esc_attr( (string) ( $edition['start_time'] ?? '' ) ); ?>" aria-label="Jam mulai">
									<span>s/d</span>
									<input name="end_time" type="time" value="<?php echo esc_attr( (string) ( $edition['end_time'] ?? '' ) ); ?>" aria-label="Jam selesai">
								</div>
								<p class="description">Waktu ditampilkan dalam zona WIB.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-venue">Lokasi / Venue</label></th>
							<td>
								<input id="pe-ed-venue" name="venue" type="text" class="large-text" value="<?php echo esc_attr( (string) ( $edition['venue'] ?? '' ) ); ?>" placeholder="Contoh: Kedai Buku Penalis, Jl. Braga No. 12, Bandung">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-capacity">Kapasitas Peserta *</label></th>
							<td>
								<input id="pe-ed-capacity" name="capacity" type="number" min="<?php echo esc_attr( (string) max( 1, (int) ( $edition['registration_count'] ?? 1 ) ) ); ?>" max="5000" required class="small-text" value="<?php echo esc_attr( (string) ( $edition['capacity'] ?? (int) $settings['default_capacity'] ) ); ?>">
								<?php if ( $edition ) : ?>
									<p class="description">Saat ini terdaftar <?php echo esc_html( (string) (int) $edition['registration_count'] ); ?> peserta.</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-desc">Deskripsi Acara</label></th>
							<td>
								<textarea id="pe-ed-desc" name="description" rows="6" class="large-text" placeholder="Jelaskan tema acara, narasumber, susunan kegiatan, atau catatan kehadiran..."><?php echo esc_textarea( (string) ( $edition['description'] ?? '' ) ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-cats">Opsi "Hadir Sebagai"</label></th>
							<td>
								<textarea id="pe-ed-cats" name="attendance_categories" rows="5" class="regular-text"><?php echo esc_textarea( implode( "\n", $default_cats ) ); ?></textarea>
								<p class="description">Tulis satu kategori per baris. Akan muncul di dropdown formulir registrasi peserta.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Thumbnail Fragmen</th>
							<td>
								<input type="hidden" id="pe-ed-thumb-id" name="thumbnail_id" value="<?php echo esc_attr( (string) $ed_thumb_id ); ?>">
								<div class="pe-series-thumb-preview" id="pe-ed-thumb-preview" <?php echo '' === $ed_thumb_url ? 'hidden' : ''; ?>>
									<img id="pe-ed-thumb-img" src="<?php echo esc_url( $ed_thumb_url ); ?>" alt="Pratinjau thumbnail fragmen">
								</div>
								<div class="pe-row-actions">
									<button type="button" class="button" id="pe-pick-ed-thumb-btn">
										<?php echo '' !== $ed_thumb_url ? 'Ganti Thumbnail' : 'Pilih Thumbnail'; ?>
									</button>
									<button type="button" class="button button-link-delete" id="pe-clear-ed-thumb-btn" <?php echo '' === $ed_thumb_url ? 'hidden' : ''; ?>>
										Hapus
									</button>
								</div>
								<p class="description">Opsional. Rasio disarankan 16:10 (poster acara saat pendaftaran dibuka, atau foto bersama peserta setelah acara selesai). Jika kosong, memakai thumbnail Segmen atau tampilan brand Penalis.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-doc">Tautan Dokumentasi (IG Story Highlights)</label></th>
							<td>
								<input id="pe-ed-doc" name="documentation_url" type="url" class="large-text" value="<?php echo esc_attr( (string) ( $edition['documentation_url'] ?? '' ) ); ?>" placeholder="https://www.instagram.com/stories/highlights/...">
								<p class="description">Opsional. Ditampilkan sebagai tombol <strong>Dokumentasi</strong> saat status acara diubah menjadi <strong>Selesai</strong>.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-rev">Tautan Artikel Ulasan (Post Penalis)</label></th>
							<td>
								<input id="pe-ed-rev" name="review_url" type="url" class="large-text" value="<?php echo esc_attr( (string) ( $edition['review_url'] ?? '' ) ); ?>" placeholder="https://penalis.com/...">
								<p class="description">Opsional. Arahkan ke artikel liputan acara di Penalis agar ditampilkan sebagai tombol <strong>Baca Ulasan</strong> setelah acara selesai.</p>
							</td>
						</tr>
					</table>

					<div class="pe-tpl-section">
						<h3>Metadata Fragmen</h3>
						<?php self::render_seo_fields( 'edition', $edition ?? array() ); ?>
					</div>

					<div class="pe-tpl-section" id="pe-tpl-editor" data-initial-url="<?php echo esc_url( $inv_tpl_url ); ?>">
						<div class="pe-tpl-section__head">
							<h2>Template Undangan Kustom (Canva &middot; Story 9:16)</h2>
							<p class="description">Wajib untuk status <strong>Pendaftaran Dibuka</strong>, termasuk jika pendaftaran dijadwalkan. Gunakan desain untuk Fragmen ini berukuran <strong>1080&times;1920 (Story 9:16)</strong> dengan ruang kosong untuk nama peserta.</p>
							<p id="pe-tpl-required-error" class="notice notice-error inline" role="alert" hidden>Pilih gambar Template Undangan Kustom sebelum membuka pendaftaran.</p>
						</div>

						<input type="hidden" id="pe-tpl-attachment-id" name="invitation_template_id" value="<?php echo esc_attr( (string) $inv_tpl_id ); ?>">

						<div class="pe-tpl-editor">
							<div class="pe-tpl-controls">
								<div class="pe-tpl-upload-row">
									<button type="button" class="button button-secondary" id="pe-pick-tpl-btn">
										<?php echo '' !== $inv_tpl_url ? 'Ganti Gambar Template' : 'Pilih Gambar dari Media Library'; ?>
									</button>
									<button type="button" class="button button-link-delete" id="pe-clear-tpl-btn" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?>>
										Hapus Template
									</button>
								</div>

								<div id="pe-tpl-fields" class="pe-tpl-fields" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?>>
									<div class="pe-tpl-field">
										<label for="pe-tpl-sample-name">Uji Nama Peserta (pratinjau saja)</label>
										<input id="pe-tpl-sample-name" type="text" class="regular-text" value="Erland Ramdhani" placeholder="Ketik nama panjang untuk uji tata letak">
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-y">
												Posisi Vertikal (Y): <strong id="pe-tpl-y-val"><?php echo esc_html( (string) $inv_cfg['y_percent'] ); ?>%</strong>
											</label>
											<input id="pe-tpl-y" name="invitation_y_percent" type="range" min="5" max="95" value="<?php echo esc_attr( (string) $inv_cfg['y_percent'] ); ?>">
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-x">
												Posisi Horizontal (X): <strong id="pe-tpl-x-val"><?php echo esc_html( (string) $inv_cfg['x_percent'] ); ?>%</strong>
												<button type="button" class="button-link pe-tpl-center-btn" id="pe-tpl-center-x">Tengah</button>
											</label>
											<input id="pe-tpl-x" name="invitation_x_percent" type="range" min="5" max="95" value="<?php echo esc_attr( (string) $inv_cfg['x_percent'] ); ?>">
										</div>
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-size">
												Ukuran Huruf: <strong id="pe-tpl-size-val"><?php echo esc_html( (string) $inv_cfg['font_size'] ); ?>px</strong>
											</label>
											<input id="pe-tpl-size" name="invitation_font_size" type="range" min="28" max="100" value="<?php echo esc_attr( (string) $inv_cfg['font_size'] ); ?>">
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-width">
												Lebar Area Nama: <strong id="pe-tpl-width-val"><?php echo esc_html( (string) $inv_cfg['max_width_percent'] ); ?>%</strong>
											</label>
											<input id="pe-tpl-width" name="invitation_max_width_percent" type="range" min="30" max="96" value="<?php echo esc_attr( (string) $inv_cfg['max_width_percent'] ); ?>">
										</div>
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-align">Perataan Teks</label>
											<select id="pe-tpl-align" name="invitation_align">
												<option value="center" <?php selected( (string) $inv_cfg['align'], 'center' ); ?>>Tengah</option>
												<option value="left" <?php selected( (string) $inv_cfg['align'], 'left' ); ?>>Kiri</option>
												<option value="right" <?php selected( (string) $inv_cfg['align'], 'right' ); ?>>Kanan</option>
											</select>
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-font">Gaya Huruf</label>
											<select id="pe-tpl-font" name="invitation_font_family">
												<option value="sans" <?php selected( (string) $inv_cfg['font_family'], 'sans' ); ?>>Sans-serif (Modern)</option>
												<option value="serif" <?php selected( (string) $inv_cfg['font_family'], 'serif' ); ?>>Serif (Editorial)</option>
											</select>
										</div>
									</div>

									<div class="pe-tpl-field">
										<label for="pe-tpl-color">Warna Teks Nama</label>
										<div class="pe-tpl-color-row">
											<input id="pe-tpl-color" name="invitation_text_color" type="color" value="<?php echo esc_attr( (string) $inv_cfg['text_color'] ); ?>">
											<div class="pe-tpl-swatches" role="group" aria-label="Preset warna teks">
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#18181B" style="background:#18181B" title="Hitam (#18181B)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#FFFFFF" style="background:#FFFFFF" title="Putih (#FFFFFF)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#7C3AED" style="background:#7C3AED" title="Ungu Penalis (#7C3AED)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#44403C" style="background:#44403C" title="Cokelat Tua (#44403C)"></button>
											</div>
										</div>
									</div>

									<div class="pe-tpl-field pe-tpl-ig-row">
										<label class="pe-tpl-checkbox">
											<input id="pe-tpl-show-ig" name="invitation_show_instagram" type="checkbox" value="1" <?php checked( ! empty( $inv_cfg['show_instagram'] ) ); ?>>
											<span>Tampilkan <code>@instagram</code> di bawah nama</span>
										</label>
										<input id="pe-tpl-ig-color" name="invitation_instagram_color" type="color" value="<?php echo esc_attr( (string) $inv_cfg['instagram_color'] ); ?>" title="Warna teks @instagram" aria-label="Warna teks Instagram">
									</div>

									<p class="description">Tip: kamu juga bisa <strong>klik atau geser langsung</strong> di pratinjau sebelah kanan untuk memosisikan nama peserta.</p>
								</div>
							</div>

							<div class="pe-tpl-preview-col">
								<div class="pe-tpl-preview-frame" id="pe-tpl-preview-frame">
									<div class="pe-tpl-preview-empty" id="pe-tpl-preview-empty" <?php echo '' !== $inv_tpl_url ? 'hidden' : ''; ?>>
										<strong>Belum ada template kustom</strong>
										<p>Peserta akan memakai tema bawaan Penalis (Kertas, Senja, Malam).</p>
									</div>
									<canvas id="pe-tpl-preview-canvas" width="540" height="960" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?> aria-label="Pratinjau posisi nama pada template undangan Story 9:16"></canvas>
								</div>
							</div>
						</div>
					</div>

					<p class="submit">
						<button type="submit" class="button button-primary button-large">
							<?php echo $edition ? 'Simpan Perubahan' : 'Buat Fragmen Event'; ?>
						</button>
						<a class="button button-large" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">Batal</a>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Edition Detail + Live Stats + Participant Management Table.
	 *
	 * @return void
	 */
	private static function render_edition_detail() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id      = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$edition = Penalis_Event_Repository::get_edition( $id );

		if ( ! $edition ) {
			echo '<div class="wrap pe-admin-wrap"><h1>Acara tidak ditemukan</h1><p><a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">&larr; Kembali ke Semua Event</a></p></div>';
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_filter = isset( $_GET['reg_status'] ) ? sanitize_key( wp_unslash( $_GET['reg_status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cat_filter = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : '';

		$stats        = Penalis_Event_Repository::edition_stats( $edition );
		$participants = Penalis_Event_Repository::list_registrations(
			(int) $edition['id'],
			array(
				'search'   => $search,
				'status'   => $status_filter,
				'category' => $cat_filter,
			)
		);

		$public_url = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
		$edit_url   = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form&id=' . (int) $edition['id'] );
		$export_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=penalis_event_export_csv&edition_id=' . (int) $edition['id'] ),
			'penalis_event_export_csv_' . (int) $edition['id']
		);

		$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
		$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<p class="pe-admin-back"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">&larr; Semua Event</a></p>
					<?php $detail_eff_status = (string) ( $edition['effective_status'] ?? $edition['status'] ); ?>
					<h1>
						<?php echo esc_html( (string) $edition['series_name'] . ' ' . (string) $edition['name'] ); ?>
						<span class="pe-pill pe-pill--<?php echo esc_attr( $detail_eff_status ); ?>">
							<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $detail_eff_status ) ); ?>
						</span>
					</h1>
					<p class="pe-admin-subtitle">
						<?php
						$parts = array_filter( array( $date_label, $time_label, (string) ( $edition['venue'] ?? '' ) ) );
						echo esc_html( implode( ' · ', $parts ) );
						?>
					</p>
				</div>
				<div class="pe-admin-actions">
					<a class="button" href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer">Halaman Publik</a>
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>" target="_blank" rel="noopener noreferrer">Scanner Check-in</a>
					<a class="button" href="<?php echo esc_url( $edit_url ); ?>">Edit Fragmen</a>
					<a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>">Ekspor CSV</a>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-stat-grid">
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Kapasitas</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['capacity'] ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Peserta Terdaftar</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['registered'] ); ?></strong>
				</div>
				<div class="pe-stat-card pe-stat-card--accent">
					<span class="pe-stat-card__label">Sudah Check-in</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['checked_in'] ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Sisa Kuota</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['available'] ); ?></strong>
				</div>
			</div>

			<div class="pe-admin-card pe-status-bar">
				<span class="pe-status-bar__label">Ubah Status Cepat:</span>
				<div class="pe-status-bar__buttons">
					<?php
					$quick_statuses = array(
						Penalis_Event_Policy::STATUS_COMING_SOON => 'Coming Soon',
						Penalis_Event_Policy::STATUS_OPEN        => 'Buka Pendaftaran',
						Penalis_Event_Policy::STATUS_CLOSED      => 'Tutup Pendaftaran',
						Penalis_Event_Policy::STATUS_FINISHED    => 'Tandai Selesai',
						Penalis_Event_Policy::STATUS_CANCELLED   => 'Batalkan Acara',
					);
					foreach ( $quick_statuses as $target => $label ) :
						$is_current = $target === (string) $edition['status'];
						?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
							<input type="hidden" name="action" value="penalis_event_set_status">
							<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
							<input type="hidden" name="status" value="<?php echo esc_attr( $target ); ?>">
							<?php wp_nonce_field( 'penalis_event_set_status_' . (int) $edition['id'] ); ?>
							<button type="submit" class="button <?php echo $is_current ? 'button-primary' : ''; ?>" <?php disabled( $is_current ); ?>>
								<?php echo esc_html( $label ); ?>
							</button>
						</form>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="pe-admin-card">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="pe-filter-bar">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG ); ?>">
					<input type="hidden" name="view" value="edition">
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">

					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Cari nama, @instagram, no HP, atau kode tiket..." class="pe-filter-search">

					<select name="reg_status">
						<option value="">Semua Status</option>
						<option value="confirmed" <?php selected( $status_filter, 'confirmed' ); ?>>Terkonfirmasi</option>
						<option value="checked_in" <?php selected( $status_filter, 'checked_in' ); ?>>Hadir (Check-in)</option>
						<option value="cancelled" <?php selected( $status_filter, 'cancelled' ); ?>>Dibatalkan</option>
					</select>

					<select name="cat">
						<option value="">Semua Kategori</option>
						<?php foreach ( (array) $edition['attendance_categories'] as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $cat_filter, $cat ); ?>><?php echo esc_html( $cat ); ?></option>
						<?php endforeach; ?>
					</select>

					<button type="submit" class="button">Filter</button>
					<?php if ( '' !== $search || '' !== $status_filter || '' !== $cat_filter ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] ) ); ?>">Reset</a>
					<?php endif; ?>
					<span class="pe-filter-count"><?php echo esc_html( count( $participants ) . ' peserta' ); ?></span>
				</form>

				<?php if ( empty( $participants ) ) : ?>
					<p class="pe-admin-muted" style="margin: 1rem 0 0;">Belum ada peserta yang cocok dengan filter ini.</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped pe-admin-table" style="margin-top: 1rem;">
						<thead>
							<tr>
								<th style="width: 14%;">Kode Tiket</th>
								<th style="width: 20%;">Peserta</th>
								<th style="width: 22%;">Kontak &amp; Catatan</th>
								<th style="width: 14%;">Hadir Sebagai</th>
								<th style="width: 14%;">Status</th>
								<th style="width: 16%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $participants as $p ) : ?>
								<?php
								$reg_id   = (int) $p['id'];
								$p_status = (string) $p['status'];
								?>
								<tr>
									<td>
										<code><?php echo esc_html( (string) $p['ticket_code'] ); ?></code>
										<div class="pe-admin-muted"><?php echo esc_html( get_date_from_gmt( (string) $p['registered_at'], 'd M Y H:i' ) ); ?></div>
									</td>
									<td>
										<strong><?php echo esc_html( (string) $p['name'] ); ?></strong>
										<div class="pe-admin-muted"><?php echo esc_html( (string) $p['instagram'] ); ?></div>
									</td>
									<td>
										<div><?php echo esc_html( (string) $p['phone'] ); ?></div>
										<?php if ( ! empty( $p['email'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( (string) $p['email'] ); ?></div>
										<?php endif; ?>
										<?php if ( ! empty( $p['notes'] ) ) : ?>
											<div class="pe-admin-note">&ldquo;<?php echo esc_html( (string) $p['notes'] ); ?>&rdquo;</div>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( (string) $p['attendance_category'] ); ?></td>
									<td>
										<span class="pe-pill pe-pill--reg-<?php echo esc_attr( $p_status ); ?>">
											<?php echo esc_html( Penalis_Event_Policy::registration_status_label( $p_status ) ); ?>
										</span>
										<?php if ( ! empty( $p['checked_in_at'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( get_date_from_gmt( (string) $p['checked_in_at'], 'd M H:i' ) ); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<div class="pe-row-actions">
											<?php if ( Penalis_Event_Policy::REG_CONFIRMED === $p_status ) : ?>
												<form
													method="post"
													action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
													style="display:inline;"
													data-pe-confirm="<?php echo esc_attr( sprintf( 'Catat kehadiran %1$s dengan ID Tiket %2$s?', $p['name'], $p['ticket_code'] ) ); ?>"
												>
													<input type="hidden" name="action" value="penalis_event_manual_checkin">
													<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
													<input type="hidden" name="registration_id" value="<?php echo esc_attr( (string) $reg_id ); ?>">
													<?php wp_nonce_field( 'penalis_event_manual_checkin_' . $reg_id ); ?>
													<button type="submit" class="button button-small button-primary">Check-in</button>
												</form>
											<?php endif; ?>

											<?php if ( in_array( $p_status, array( Penalis_Event_Policy::REG_CONFIRMED, Penalis_Event_Policy::REG_CHECKED_IN ), true ) ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" data-pe-confirm="Batalkan registrasi atas nama <?php echo esc_attr( (string) $p['name'] ); ?>? Kuota akan kembali bertambah 1.">
													<input type="hidden" name="action" value="penalis_event_cancel_registration">
													<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
													<input type="hidden" name="registration_id" value="<?php echo esc_attr( (string) $reg_id ); ?>">
													<?php wp_nonce_field( 'penalis_event_cancel_registration_' . $reg_id ); ?>
													<button type="submit" class="button button-small button-link-delete">Batalkan</button>
												</form>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Series Management screen (`penalis-event-series`).
	 *
	 * @return void
	 */
	public static function render_series_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id     = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		$editing     = $edit_id > 0 ? Penalis_Event_Repository::get_series( $edit_id ) : null;
		$series_list = Penalis_Event_Repository::list_series();
		$editions    = Penalis_Event_Repository::list_editions();

		$counts = array();
		foreach ( $editions as $ed ) {
			$sid            = (int) $ed['series_id'];
			$counts[ $sid ] = ( $counts[ $sid ] ?? 0 ) + 1;
		}
		$edit_thumb_id  = (int) ( $editing['thumbnail_id'] ?? 0 );
		$edit_thumb_url = ( $edit_thumb_id > 0 && wp_attachment_is_image( $edit_thumb_id ) )
			? (string) wp_get_attachment_image_url( $edit_thumb_id, 'medium' )
			: '';
		if ( '' === $edit_thumb_url ) {
			$edit_thumb_id = 0;
		}
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Segmen Event</h1>
					<p class="pe-admin-subtitle">Kelola nama segmen acara Penalis (contoh: Hari Raya Tulisan, Bahas Karya, Tahoe Isi) yang tampil di halaman <code>/event/</code>.</p>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-two-col">
				<div class="pe-admin-card">
					<h2><?php echo $editing ? 'Edit Segmen Event' : 'Tambah Segmen Event Baru'; ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-stack-form">
						<input type="hidden" name="action" value="penalis_event_save_series">
						<input type="hidden" name="id" value="<?php echo esc_attr( (string) ( $editing['id'] ?? 0 ) ); ?>">
						<?php wp_nonce_field( 'penalis_event_save_series' ); ?>

						<div class="pe-admin-field">
							<label for="pe-s-name">Nama Segmen *</label>
							<input id="pe-s-name" name="name" type="text" required class="widefat" value="<?php echo esc_attr( (string) ( $editing['name'] ?? '' ) ); ?>" placeholder="Contoh: Hari Raya Tulisan" data-pe-slug-source="#pe-s-slug">
						</div>

						<div class="pe-admin-field">
							<label for="pe-s-slug">Slug URL *</label>
							<input id="pe-s-slug" name="slug" type="text" required class="widefat" value="<?php echo esc_attr( (string) ( $editing['slug'] ?? '' ) ); ?>" placeholder="hari-raya-tulisan" <?php echo $editing ? 'data-pe-slug-locked="1"' : ''; ?>>
							<p class="description">URL publik: <code>/event/&lt;slug&gt;/</code></p>
						</div>

						<div class="pe-admin-field">
							<label for="pe-s-desc">Deskripsi Singkat</label>
							<textarea id="pe-s-desc" name="description" rows="4" class="widefat" placeholder="Gambaran umum tentang segmen acara ini..."><?php echo esc_textarea( (string) ( $editing['description'] ?? '' ) ); ?></textarea>
						</div>

						<div class="pe-admin-field">
							<label for="pe-s-order">Urutan Tampil</label>
							<input id="pe-s-order" name="sort_order" type="number" min="-9999" max="9999" step="1" class="small-text" value="<?php echo esc_attr( (string) (int) ( $editing['sort_order'] ?? 0 ) ); ?>">
							<p class="description">Angka lebih kecil tampil lebih awal di <code>/event/</code> (mis. <code>1</code>, <code>2</code>, <code>3</code>). Jika sama, diurutkan sesuai abjad.</p>
						</div>

						<div class="pe-admin-field">
							<label>Thumbnail Segmen (Opsional)</label>
							<input type="hidden" id="pe-series-thumb-id" name="thumbnail_id" value="<?php echo esc_attr( (string) $edit_thumb_id ); ?>">
							<div class="pe-series-thumb-preview" id="pe-series-thumb-preview" <?php echo '' === $edit_thumb_url ? 'hidden' : ''; ?>>
								<img id="pe-series-thumb-img" src="<?php echo esc_url( $edit_thumb_url ); ?>" alt="Pratinjau thumbnail segmen">
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" id="pe-pick-series-thumb-btn">
									<?php echo '' !== $edit_thumb_url ? 'Ganti Thumbnail' : 'Pilih Thumbnail'; ?>
								</button>
								<button type="button" class="button button-link-delete" id="pe-clear-series-thumb-btn" <?php echo '' === $edit_thumb_url ? 'hidden' : ''; ?>>
									Hapus
								</button>
							</div>
							<p class="description">Rasio disarankan 16:10 (mis. 1200&times;750px). Jika kosong, otomatis menampilkan tampilan brand Penalis.</p>
						</div>

						<h3>Metadata Segmen</h3>
						<?php self::render_seo_fields( 'series', $editing ?? array() ); ?>
						<div class="pe-row-actions">
							<button type="submit" class="button button-primary"><?php echo $editing ? 'Simpan Segmen' : 'Tambah Segmen'; ?></button>
							<?php if ( $editing ) : ?>
								<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Batal Edit</a>
							<?php endif; ?>
						</div>
					</form>
				</div>

				<div class="pe-admin-card pe-admin-card--flush">
					<table class="wp-list-table widefat fixed striped pe-admin-table">
						<thead>
							<tr>
								<th>Nama Segmen</th>
								<th style="width: 11%;">Urutan</th>
								<th style="width: 22%;">Slug</th>
								<th style="width: 12%;">Fragmen</th>
								<th style="width: 22%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $series_list ) ) : ?>
								<tr><td colspan="5">Belum ada segmen event. Tambahkan segmen pertama di sebelah kiri.</td></tr>
							<?php else : ?>
								<?php foreach ( $series_list as $series ) : ?>
									<?php
									$row_thumb_id  = (int) ( $series['thumbnail_id'] ?? 0 );
									$row_thumb_url = ( $row_thumb_id > 0 && wp_attachment_is_image( $row_thumb_id ) )
										? (string) wp_get_attachment_image_url( $row_thumb_id, 'thumbnail' )
										: '';
									?>
									<tr>
										<td>
											<div class="pe-series-row-title">
												<?php if ( '' !== $row_thumb_url ) : ?>
													<img src="<?php echo esc_url( $row_thumb_url ); ?>" alt="" class="pe-series-row-thumb">
												<?php endif; ?>
												<div>
													<strong><?php echo esc_html( (string) $series['name'] ); ?></strong>
													<?php if ( ! empty( $series['description'] ) ) : ?>
														<div class="pe-admin-muted"><?php echo esc_html( wp_trim_words( (string) $series['description'], 18 ) ); ?></div>
													<?php endif; ?>
												</div>
											</div>
										</td>
										<td><code><?php echo esc_html( (string) (int) ( $series['sort_order'] ?? 0 ) ); ?></code></td>
										<td><code><?php echo esc_html( (string) $series['slug'] ); ?></code></td>
										<td><?php echo esc_html( (string) ( $counts[ (int) $series['id'] ] ?? 0 ) ); ?></td>
										<td>
											<div class="pe-row-actions">
												<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG . '&edit=' . (int) $series['id'] ) ); ?>">Edit</a>
												<a class="button button-small" href="<?php echo esc_url( Penalis_Event_Frontend::series_url( (string) $series['slug'] ) ); ?>" target="_blank" rel="noopener noreferrer">Publik</a>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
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
		return array(
			'general'      => array(
				'group'    => 'primary',
				'icon'     => 'dashicons-admin-generic',
				'label'    => 'Umum & Brand',
				'title'    => 'Umum & Brand',
				'subtitle' => 'Atur judul halaman katalog publik /event/, gambar OG default, serta aset logo dan ikon untuk E-Ticket dan Share Card.',
			),
			'support'      => array(
				'group'    => 'primary',
				'icon'     => 'dashicons-heart',
				'label'    => 'Dukung Penalis',
				'title'    => 'Dukung Penalis',
				'subtitle' => 'Kelola seksi dukungan komunitas, penempatan dan gambar QRIS donasi, serta kartu rekrutmen volunteer.',
			),
			'registration' => array(
				'group'    => 'primary',
				'icon'     => 'dashicons-tickets-alt',
				'label'    => 'Registrasi & Fragmen',
				'title'    => 'Registrasi & Fragmen',
				'subtitle' => 'Atur tautan persetujuan legal formulir peserta dan nilai bawaan saat membuat Fragmen baru.',
			),
			'security'     => array(
				'group'    => 'system',
				'icon'     => 'dashicons-shield',
				'label'    => 'Keamanan & Data',
				'title'    => 'Keamanan & Data',
				'subtitle' => 'Pengaturan sensitif untuk batas percobaan endpoint publik, deteksi IP proxy, dan pembersihan data saat uninstall.',
			),
		);
	}

	/**
	 * Build a URL to a specific Penalis Event Settings tab.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	private static function settings_tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => self::SETTINGS_SLUG,
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Render Settings screen (`penalis-event-settings`, administrators only)
	 * using Layout A (2-column vertical sidebar).
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Hanya Administrator yang dapat mengubah pengaturan Penalis Event.' ) );
		}

		$tabs = self::settings_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$active_tab    = isset( $tabs[ $requested_tab ] ) ? $requested_tab : 'general';
		$tab_meta      = $tabs[ $active_tab ];

		$settings    = Penalis_Event_Schema::settings();
		$remove_data = '1' === (string) get_option( Penalis_Event_Schema::OPTION_REMOVE_DATA, '0' );

		$groups = array(
			'primary' => 'Pengaturan Utama',
			'system'  => 'Sensitif & Sistem',
		);
		?>
		<div class="wrap pe-admin-wrap pe-settings">
			<div class="pe-settings__header">
				<div>
					<h1>Pengaturan Penalis Event</h1>
					<p class="pe-admin-subtitle">Konfigurasi halaman publik, identitas brand, dukungan komunitas, formulir registrasi, dan keamanan endpoint.</p>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-settings__mobile-nav">
				<label for="pe-settings-mobile-select" class="screen-reader-text">Pilih kategori pengaturan</label>
				<select id="pe-settings-mobile-select" data-pe-mobile-nav>
					<?php foreach ( $groups as $group_key => $group_label ) : ?>
						<optgroup label="<?php echo esc_attr( $group_label ); ?>">
							<?php foreach ( $tabs as $tab_key => $tab ) : ?>
								<?php if ( $tab['group'] !== $group_key ) : ?>
									<?php continue; ?>
								<?php endif; ?>
								<option value="<?php echo esc_url( self::settings_tab_url( $tab_key ) ); ?>" <?php selected( $active_tab, $tab_key ); ?>>
									<?php echo esc_html( $tab['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</optgroup>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="pe-settings__layout">
				<nav class="pe-settings__sidebar" aria-label="Kategori Pengaturan Penalis Event">
					<?php foreach ( $groups as $group_key => $group_label ) : ?>
						<div class="pe-settings__nav-group">
							<p class="pe-settings__nav-heading"><?php echo esc_html( $group_label ); ?></p>
							<ul class="pe-settings__nav-list">
								<?php foreach ( $tabs as $tab_key => $tab ) : ?>
									<?php if ( $tab['group'] !== $group_key ) : ?>
										<?php continue; ?>
									<?php endif; ?>
									<li>
										<a
											class="pe-settings__nav-item"
											href="<?php echo esc_url( self::settings_tab_url( $tab_key ) ); ?>"
											<?php echo $active_tab === $tab_key ? 'aria-current="page"' : ''; ?>
										>
											<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" aria-hidden="true"></span>
											<span><?php echo esc_html( $tab['label'] ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				</nav>

				<div class="pe-settings__content">
					<div class="pe-settings__tab-header">
						<h2><?php echo esc_html( $tab_meta['title'] ); ?></h2>
						<p><?php echo esc_html( $tab_meta['subtitle'] ); ?></p>
					</div>

					<?php if ( 'security' === $active_tab ) : ?>
						<div class="pe-settings__warning" role="note">
							<span class="dashicons dashicons-warning" aria-hidden="true"></span>
							<div>
								<strong>Pengaturan Sensitif.</strong>
								<span>Perubahan batas percobaan atau daftar proxy yang tidak tepat dapat memblokir pendaftar yang sah atau membuka celah spam. Gunakan tombol reset jika perlu kembali ke nilai standar.</span>
							</div>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-settings__form">
						<input type="hidden" name="action" value="penalis_event_save_settings">
						<input type="hidden" name="settings_tab" value="<?php echo esc_attr( $active_tab ); ?>">
						<?php wp_nonce_field( 'penalis_event_save_settings' ); ?>

						<?php
						switch ( $active_tab ) {
							case 'support':
								self::render_settings_tab_support( $settings );
								break;
							case 'registration':
								self::render_settings_tab_registration( $settings );
								break;
							case 'security':
								self::render_settings_tab_security( $settings, $remove_data );
								break;
							case 'general':
							default:
								self::render_settings_tab_general( $settings );
								break;
						}
						?>

						<p class="submit pe-settings__submit">
							<button type="submit" class="button button-primary button-large">Simpan Pengaturan</button>
						</p>
					</form>

					<?php if ( 'security' === $active_tab ) : ?>
						<form
							id="pe-reset-security-form"
							method="post"
							action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
							data-pe-confirm="Kembalikan batas percobaan pendaftaran, check-in, dan daftar proxy ke pengaturan default?"
						>
							<input type="hidden" name="action" value="penalis_event_reset_security_settings">
							<?php wp_nonce_field( 'penalis_event_reset_security_settings' ); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 1: Umum & Brand.
	 *
	 * @param array<string,mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_settings_tab_general( array $settings ) {
		$og_id        = (int) $settings['default_og_image_id'];
		$og_url       = Penalis_Event_Schema::default_og_image_url();
		$logo_id      = (int) $settings['brand_logo_id'];
		$logo_url     = Penalis_Event_Schema::brand_logo_url();
		$default_logo = PENALIS_EVENT_URL . 'assets/images/logo.png';
		$icon_id      = (int) $settings['brand_icon_id'];
		$icon_url     = Penalis_Event_Schema::brand_icon_url();
		$default_icon = PENALIS_EVENT_URL . 'assets/images/icon.png';
		?>
		<div class="pe-settings__panel">
			<h3>Halaman Utama <code>/event/</code></h3>
			<p class="description">Atur judul dan pengantar katalog serta gambar pratinjau bawaan untuk halaman event.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pe-set-home-head">Judul Halaman Event</label></th>
					<td>
						<input id="pe-set-home-head" name="home_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['home_heading'] ); ?>" placeholder="Event Penalis">
						<p class="description">Ditampilkan sebagai judul utama di halaman publik <code>/event/</code>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-home-desc">Deskripsi Halaman Event</label></th>
					<td>
						<textarea id="pe-set-home-desc" name="home_description" rows="3" class="large-text" placeholder="Teks pengantar singkat di bawah judul Event Penalis..."><?php echo esc_textarea( (string) $settings['home_description'] ); ?></textarea>
						<p class="description">Tampil di bawah judul katalog dan menjadi deskripsi otomatis bila Meta Description Katalog kosong.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-instagram-url">Tautan Instagram Penalis</label></th>
					<td>
						<input id="pe-set-instagram-url" name="instagram_url" type="url" class="regular-text" value="<?php echo esc_attr( (string) $settings['instagram_url'] ); ?>" placeholder="https://www.instagram.com/penaliscom">
						<p class="description">Digunakan pada tautan <em>Instagram Penalis</em> di halaman acara dan status kosong. Kosongkan jika ingin menampilkan teks biasa tanpa tautan.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Gambar OG / Share Default</th>
					<td>
						<div
							class="pe-media-picker"
							data-pe-media-picker
							data-picker-title="Pilih Gambar OG / Share Default"
							data-picker-button="Gunakan Gambar Ini"
							data-picker-mode="clearable"
						>
							<input type="hidden" name="default_og_image_id" value="<?php echo esc_attr( (string) $og_id ); ?>" data-pe-media-input>
							<div class="pe-media-preview pe-media-preview--wide" data-pe-media-preview-wrap <?php echo '' === $og_url ? 'hidden' : ''; ?>>
								<img src="<?php echo esc_url( $og_url ); ?>" alt="Pratinjau OG Image" data-pe-media-img>
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" data-pe-media-pick>
									<?php echo '' !== $og_url ? 'Ganti Gambar' : 'Pilih dari Media Library'; ?>
								</button>
								<button type="button" class="button button-link-delete" data-pe-media-clear <?php echo '' === $og_url ? 'hidden' : ''; ?>>
									Hapus Gambar
								</button>
							</div>
						</div>
						<p class="description">Gambar bawaan katalog, Segmen, dan Fragmen. Dipakai jika halaman belum memiliki Gambar OG atau thumbnail yang dapat digunakan.</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel">
			<h3>Metadata Katalog</h3>
			<?php self::render_seo_fields( 'home', $settings ); ?>
		</div>

		<div class="pe-settings__panel">
			<h3>Aset Brand (E-Ticket &amp; Share Card)</h3>
			<p class="description">Ganti logo atau ikon bawaan plugin tanpa perlu menyentuh kode. Jika kosong, aset resmi bawaan plugin tetap digunakan otomatis.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Logo E-Ticket &amp; Share Card</th>
					<td>
						<div
							class="pe-media-picker"
							data-pe-media-picker
							data-picker-title="Pilih Logo Brand Penalis"
							data-picker-button="Gunakan Logo Ini"
							data-picker-mode="fallback"
						>
							<input type="hidden" name="brand_logo_id" value="<?php echo esc_attr( (string) $logo_id ); ?>" data-pe-media-input>
							<div class="pe-media-preview pe-media-preview--logo" data-pe-media-preview-wrap>
								<img src="<?php echo esc_url( $logo_url ); ?>" data-default-src="<?php echo esc_url( $default_logo ); ?>" alt="Preview Logo Brand" data-pe-media-img>
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" data-pe-media-pick>Pilih dari Media Library</button>
								<button type="button" class="button" data-pe-media-reset>Gunakan Default Plugin</button>
							</div>
						</div>
						<p class="description">Format PNG transparan disarankan. Ditampilkan di header E-Ticket, hasil unduh PNG, dan Share Card undangan.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Ikon Watermark Share Card</th>
					<td>
						<div
							class="pe-media-picker"
							data-pe-media-picker
							data-picker-title="Pilih Ikon Watermark Share Card"
							data-picker-button="Gunakan Ikon Ini"
							data-picker-mode="fallback"
						>
							<input type="hidden" name="brand_icon_id" value="<?php echo esc_attr( (string) $icon_id ); ?>" data-pe-media-input>
							<div class="pe-media-preview pe-media-preview--icon" data-pe-media-preview-wrap>
								<img src="<?php echo esc_url( $icon_url ); ?>" data-default-src="<?php echo esc_url( $default_icon ); ?>" alt="Preview Ikon Watermark" data-pe-media-img>
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" data-pe-media-pick>Pilih dari Media Library</button>
								<button type="button" class="button" data-pe-media-reset>Gunakan Default Plugin</button>
							</div>
						</div>
						<p class="description">Ikon persegi (PNG transparan) untuk watermark halus di sudut latar Share Card bawaan.</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Render optional metadata fields shared by all public page editors.
	 */
	private static function render_seo_fields( string $route, array $fields ): void {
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
						<img <?php if ( '' !== $image_url ) : ?>src="<?php echo esc_url( $image_url ); ?>"<?php endif; ?> alt="Pratinjau gambar OG" data-pe-media-img>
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
	 */
	private static function posted_seo_fields( string $prefix = '' ): array {
		$fields = array();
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
		return $fields;
	}

	/**
	 * Render Tab 2: Dukung Penalis (QRIS & Volunteer).
	 *
	 * @param array<string,mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_settings_tab_support( array $settings ) {
		$qris_url     = Penalis_Event_Schema::qris_image_url();
		$default_qris = PENALIS_EVENT_URL . 'assets/images/qris-penalis.webp';
		?>
		<div class="pe-settings__panel">
			<h3>Seksi Dukungan</h3>
			<p class="description">Judul induk yang menaungi kartu Donasi QRIS dan Volunteer di bagian bawah halaman detail acara.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pe-set-support-head">Judul Seksi Dukungan</label></th>
					<td>
						<input id="pe-set-support-head" name="support_section_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['support_section_heading'] ); ?>" placeholder="Dukung Penalis">
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel">
			<h3>Donasi QRIS</h3>
			<p class="description">Atur tampilan kartu donasi sukarela dan popup QRIS pada halaman acara maupun E-Ticket peserta.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Penempatan Blok Donasi</th>
					<td>
						<fieldset class="pe-checkbox-stack">
							<label>
								<input type="checkbox" name="donation_enabled" value="1" <?php checked( ! empty( $settings['donation_enabled'] ) ); ?>>
								Tampilkan di halaman detail acara (<code>/event/&lt;segmen&gt;/&lt;fragmen&gt;/</code>)
							</label>
							<label>
								<input type="checkbox" name="donation_on_ticket" value="1" <?php checked( ! empty( $settings['donation_on_ticket'] ) ); ?>>
								Tampilkan di halaman E-Ticket peserta (<code>/event/t/&lt;token&gt;/</code>)
							</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row">Gambar QRIS</th>
					<td>
						<div
							class="pe-media-picker"
							data-pe-media-picker
							data-picker-title="Pilih Gambar QRIS Donasi"
							data-picker-button="Gunakan Gambar Ini"
							data-picker-mode="fallback"
						>
							<input type="hidden" name="qris_attachment_id" value="<?php echo esc_attr( (string) (int) $settings['qris_attachment_id'] ); ?>" data-pe-media-input>
							<div class="pe-qris-preview" data-pe-media-preview-wrap>
								<img src="<?php echo esc_url( $qris_url ); ?>" data-default-src="<?php echo esc_url( $default_qris ); ?>" alt="Preview QRIS" data-pe-media-img>
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" data-pe-media-pick>Pilih dari Media Library</button>
								<button type="button" class="button" data-pe-media-reset>Gunakan Default Plugin</button>
							</div>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-don-head">Judul Blok Donasi</label></th>
					<td>
						<input id="pe-set-don-head" name="donation_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['donation_heading'] ); ?>" placeholder="Donasi Sesuka Hati">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-don-desc">Deskripsi Kartu Donasi</label></th>
					<td>
						<textarea id="pe-set-don-desc" name="donation_description" rows="3" class="large-text"><?php echo esc_textarea( (string) $settings['donation_description'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-don-lead">Teks Pengantar Dialog QRIS</label></th>
					<td>
						<textarea id="pe-set-don-lead" name="donation_dialog_lead" rows="2" class="large-text"><?php echo esc_textarea( (string) $settings['donation_dialog_lead'] ); ?></textarea>
						<p class="description">Ditampilkan di bagian atas modal popup ketika pengunjung mengeklik tombol <em>Tampilkan QRIS</em>.</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel">
			<h3>Rekrutmen Volunteer</h3>
			<p class="description">Ajakan bergabung menjadi volunteer komunitas yang tampil di bawah deskripsi halaman detail acara (tidak tampil di E-Ticket).</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Status Kartu Volunteer</th>
					<td>
						<label>
							<input type="checkbox" name="volunteer_enabled" value="1" <?php checked( ! empty( $settings['volunteer_enabled'] ) ); ?>>
							Aktifkan kartu ajakan volunteer di halaman detail acara
						</label>
						<p class="description">Kartu otomatis muncul (termasuk saat acara sudah selesai) apabila aktif dan tautan pendaftaran sudah diisi.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-vol-head">Judul Blok Volunteer</label></th>
					<td>
						<input id="pe-set-vol-head" name="volunteer_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['volunteer_heading'] ); ?>" placeholder="Gabung Jadi Volunteer">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-vol-desc">Deskripsi Volunteer</label></th>
					<td>
						<textarea id="pe-set-vol-desc" name="volunteer_description" rows="3" class="large-text" placeholder="Ajakan singkat bergabung menjadi volunteer acara Penalis..."><?php echo esc_textarea( (string) $settings['volunteer_description'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-vol-btn">Label Tombol Volunteer</label></th>
					<td>
						<input id="pe-set-vol-btn" name="volunteer_button_label" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['volunteer_button_label'] ); ?>" placeholder="Join Volunteer">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-vol-url">Tautan Join Volunteer</label></th>
					<td>
						<input id="pe-set-vol-url" name="volunteer_url" type="url" class="large-text" value="<?php echo esc_attr( (string) $settings['volunteer_url'] ); ?>" placeholder="https://forms.gle/... atau https://penalis.com/...">
						<p class="description">Berlaku global untuk seluruh halaman acara Penalis.</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Tab 3: Registrasi & Fragmen.
	 *
	 * @param array<string,mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_settings_tab_registration( array $settings ) {
		$prefix_preview = Penalis_Event_Policy::format_ticket_code( 'Hari Raya Tulisan', 'fragmen-2', 1, (string) $settings['ticket_code_prefix'] );
		?>
		<div class="pe-settings__panel">
			<h3>Formulir Pendaftaran</h3>
			<p class="description">Atur kolom opsional dan tautan persetujuan legal yang tampil pada formulir registrasi peserta.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Kolom Email</th>
					<td>
						<label>
							<input type="checkbox" name="show_email_field" value="1" <?php checked( ! empty( $settings['show_email_field'] ) ); ?>>
							Tampilkan kolom <strong>Email (Opsional)</strong> di formulir registrasi
						</label>
						<p class="description">Jika dinonaktifkan, kolom email tidak ditampilkan di form registrasi publik. Data email peserta sebelumnya tetap tersimpan di daftar peserta dan ekspor CSV.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-privacy">Tautan Kebijakan Privasi</label></th>
					<td>
						<input id="pe-set-privacy" name="privacy_url" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['privacy_url'] ); ?>" placeholder="/kebijakan-privasi/">
						<p class="description">Wajib ada (bisa berupa path relatif seperti <code>/kebijakan-privasi/</code> atau URL lengkap).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-terms">Tautan Ketentuan Layanan <span class="pe-admin-muted">(Opsional)</span></label></th>
					<td>
						<input id="pe-set-terms" name="terms_url" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['terms_url'] ); ?>" placeholder="/ketentuan-layanan/">
						<p class="description">Biarkan kosong jika form hanya ingin mencantumkan <strong>Kebijakan Privasi</strong>. Jika diisi, checkbox otomatis menampilkan <strong>Ketentuan Layanan dan Kebijakan Privasi</strong>.</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel">
			<h3>Default Pembuatan Fragmen Baru</h3>
			<p class="description">Nilai awal yang otomatis terisi setiap kali panitia membuat Fragmen acara baru (tetap bisa diubah per fragmen).</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pe-set-capacity">Kapasitas Peserta Default</label></th>
					<td>
						<input id="pe-set-capacity" name="default_capacity" type="number" min="1" max="5000" class="small-text" value="<?php echo esc_attr( (string) (int) $settings['default_capacity'] ); ?>">
						<span class="description">peserta (batas 1–5000)</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-prefix">Prefix Kode Tiket</label></th>
					<td>
						<input id="pe-set-prefix" name="ticket_code_prefix" type="text" maxlength="6" class="small-text" value="<?php echo esc_attr( (string) $settings['ticket_code_prefix'] ); ?>" placeholder="PEN">
						<p class="description">2–6 huruf/angka kapital. Contoh hasil saat ini: <code><?php echo esc_html( $prefix_preview ); ?></code>. Hanya berlaku untuk pendaftar baru.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-cats">Kategori Kehadiran Default</label></th>
					<td>
						<textarea id="pe-set-cats" name="default_categories" rows="6" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) $settings['default_categories'] ) ); ?></textarea>
						<p class="description">Satu kategori per baris. Muncul sebagai nilai awal pilihan <em>Hadir Sebagai</em> saat membuat Fragmen baru.</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Tab 4: Keamanan & Data.
	 *
	 * @param array<string,mixed> $settings    Current settings.
	 * @param bool                $remove_data Uninstall cleanup flag.
	 * @return void
	 */
	private static function render_settings_tab_security( array $settings, $remove_data ) {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$resolved_ip = Penalis_Event_Rate_Limiter::client_ip();
		?>
		<div class="pe-settings__panel">
			<div class="pe-settings__panel-header">
				<h3>Batas Percobaan (Rate Limit)</h3>
				<button type="submit" form="pe-reset-security-form" class="button button-secondary">Reset ke Default</button>
			</div>
			<p class="description">Membatasi jumlah permintaan per alamat IP agar formulir pendaftaran tidak di-spam, sambil tetap memberi keleluasaan saat pendaftaran <em>on-the-spot</em> menggunakan Wi-Fi venue bersama.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pe-set-reg-limit">Pendaftaran Peserta</label></th>
					<td>
						<div class="pe-inline-fields">
							<input id="pe-set-reg-limit" name="register_rate_limit" type="number" min="1" max="500" class="small-text" value="<?php echo esc_attr( (string) (int) $settings['register_rate_limit'] ); ?>">
							<span>percobaan per</span>
							<input id="pe-set-reg-window" name="register_rate_window" type="number" min="1" max="1440" class="small-text" value="<?php echo esc_attr( (string) (int) $settings['register_rate_window'] ); ?>" aria-label="Durasi jendela pendaftaran dalam menit">
							<span>menit per IP</span>
						</div>
						<p class="description">Default: 15 percobaan / 10 menit. Naikkan sementara jika banyak peserta mendaftar dari Wi-Fi lokasi yang sama.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pe-set-scan-limit">Scanner Check-in Panitia</label></th>
					<td>
						<div class="pe-inline-fields">
							<input id="pe-set-scan-limit" name="checkin_rate_limit" type="number" min="10" max="2000" class="small-text" value="<?php echo esc_attr( (string) (int) $settings['checkin_rate_limit'] ); ?>">
							<span>scan per</span>
							<input id="pe-set-scan-window" name="checkin_rate_window" type="number" min="1" max="60" class="small-text" value="<?php echo esc_attr( (string) (int) $settings['checkin_rate_window'] ); ?>" aria-label="Durasi jendela check-in dalam menit">
							<span>menit per IP</span>
						</div>
						<p class="description">Default: 120 scan / 1 menit (hanya bisa diakses oleh panitia/editor yang sudah login).</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel">
			<h3>Deteksi IP di Balik Proxy</h3>
			<p class="description">Jika situs berada di belakang Cloudflare atau Nginx reverse proxy, cantumkan IP atau rentang CIDR proxy tepercaya agar rate limiter membaca IP asli pengunjung (<code>CF-Connecting-IP</code> / <code>X-Forwarded-For</code>) tanpa rentan pemalsuan header.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pe-set-proxies">Daftar Trusted Proxy (IP / CIDR)</label></th>
					<td>
						<textarea id="pe-set-proxies" name="trusted_proxies" rows="4" class="large-text code" placeholder="127.0.0.1&#10;173.245.48.0/20&#10;103.21.244.0/22"><?php echo esc_textarea( (string) $settings['trusted_proxies'] ); ?></textarea>
						<p class="description">Satu IP atau CIDR per baris. Biarkan kosong untuk hanya mempercayai <code>REMOTE_ADDR</code> (paling aman jika proxy tidak dipakai atau Nginx sudah meneruskan <code>real_ip</code>).</p>
						<p class="description">IP koneksi saat ini: <code>REMOTE_ADDR = <?php echo esc_html( $remote_addr ); ?></code> &rarr; IP terdeteksi: <code><?php echo esc_html( $resolved_ip ); ?></code></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="pe-settings__panel pe-settings__panel--danger">
			<h3>Pembersihan Data Saat Uninstall</h3>
			<p class="description">Mengontrol apakah tabel database dan pengaturan Penalis Event ikut dihapus apabila plugin dihapus permanen dari WordPress.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Hapus Data Uninstall</th>
					<td>
						<label>
							<input type="checkbox" name="remove_data_on_uninstall" value="1" <?php checked( $remove_data ); ?>>
							Hapus seluruh tabel database (segmen, fragmen, data peserta) dan pengaturan saat plugin di-uninstall
						</label>
						<p class="description">Biarkan nonaktif agar data peserta dan riwayat acara tetap aman jika plugin dihapus sementara.</p>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Admin POST Handlers
	// -------------------------------------------------------------------------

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
				'sort_order'   => isset( $_POST['sort_order'] ) ? (int) wp_unslash( $_POST['sort_order'] ) : 0,
			) + self::posted_seo_fields()
		);

		$base = admin_url( 'admin.php?page=' . self::SERIES_SLUG );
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
				'id'                    => $id,
				'series_id'             => isset( $_POST['series_id'] ) ? absint( $_POST['series_id'] ) : 0,
				'name'                  => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'slug'                  => isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'description'           => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'event_date'            => isset( $_POST['event_date'] ) ? wp_unslash( $_POST['event_date'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'start_time'            => isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'end_time'              => isset( $_POST['end_time'] ) ? wp_unslash( $_POST['end_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'venue'                 => isset( $_POST['venue'] ) ? wp_unslash( $_POST['venue'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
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
			) + self::posted_seo_fields()
		);

		if ( is_wp_error( $result ) ) {
			$back = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' . ( $id > 0 ? '&id=' . $id : '' ) );
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $back ) );
			exit;
		}

		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $result );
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
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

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
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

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
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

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

	/**
	 * Save plugin settings for the active tab (administrators only).
	 *
	 * Merges only the submitted tab's keys into the existing option array so
	 * saving one tab never overwrites settings managed on other tabs.
	 *
	 * @return void
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_settings' );

		$tabs     = self::settings_tabs();
		$tab      = isset( $_POST['settings_tab'] ) ? sanitize_key( wp_unslash( $_POST['settings_tab'] ) ) : 'general';
		$tab      = isset( $tabs[ $tab ] ) ? $tab : 'general';
		$settings = Penalis_Event_Schema::settings();
		$defaults = Penalis_Event_Schema::default_settings();

		switch ( $tab ) {
			case 'general':
				$settings['home_heading']        = isset( $_POST['home_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['home_heading'] ) ) : $defaults['home_heading'];
				$settings['home_description']    = isset( $_POST['home_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['home_description'] ) ) : '';
				$settings['instagram_url']       = Penalis_Event_Policy::sanitize_link_path_or_url(
					isset( $_POST['instagram_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['instagram_url'] ) ) ) : '',
					''
				);
				$settings['default_og_image_id'] = isset( $_POST['default_og_image_id'] ) ? absint( $_POST['default_og_image_id'] ) : 0;
				$settings['brand_logo_id']       = isset( $_POST['brand_logo_id'] ) ? absint( $_POST['brand_logo_id'] ) : 0;
				$settings['brand_icon_id']       = isset( $_POST['brand_icon_id'] ) ? absint( $_POST['brand_icon_id'] ) : 0;
				$settings = array_replace( $settings, self::posted_seo_fields( 'home_' ) );
				break;

			case 'support':
				$settings['support_section_heading'] = isset( $_POST['support_section_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['support_section_heading'] ) ) : $defaults['support_section_heading'];
				$settings['donation_enabled']        = ! empty( $_POST['donation_enabled'] );
				$settings['donation_on_ticket']      = ! empty( $_POST['donation_on_ticket'] );
				$settings['qris_attachment_id']      = isset( $_POST['qris_attachment_id'] ) ? absint( $_POST['qris_attachment_id'] ) : 0;
				$settings['donation_heading']        = isset( $_POST['donation_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['donation_heading'] ) ) : $defaults['donation_heading'];
				$settings['donation_description']    = isset( $_POST['donation_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['donation_description'] ) ) : '';
				$settings['donation_dialog_lead']    = isset( $_POST['donation_dialog_lead'] ) ? sanitize_textarea_field( wp_unslash( $_POST['donation_dialog_lead'] ) ) : $defaults['donation_dialog_lead'];
				$settings['volunteer_enabled']       = ! empty( $_POST['volunteer_enabled'] );
				$settings['volunteer_heading']       = isset( $_POST['volunteer_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['volunteer_heading'] ) ) : $defaults['volunteer_heading'];
				$settings['volunteer_description']   = isset( $_POST['volunteer_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['volunteer_description'] ) ) : '';
				$settings['volunteer_button_label']  = isset( $_POST['volunteer_button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['volunteer_button_label'] ) ) : $defaults['volunteer_button_label'];
				$settings['volunteer_url']           = isset( $_POST['volunteer_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['volunteer_url'] ) ) ) : '';
				break;

			case 'registration':
				$settings['show_email_field']   = ! empty( $_POST['show_email_field'] );
				$settings['privacy_url']        = Penalis_Event_Policy::sanitize_link_path_or_url(
					isset( $_POST['privacy_url'] ) ? sanitize_text_field( wp_unslash( $_POST['privacy_url'] ) ) : '',
					$defaults['privacy_url']
				);
				$settings['terms_url']          = Penalis_Event_Policy::sanitize_link_path_or_url(
					isset( $_POST['terms_url'] ) ? sanitize_text_field( wp_unslash( $_POST['terms_url'] ) ) : '',
					''
				);
				$settings['default_capacity']   = max( 1, min( 5000, isset( $_POST['default_capacity'] ) ? absint( $_POST['default_capacity'] ) : (int) $defaults['default_capacity'] ) );
				$settings['ticket_code_prefix'] = Penalis_Event_Policy::normalize_ticket_prefix(
					isset( $_POST['ticket_code_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['ticket_code_prefix'] ) ) : $defaults['ticket_code_prefix']
				);
				$settings['default_categories'] = Penalis_Event_Policy::parse_categories(
					isset( $_POST['default_categories'] ) ? wp_unslash( $_POST['default_categories'] ) : '' // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				);
				break;

			case 'security':
				$settings['register_rate_limit']  = max( 1, min( 500, isset( $_POST['register_rate_limit'] ) ? absint( $_POST['register_rate_limit'] ) : (int) $defaults['register_rate_limit'] ) );
				$settings['register_rate_window'] = max( 1, min( 1440, isset( $_POST['register_rate_window'] ) ? absint( $_POST['register_rate_window'] ) : (int) $defaults['register_rate_window'] ) );
				$settings['checkin_rate_limit']   = max( 10, min( 2000, isset( $_POST['checkin_rate_limit'] ) ? absint( $_POST['checkin_rate_limit'] ) : (int) $defaults['checkin_rate_limit'] ) );
				$settings['checkin_rate_window']  = max( 1, min( 60, isset( $_POST['checkin_rate_window'] ) ? absint( $_POST['checkin_rate_window'] ) : (int) $defaults['checkin_rate_window'] ) );
				$settings['trusted_proxies']      = Penalis_Event_Policy::sanitize_trusted_proxies(
					isset( $_POST['trusted_proxies'] ) ? sanitize_textarea_field( wp_unslash( $_POST['trusted_proxies'] ) ) : ''
				);

				update_option(
					Penalis_Event_Schema::OPTION_REMOVE_DATA,
					! empty( $_POST['remove_data_on_uninstall'] ) ? '1' : '0',
					false
				);
				break;
		}

		update_option( Penalis_Event_Schema::OPTION_SETTINGS, $settings, false );

		wp_safe_redirect( add_query_arg( 'pe_notice', 'settings_saved', self::settings_tab_url( $tab ) ) );
		exit;
	}

	/**
	 * Reset rate-limit and trusted-proxy settings to canonical defaults.
	 *
	 * @return void
	 */
	public static function handle_reset_security_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_reset_security_settings' );

		$settings = Penalis_Event_Schema::settings();
		$defaults = Penalis_Event_Schema::default_settings();

		$settings['register_rate_limit']  = $defaults['register_rate_limit'];
		$settings['register_rate_window'] = $defaults['register_rate_window'];
		$settings['checkin_rate_limit']   = $defaults['checkin_rate_limit'];
		$settings['checkin_rate_window']  = $defaults['checkin_rate_window'];
		$settings['trusted_proxies']      = $defaults['trusted_proxies'];

		update_option( Penalis_Event_Schema::OPTION_SETTINGS, $settings, false );

		wp_safe_redirect( add_query_arg( 'pe_notice', 'security_reset', self::settings_tab_url( 'security' ) ) );
		exit;
	}

	/**
	 * Render admin success/error notice banners from query parameters.
	 *
	 * @return void
	 */
	private static function render_notices() {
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
