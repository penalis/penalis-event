<?php
/**
 * Staff-only Venue QR Check-in Scanner template (`/event/check-in/`).
 *
 * Uses the full-width 1280px Penalis container with a Senator/Panitia header
 * and a 2-column workspace (QR scanner + live verification on the left;
 * manual fallback + session scan history on the right).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$forbidden = ! empty( $ctx['forbidden'] );
$user      = wp_get_current_user();

get_header();
?>
<div class="penalis-event-root pe-root--senator">
	<main id="primary" class="pe-container">
		<?php if ( $forbidden ) : ?>
			<div class="pe-narrow">
				<div class="pe-empty-card">
					<h1>Akses Khusus Panitia</h1>
					<p class="pe-muted">Halaman scanner check-in hanya dapat digunakan oleh akun Editor atau Administrator Penalis.</p>
					<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Kembali ke Event Penalis</a>
				</div>
			</div>
		<?php else : ?>
			<?php
			$checkin_payload = array(
				'endpoint'       => rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/checkin' ),
				'manualEndpoint' => rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/checkin/manual' ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
			);
			?>
			<header class="pe-home-header pe-checkin-header">
				<div class="pe-checkin-header__main">
					<div class="pe-checkin-title-row">
						<h1 class="pe-hero__title">Scanner Check-in</h1>
						<span class="pe-role-chip">
							<span class="pe-role-chip__dot" aria-hidden="true"></span>
							<span>Panitia &middot; <?php echo esc_html( $user->display_name ); ?></span>
						</span>
					</div>
					<p class="pe-hero__subtitle">Pindai QR Code e-ticket dengan kamera atau scanner USB untuk mencatat kehadiran.</p>
				</div>

				<div class="pe-checkin-header__actions">
					<a class="pe-btn pe-btn--secondary pe-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=penalis-event' ) ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<rect x="3" y="3" width="7" height="7" />
							<rect x="14" y="3" width="7" height="7" />
							<rect x="14" y="14" width="7" height="7" />
							<rect x="3" y="14" width="7" height="7" />
						</svg>
						<span>Kelola di WP Admin</span>
					</a>
				</div>
			</header>

			<div class="pe-checkin-layout">
				<div class="pe-checkin-main">
					<section class="pe-card pe-scanner-card" aria-label="Pemindai QR">
						<div class="pe-scanner-modes" role="group" aria-label="Mode pemindaian">
							<button type="button" class="pe-btn pe-btn--secondary pe-btn--sm" id="pe-mode-camera" aria-controls="pe-camera-panel" aria-pressed="true" disabled>Kamera</button>
							<button type="button" class="pe-btn pe-btn--secondary pe-btn--sm" id="pe-mode-usb" aria-controls="pe-usb-panel" aria-pressed="false" disabled>Scanner USB</button>
						</div>
						<div id="pe-camera-panel">
							<div class="pe-scanner-viewport">
								<video id="pe-scanner-video" class="pe-scanner-video" playsinline muted></video>
								<div class="pe-scanner-frame" aria-hidden="true"></div>
							</div>
							<div class="pe-scanner-controls">
								<button type="button" class="pe-btn pe-btn--senator" id="pe-scanner-toggle-btn" disabled>Aktifkan Kamera</button>
								<select id="pe-camera-select" class="pe-select-inline" aria-label="Pilih kamera" hidden></select>
							</div>
						</div>
						<div id="pe-usb-panel" hidden>
							<p class="pe-muted" id="pe-usb-hint">Gunakan mode USB HID keyboard dengan Enter setelah scan. Pilih kolom di bawah, lalu arahkan QR Code e-ticket ke scanner. Jika alat tidak mengirim Enter, klik Verifikasi Tiket.</p>
							<form id="pe-usb-checkin-form" class="pe-manual-form" method="post">
								<label for="pe-usb-ticket" class="pe-sr-only">Hasil scan QR e-ticket</label>
								<input id="pe-usb-ticket" type="text" required autocomplete="off" autocapitalize="off" spellcheck="false" aria-describedby="pe-usb-hint" placeholder="Hasil scan QR e-ticket">
								<button type="submit" class="pe-btn pe-btn--senator" id="pe-usb-submit" disabled>Verifikasi Tiket</button>
							</form>
						</div>

						<p class="pe-scanner-status" id="pe-scanner-status" role="status" aria-live="polite">
							Kamera nonaktif. Klik Aktifkan Kamera untuk mulai memindai.
						</p>

						<div id="pe-checkin-result" class="pe-checkin-result" role="status" aria-live="assertive" hidden></div>
					</section>
				</div>

				<aside class="pe-checkin-aside">
					<section class="pe-card pe-manual-card" aria-labelledby="pe-manual-heading">
						<h2 id="pe-manual-heading" class="pe-manual-card__title">Input Manual</h2>
						<p class="pe-muted pe-manual-card__lead">Masukkan ID Tiket jika QR Code gagal dipindai. Jika ID tidak terbaca atau tiket tidak ditemukan, cari peserta di WP Admin.</p>
						<form id="pe-manual-checkin-form" class="pe-manual-form" method="post">
							<label for="pe-manual-ticket-code" class="pe-sr-only">ID Tiket</label>
							<input id="pe-manual-ticket-code" name="ticket_code" type="text" required maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ID Tiket">
							<button type="submit" class="pe-btn pe-btn--senator" id="pe-manual-submit-btn" disabled>Cari Tiket</button>
						</form>
						<div id="pe-manual-result" class="pe-checkin-result" role="status" tabindex="-1" hidden></div>
						<div id="pe-manual-actions" class="pe-manual-actions" hidden>
							<button type="button" class="pe-btn pe-btn--senator pe-btn--full" id="pe-manual-confirm-btn">Konfirmasi Check-in</button>
						</div>
					</section>

					<section class="pe-card pe-history-card" aria-labelledby="pe-history-heading">
						<div class="pe-history-card__header">
							<h2 id="pe-history-heading" class="pe-manual-card__title">Riwayat Check-in Sesi Ini</h2>
							<span class="pe-badge pe-badge--neutral" id="pe-history-count">0 percobaan</span>
						</div>
						<ul id="pe-history-list" class="pe-history-list">
							<li class="pe-history-empty">Belum ada percobaan check-in pada sesi ini.</li>
						</ul>
					</section>
				</aside>
			</div>

			<script type="application/json" id="penalis-event-checkin-data"><?php echo wp_json_encode( $checkin_payload ); ?></script>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
