<?php
/**
 * WordPress Dashboard widget module for Penalis Event.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Penalis Event overview widget on `/wp-admin/index.php`.
 */
final class Penalis_Event_Admin_Widget {

	/**
	 * Register the Penalis Event overview widget on the main WP Dashboard.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! function_exists( 'wp_add_dashboard_widget' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'penalis_event_overview_widget',
			'Penalis Event — Agenda & Peserta',
			array( 'Penalis_Event_Admin', 'render_dashboard_widget' )
		);
	}

	/**
	 * Scoped CSS for the Penalis Event WP Dashboard widget.
	 *
	 * @return string
	 */
	public static function dashboard_widget_css() {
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
	public static function render() {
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
				<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Baru</a>
			</div>
		<?php else : ?>
			<?php foreach ( $featured as $edition ) : ?>
				<?php
				$eff        = (string) ( $edition['effective_status'] ?? $edition['status'] );
				$stats      = Penalis_Event_Repository::edition_stats( $edition );
				$pct        = $stats['capacity'] > 0 ? min( 100, (int) round( ( $stats['registered'] / $stats['capacity'] ) * 100 ) ) : 0;
				$detail_url = admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] );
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::MENU_SLUG ) ); ?>">Semua Event</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::SERIES_SLUG ) ); ?>">Segmen Event</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::SCANNER_SLUG ) ); ?>">Scanner Check-in &rarr;</a>
		</div>
		<?php
	}
}
