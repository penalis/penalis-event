<?php
/**
 * Public Digital QR Ticket template (`/event/t/<token>/`).
 *
 * Security invariant: only renders minimal ticket info (never phone, email, or notes).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$ticket    = isset( $ctx['ticket'] ) && is_array( $ctx['ticket'] ) ? $ctx['ticket'] : null;
$is_cancel = $ticket && Penalis_Event_Policy::REG_CANCELLED === $ticket['registration_status'];

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<div class="pe-narrow<?php echo $ticket && ! $is_cancel ? ' pe-ticket-page' : ''; ?>">
			<?php if ( $not_found || ! $ticket ) : ?>
				<div class="pe-empty-card">
					<h1>Tiket Tidak Ditemukan</h1>
					<p class="pe-muted">Tautan tiket tidak valid atau sudah tidak tersedia. Jika kamu sudah mendaftar, cukup sebutkan nama dan nomor HP ke panitia saat hadir di lokasi.</p>
					<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Daftar Event</a>
				</div>
			<?php else : ?>
				<?php
				$reg_status  = (string) $ticket['registration_status'];
				$is_checked  = Penalis_Event_Policy::REG_CHECKED_IN === $reg_status;
				$date_label        = Penalis_Event_Policy::format_indonesian_date( (string) ( $ticket['event_date'] ?? '' ) );
				$ticket_date_label = Penalis_Event_Policy::format_short_indonesian_date( (string) ( $ticket['event_date'] ?? '' ) );
				$time_label        = Penalis_Event_Policy::format_time_range( (string) ( $ticket['start_time'] ?? '' ), (string) ( $ticket['end_time'] ?? '' ) );
				$ticket_url  = (string) ( $ctx['ticket_url'] ?? '' );
				$edition_url = Penalis_Event_Frontend::edition_url( (string) $ticket['series_slug'], (string) $ticket['edition_slug'] );
				$ig_raw      = ltrim( trim( (string) ( $ticket['instagram'] ?? '' ) ), '@' );
				$ig_display  = '' !== $ig_raw ? '@' . $ig_raw : '';

				$status_badge_map = array(
					Penalis_Event_Policy::REG_CONFIRMED  => 'Tiket Valid',
					Penalis_Event_Policy::REG_CHECKED_IN => 'Sudah Check-in',
					Penalis_Event_Policy::REG_CANCELLED  => 'Dibatalkan',
				);
				$status_badge_label = isset( $status_badge_map[ $reg_status ] )
					? $status_badge_map[ $reg_status ]
					: Penalis_Event_Policy::registration_status_label( $reg_status );

				$tpl_id          = (int) ( $ticket['invitation_template_id'] ?? 0 );
				$custom_template = null;
				if ( $tpl_id > 0 && wp_attachment_is_image( $tpl_id ) ) {
					$tpl_full = wp_get_attachment_image_url( $tpl_id, 'full' );
					if ( is_string( $tpl_full ) && '' !== $tpl_full ) {
						$tpl_thumb       = wp_get_attachment_image_url( $tpl_id, 'thumbnail' );
						$custom_template = array(
							'imageUrl' => $tpl_full,
							'thumbUrl' => is_string( $tpl_thumb ) && '' !== $tpl_thumb ? $tpl_thumb : $tpl_full,
							'config'   => Penalis_Event_Policy::sanitize_invitation_config( $ticket['invitation_config'] ?? null ),
						);
					}
				}

				$brand_logo_url = Penalis_Event_Schema::brand_logo_url();
				$brand_icon_url = Penalis_Event_Schema::brand_icon_url();

				$ticket_payload = array(
					'ticketUrl'          => $ticket_url,
					'editionUrl'         => $edition_url,
					'ticketCode'         => (string) $ticket['ticket_code'],
					'seriesName'         => (string) $ticket['series_name'],
					'editionName'        => (string) $ticket['edition_name'],
					'participantName'    => (string) $ticket['name'],
					'instagram'          => $ig_display,
					'attendanceCategory' => (string) $ticket['attendance_category'],
					'dateLabel'          => $ticket_date_label,
					'shareDateLabel'     => $date_label,
					'timeLabel'          => $time_label,
					'venue'              => (string) ( $ticket['venue'] ?? '' ),
					'status'             => $reg_status,
					'statusLabel'        => strtoupper( $status_badge_label ),
					'logoUrl'            => $brand_logo_url,
					'iconUrl'            => $brand_icon_url,
					'customTemplate'     => $custom_template,
				);
				?>

				<?php if ( $is_cancel ) : ?>
					<div class="pe-alert pe-alert--danger pe-ticket-notice pe-ticket-notice--top" role="status">
						<strong>Tiket Dibatalkan:</strong> Registrasi ini telah dibatalkan oleh panitia dan tidak lagi berlaku untuk check-in.
					</div>
				<?php elseif ( ! $is_checked ) : ?>
					<p class="pe-ticket-welcome" id="pe-ticket-welcome" hidden>
						<?php echo esc_html( sprintf( 'Sampai jumpa di %1$s, %2$s!', $ticket['series_name'], $ticket['name'] ) ); ?>
					</p>
				<?php endif; ?>

				<div class="pe-ticket-layout<?php echo $is_cancel ? '' : ' pe-ticket-layout--with-invitation'; ?>">
					<div class="pe-ticket-column">
						<div class="pe-ticket-stage">
							<article class="pe-ticket-card <?php echo $is_cancel ? 'pe-ticket-card--cancelled' : ''; ?>" aria-label="E-Ticket Penalis">
								<header class="pe-ticket-card__header">
									<div class="pe-ticket-card__brand">
										<div class="pe-ticket-card__brand-mark">
											<img src="<?php echo esc_url( $brand_logo_url ); ?>" alt="Penalis" class="pe-ticket-card__logo">
											<span class="pe-ticket-card__subbrand">E-TICKET</span>
										</div>
										<span class="pe-ticket-status pe-ticket-status--<?php echo esc_attr( $reg_status ); ?>">
											<span class="pe-ticket-status__dot" aria-hidden="true"></span>
											<span><?php echo esc_html( $status_badge_label ); ?></span>
										</span>
									</div>
									<h1 class="pe-ticket-card__series-title"><?php echo esc_html( (string) $ticket['series_name'] ); ?></h1>
									<p class="pe-ticket-card__edition"><?php echo esc_html( (string) $ticket['edition_name'] ); ?></p>
								</header>

								<div class="pe-ticket-tear" aria-hidden="true">
									<span class="pe-ticket-tear__line"></span>
								</div>

								<div class="pe-ticket-card__info">
									<div class="pe-ticket-attendee">
										<span class="pe-ticket-label">Nama</span>
										<p class="pe-ticket-attendee__name"><?php echo esc_html( (string) $ticket['name'] ); ?></p>
										<?php if ( '' !== $ig_display ) : ?>
											<p class="pe-ticket-attendee__handle"><?php echo esc_html( $ig_display ); ?></p>
										<?php endif; ?>
									</div>

									<dl class="pe-ticket-meta-grid">
										<div class="pe-ticket-meta-item">
											<dt class="pe-ticket-label">Hadir Sebagai</dt>
											<dd class="pe-ticket-meta-value"><?php echo esc_html( (string) $ticket['attendance_category'] ); ?></dd>
										</div>
										<div class="pe-ticket-meta-item">
											<dt class="pe-ticket-label">Tanggal</dt>
											<dd class="pe-ticket-meta-value"><?php echo esc_html( '' !== $ticket_date_label ? $ticket_date_label : 'Menyusul' ); ?></dd>
										</div>
										<?php if ( '' !== $time_label ) : ?>
											<div class="pe-ticket-meta-item">
												<dt class="pe-ticket-label">Waktu</dt>
												<dd class="pe-ticket-meta-value"><?php echo esc_html( $time_label ); ?></dd>
											</div>
										<?php endif; ?>
										<?php if ( ! empty( $ticket['venue'] ) ) : ?>
											<div class="pe-ticket-meta-item">
												<dt class="pe-ticket-label">Lokasi</dt>
												<dd class="pe-ticket-meta-value"><?php echo esc_html( (string) $ticket['venue'] ); ?></dd>
											</div>
										<?php endif; ?>
									</dl>
								</div>

								<div class="pe-ticket-tear" aria-hidden="true">
									<span class="pe-ticket-tear__line"></span>
								</div>

								<div class="pe-ticket-card__stub">
									<div class="pe-ticket-qr-frame">
										<canvas id="pe-ticket-qr-canvas" width="212" height="212" aria-label="QR Code Tiket <?php echo esc_attr( (string) $ticket['ticket_code'] ); ?>"></canvas>
									</div>
									<p class="pe-ticket-scan-hint">Pindai saat check-in</p>
									<div class="pe-ticket-id-box">
										<span class="pe-ticket-id-box__label">ID Tiket</span>
										<p class="pe-ticket-code"><?php echo esc_html( (string) $ticket['ticket_code'] ); ?></p>
									</div>
								</div>
							</article>
						</div>

						<div class="pe-ticket-actions-wrap">
							<button type="button" class="pe-btn pe-btn--primary" id="pe-download-ticket-btn" <?php disabled( $is_cancel ); ?>>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
									<polyline points="7 10 12 15 17 10" />
									<line x1="12" y1="15" x2="12" y2="3" />
								</svg>
								<span>Unduh E-Ticket (PNG)</span>
							</button>
							<div class="pe-ticket-subactions">
								<button type="button" class="pe-btn pe-btn--ghost pe-btn--sm" id="pe-copy-ticket-link-btn">
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
										<rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
										<path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
									</svg>
									<span>Salin Tautan Tiket</span>
								</button>
								<span class="pe-ticket-subactions__dot" aria-hidden="true">&middot;</span>
								<a class="pe-btn pe-btn--ghost pe-btn--sm" href="<?php echo esc_url( $edition_url ); ?>">
									<span>Detail Acara</span>
								</a>
							</div>
							<p class="pe-ticket-feedback" id="pe-ticket-feedback" aria-live="polite"></p>
						</div>

						<?php if ( $is_checked ) : ?>
							<div class="pe-alert pe-alert--success pe-ticket-notice" role="status">
								<strong>Sudah Check-in:</strong> Kehadiran kamu telah tercatat oleh panitia. Selamat menikmati acara!
							</div>
						<?php elseif ( ! $is_cancel ) : ?>
							<div class="pe-alert pe-alert--info pe-ticket-notice" role="status">
								<strong>Tiket Aktif:</strong> Simpan tautan halaman ini atau unduh gambar tiket (PNG) untuk ditunjukkan ke panitia saat registrasi ulang di lokasi.
							</div>
						<?php endif; ?>
					</div>

					<?php if ( ! $is_cancel ) : ?>
						<section class="pe-card pe-ticket-invitation" aria-labelledby="pe-ticket-invitation-title">
							<h2 id="pe-ticket-invitation-title">Undangan Personal</h2>
							<p class="pe-muted">Bagikan undangan ini. Simpan QR e-ticket untuk check-in.</p>
							<div class="pe-ticket-invitation__preview" id="pe-ticket-invitation-preview" aria-busy="true">
								<canvas id="pe-ticket-invitation-canvas" width="1080" height="1920" role="img" aria-label="<?php echo esc_attr( sprintf( 'Undangan %1$s untuk %2$s', $ticket['series_name'], $ticket['name'] ) ); ?>" hidden></canvas>
							</div>
							<p class="pe-muted" id="pe-ticket-invitation-error" role="status" hidden>Pratinjau undangan gagal dimuat. Coba buka Bagikan Undangan.</p>
							<button type="button" class="pe-btn pe-btn--accent-soft" id="pe-open-share-card-btn" disabled>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<circle cx="18" cy="5" r="3" />
									<circle cx="6" cy="12" r="3" />
									<circle cx="18" cy="19" r="3" />
									<line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
									<line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
								</svg>
								<span>Bagikan Undangan</span>
							</button>
						</section>
					<?php endif; ?>
				</div>

				<script type="application/json" id="penalis-event-ticket-data"><?php echo wp_json_encode( $ticket_payload ); ?></script>

				<?php require PENALIS_EVENT_DIR . 'templates/partials/donation-modal.php'; ?>
			<?php endif; ?>
		</div>
	</main>
</div>
<?php
get_footer();
