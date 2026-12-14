<?php
/**
 * Public Event Fragment & Registration template (`/event/<segment-slug>/<fragment-slug>/`).
 *
 * Uses the shared 1280px Penalis container with a full-width editorial header,
 * compact SVG schedule meta, clean borderless description column, and a sticky
 * registration / post-event sidebar card.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$edition   = isset( $ctx['edition'] ) && is_array( $ctx['edition'] ) ? $ctx['edition'] : null;
$stats     = isset( $ctx['stats'] ) && is_array( $ctx['stats'] ) ? $ctx['stats'] : array();
$settings  = Penalis_Event_Schema::settings();

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<?php if ( $not_found || ! $edition ) : ?>
			<div class="pe-empty-card">
				<h1>Acara Tidak Ditemukan</h1>
				<p class="pe-muted">Tautan acara yang kamu buka tidak tersedia atau belum dipublikasikan.</p>
				<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Semua Event</a>
			</div>
		<?php else : ?>
			<?php
			$manual_status  = (string) $edition['status'];
			$edition_status = (string) ( $edition['effective_status'] ?? Penalis_Event_Policy::effective_status( $edition ) );
			$status_label   = Penalis_Event_Policy::edition_status_label( $edition_status );
			$is_open        = Penalis_Event_Policy::STATUS_OPEN === $edition_status && (int) ( $stats['available'] ?? 0 ) > 0;
			$is_finished    = Penalis_Event_Policy::STATUS_FINISHED === $edition_status;
			$is_full        = Penalis_Event_Policy::STATUS_FULL === $edition_status;
			$is_soon        = Penalis_Event_Policy::STATUS_COMING_SOON === $edition_status;
			$is_scheduled   = Penalis_Event_Policy::STATUS_SCHEDULED === $edition_status;
			$is_deadline    = Penalis_Event_Policy::STATUS_CLOSED === $edition_status && Penalis_Event_Policy::is_closed_by_deadline( $edition );
			$open_at_wib    = Penalis_Event_Policy::format_wib_datetime( $edition['registration_open_at'] ?? null );
			$date_label     = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
			$time_label     = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
			$venue          = trim( (string) ( $edition['venue'] ?? '' ) );
			$display_date   = '' !== $date_label ? $date_label : ( $is_soon ? 'TBA' : '' );
			$display_venue  = '' !== $venue ? $venue : ( $is_soon ? 'TBA' : '' );
			$thumb_url      = trim( (string) ( $edition['thumbnail_url'] ?? '' ) );
			$capacity       = max( 1, (int) ( $stats['capacity'] ?? $edition['capacity'] ) );
			$registered     = min( $capacity, (int) ( $stats['registered'] ?? $edition['registration_count'] ) );
			$available      = max( 0, (int) ( $stats['available'] ?? ( $capacity - $registered ) ) );
			$pct            = (int) round( ( $registered / $capacity ) * 100 );
			$categories     = is_array( $edition['attendance_categories'] ) ? $edition['attendance_categories'] : Penalis_Event_Policy::default_attendance_categories();
			$privacy_url    = ! empty( $settings['privacy_url'] ) ? (string) $settings['privacy_url'] : '/kebijakan-privasi/';
			$terms_url      = trim( (string) ( $settings['terms_url'] ?? '' ) );
			$segment_url    = Penalis_Event_Frontend::series_url( (string) $edition['series_slug'] );

			$seg_name   = trim( (string) $edition['series_name'] );
			$ed_name    = trim( (string) $edition['name'] );
			$full_title = ( '' !== $seg_name && 0 === stripos( $ed_name, $seg_name ) )
				? $ed_name
				: trim( $seg_name . ' ' . $ed_name );

			$rev_url      = trim( (string) ( $edition['review_url'] ?? '' ) );
			$doc_url      = trim( (string) ( $edition['documentation_url'] ?? '' ) );
			$site_host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			$rev_host     = '' !== $rev_url ? (string) wp_parse_url( $rev_url, PHP_URL_HOST ) : '';
			$rev_external = '' !== $rev_host && strtolower( $rev_host ) !== strtolower( $site_host );
			$desc_html    = trim( (string) ( $edition['description'] ?? '' ) );
			$seg_desc     = trim( (string) ( $edition['series_description'] ?? '' ) );
			?>

			<?php if ( Penalis_Event_Policy::STATUS_DRAFT === $manual_status ) : ?>
				<div class="pe-alert pe-alert--warning" role="status">
					<strong>Pratinjau Draft:</strong> Halaman ini hanya terlihat oleh panitia yang sedang login. Ubah status menjadi <em>Coming Soon</em> atau <em>Pendaftaran Dibuka</em> di WP Admin agar dapat diakses publik.
				</div>
			<?php endif; ?>

			<header class="pe-home-header pe-edition-header">
				<h1 class="pe-hero__title"><?php echo esc_html( $full_title ); ?></h1>

				<?php if ( '' !== $display_date || '' !== $time_label || '' !== $display_venue ) : ?>
					<ul class="pe-edition-meta" aria-label="Jadwal dan lokasi acara">
						<?php if ( '' !== $display_date ) : ?>
							<li class="pe-edition-meta__item">
								<svg class="pe-edition-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
									<line x1="16" y1="2" x2="16" y2="6" />
									<line x1="8" y1="2" x2="8" y2="6" />
									<line x1="3" y1="10" x2="21" y2="10" />
								</svg>
								<span><?php echo esc_html( $display_date ); ?></span>
							</li>
						<?php endif; ?>
						<?php if ( '' !== $time_label ) : ?>
							<li class="pe-edition-meta__item">
								<svg class="pe-edition-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<circle cx="12" cy="12" r="10" />
									<polyline points="12 6 12 12 16 14" />
								</svg>
								<span><?php echo esc_html( $time_label ); ?></span>
							</li>
						<?php endif; ?>
						<?php if ( '' !== $display_venue ) : ?>
							<li class="pe-edition-meta__item">
								<svg class="pe-edition-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
									<circle cx="12" cy="10" r="3" />
								</svg>
								<span><?php echo esc_html( $display_venue ); ?></span>
							</li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>

				<?php if ( Penalis_Event_Policy::STATUS_DRAFT !== $manual_status ) : ?>
					<div class="pe-edition-registration">
						<?php if ( $is_open ) : ?>
							<a class="pe-btn pe-btn--primary pe-btn--full" href="#pendaftaran">Daftar Sekarang</a>
						<?php else : ?>
							<span class="pe-badge pe-badge--<?php echo esc_attr( $edition_status ); ?>"><?php echo esc_html( $status_label ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</header>

			<div class="pe-edition-layout">
				<div class="pe-edition-main">
					<?php if ( '' !== $thumb_url ) : ?>
						<figure class="pe-edition-media">
							<img
								src="<?php echo esc_url( $thumb_url ); ?>"
								alt="<?php echo esc_attr( $full_title ); ?>"
								class="pe-edition-media__img"
							>
						</figure>
					<?php endif; ?>

					<section class="pe-edition-about" aria-labelledby="pe-about-heading">
						<h2 id="pe-about-heading" class="pe-edition-section-title">Tentang Acara</h2>
						<?php if ( '' !== $desc_html ) : ?>
							<div class="pe-prose">
								<?php echo wp_kses_post( wpautop( $desc_html ) ); ?>
							</div>
						<?php elseif ( '' !== $seg_desc ) : ?>
							<div class="pe-prose">
								<p><?php echo nl2br( esc_html( $seg_desc ) ); ?></p>
							</div>
						<?php else : ?>
							<p class="pe-muted">Agenda luring Komunitas Penalis. Detail susunan acara akan diumumkan melalui akun resmi <?php echo Penalis_Event_Frontend::instagram_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>.</p>
						<?php endif; ?>
					</section>

					<?php require PENALIS_EVENT_DIR . 'templates/partials/support-section.php'; ?>
				</div>

				<aside id="pendaftaran" class="pe-edition-aside" tabindex="-1" aria-labelledby="pe-register-heading">
					<?php if ( $is_open || $is_full ) : ?>
						<?php
						$occupied_label = sprintf( $is_open ? '%1$d dari %2$d terisi' : '%1$d dari %2$d slot terisi', $registered, $capacity );
						$deadline_local = $is_open ? Penalis_Event_Policy::utc_to_wib_input( $edition['registration_close_at'] ?? null ) : '';
						?>
						<div class="pe-card pe-registration-quota">
							<div class="pe-capacity__row">
								<?php if ( $is_open ) : ?>
									<strong><?php echo esc_html( sprintf( 'Sisa %d slot', $available ) ); ?></strong>
									<span><?php echo esc_html( $occupied_label ); ?></span>
								<?php else : ?>
									<strong><?php echo esc_html( $occupied_label ); ?></strong>
								<?php endif; ?>
							</div>
							<div class="pe-progress" role="progressbar" aria-label="Kuota peserta" aria-valuetext="<?php echo esc_attr( $occupied_label ); ?>" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
								<div class="pe-progress__bar" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
							</div>
							<?php if ( '' !== $deadline_local ) : ?>
								<?php list( $deadline_date, $deadline_time ) = explode( 'T', $deadline_local, 2 ); ?>
								<p class="pe-registration-quota__deadline">
									Batas pendaftaran
									<time datetime="<?php echo esc_attr( $deadline_local . '+07:00' ); ?>">
										<?php echo esc_html( Penalis_Event_Policy::format_short_indonesian_date( $deadline_date ) ); ?>
										<span class="pe-registration-quota__deadline-clock">&middot; <?php echo esc_html( $deadline_time ); ?> WIB</span>
									</time>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<section class="pe-card pe-register-card">
						<div class="pe-register-card__head">
							<h2 id="pe-register-heading" class="pe-register-card__title">
								<?php if ( $is_open ) : ?>
									Pendaftaran Peserta
								<?php elseif ( $is_finished ) : ?>
									Acara Selesai
								<?php else : ?>
									Info Pendaftaran
								<?php endif; ?>
							</h2>
							<span class="pe-badge pe-badge--<?php echo esc_attr( $edition_status ); ?>">
								<?php echo esc_html( $status_label ); ?>
							</span>
						</div>

						<?php if ( $is_open ) : ?>
							<p class="pe-muted pe-register-card__lead">
								Isi data di bawah ini untuk registrasi dan mengamankan slot. Setelah mendaftar, e-ticket dan undangan akan langsung ditampilkan.
							</p>

							<form
								id="pe-register-form"
								class="pe-form"
								novalidate
								data-endpoint="<?php echo esc_url( rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/register' ) ); ?>"
								data-edition-id="<?php echo esc_attr( (string) $edition['id'] ); ?>"
								data-consent-error="<?php echo esc_attr( Penalis_Event_Policy::registration_consent_error( '' !== $terms_url ) ); ?>"
							>
								<div id="pe-form-alert" class="pe-alert pe-alert--danger" role="alert" hidden></div>

								<div class="pe-field">
									<label for="pe-name">Nama <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-name" name="name" type="text" required autocomplete="name" maxlength="120" placeholder="Contoh: Jaxson Denrophile">
									<p class="pe-field-error" id="pe-error-name" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-instagram">Username Instagram <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-instagram" name="instagram" type="text" required autocomplete="username" maxlength="80" placeholder="@username">
									<p class="pe-field-error" id="pe-error-instagram" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-phone">Nomor WhatsApp <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-phone" name="phone" type="tel" required autocomplete="tel" maxlength="25" placeholder="081234567890">
									<p class="pe-field-error" id="pe-error-phone" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-category">Hadir Sebagai <span class="pe-req" aria-hidden="true">*</span></label>
									<select id="pe-category" name="attendance_category" required>
										<?php foreach ( $categories as $attendance_category ) : ?>
											<option value="<?php echo esc_attr( $attendance_category ); ?>"><?php echo esc_html( $attendance_category ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="pe-field-error" id="pe-error-attendance_category" hidden></p>
								</div>

								<?php if ( ! empty( $settings['show_email_field'] ) ) : ?>
									<div class="pe-field">
										<label for="pe-email">Email <span class="pe-opt">(Opsional)</span></label>
										<input id="pe-email" name="email" type="email" autocomplete="email" maxlength="160" placeholder="nama@email.com">
										<p class="pe-field-error" id="pe-error-email" hidden></p>
									</div>
								<?php endif; ?>

								<div class="pe-field">
									<label for="pe-notes">Catatan <span class="pe-opt">(Opsional)</span></label>
									<textarea id="pe-notes" name="notes" rows="2" maxlength="300" placeholder="Pesan atau kebutuhan khusus untuk panitia..."></textarea>
								</div>

								<div class="pe-hp" aria-hidden="true">
									<label for="pe-website">Website</label>
									<input id="pe-website" name="website" type="text" tabindex="-1" autocomplete="off">
								</div>

								<div class="pe-checkbox">
									<input id="pe-consent" name="privacy_consent" type="checkbox" value="1" required>
									<label for="pe-consent">
										<?php if ( '' !== $terms_url ) : ?>
											Telah membaca dan menyetujui <a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener noreferrer">Ketentuan Layanan</a> dan <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a>.
										<?php else : ?>
											Telah membaca dan menyetujui <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a>.
										<?php endif; ?>
									</label>
								</div>
								<p class="pe-field-error" id="pe-error-privacy_consent" hidden></p>

								<button type="submit" class="pe-btn pe-btn--primary pe-btn--full pe-btn--lg" id="pe-submit-btn">
									Registrasi
								</button>
							</form>
						<?php elseif ( $is_finished ) : ?>
							<p class="pe-muted pe-register-card__lead">
								Acara ini telah terlaksana. Terima kasih kepada seluruh partisipan yang sudah hadir dan ikut meramaikan acara <?php echo esc_html( $seg_name ); ?> ini.
							</p>

							<?php if ( '' !== $rev_url || '' !== $doc_url ) : ?>
								<div class="pe-aside-actions">
									<?php if ( '' !== $rev_url ) : ?>
										<a
											class="pe-btn pe-btn--primary pe-btn--full"
											href="<?php echo esc_url( $rev_url ); ?>"
											<?php echo $rev_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
										>
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
												<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
												<polyline points="14 2 14 8 20 8" />
												<line x1="16" y1="13" x2="8" y2="13" />
												<line x1="16" y1="17" x2="8" y2="17" />
											</svg>
											<span>Baca Ulasan</span>
										</a>
									<?php endif; ?>
									<?php if ( '' !== $doc_url ) : ?>
										<a
											class="pe-btn pe-btn--secondary pe-btn--full"
											href="<?php echo esc_url( $doc_url ); ?>"
											target="_blank"
											rel="noopener noreferrer"
										>
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
												<rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
												<path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
												<line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
											</svg>
											<span>Dokumentasi (IG Highlights)</span>
										</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<a class="pe-btn pe-btn--ghost pe-btn--full pe-aside-back" href="<?php echo esc_url( $segment_url ); ?>">
								<span>Lihat Fragmen <?php echo esc_html( $seg_name ); ?> Lainnya</span>
							</a>
						<?php else : ?>
							<?php
							if ( $is_scheduled && '' !== $open_at_wib ) {
								$state_copy = array(
									'Pendaftaran Segera Dibuka',
									sprintf( 'Pendaftaran akan dibuka otomatis pada %s. Simpan halaman ini dan kembali saat waktu pendaftaran tiba.', $open_at_wib ),
								);
							} elseif ( $is_deadline ) {
								$close_at_wib = Penalis_Event_Policy::format_wib_datetime( $edition['registration_close_at'] ?? null );
								$state_copy   = array(
									'Waktu Pendaftaran Berakhir',
									'' !== $close_at_wib
										? sprintf( 'Pendaftaran acara ini telah berakhir pada %s. Sampai jumpa di agenda Penalis berikutnya!', $close_at_wib )
										: 'Waktu pendaftaran untuk acara ini telah berakhir. Sampai jumpa di agenda Penalis berikutnya!',
								);
							} else {
								$notice_map = array(
									Penalis_Event_Policy::STATUS_COMING_SOON => array( 'Coming Soon', 'Acara ini sedang dipersiapkan. Jadwal lengkap dan pendaftaran akan segera diumumkan.' ),
									Penalis_Event_Policy::STATUS_SCHEDULED   => array( 'Pendaftaran Segera Dibuka', 'Pendaftaran untuk acara ini belum dibuka. Pantau terus pengumuman resmi Penalis.' ),
									Penalis_Event_Policy::STATUS_FULL        => array( 'Kuota Penuh', 'Kuota peserta untuk acara ini telah terisi penuh. Sampai jumpa di agenda Penalis berikutnya!' ),
									Penalis_Event_Policy::STATUS_CLOSED      => array( 'Pendaftaran Ditutup', 'Pendaftaran untuk acara ini telah ditutup oleh panitia.' ),
									Penalis_Event_Policy::STATUS_CANCELLED   => array( 'Acara Dibatalkan', 'Mohon maaf, acara ini dibatalkan. Pantau informasi terbaru di media sosial Penalis.' ),
								);
								$state_copy = $notice_map[ $edition_status ] ?? array( 'Pendaftaran Tidak Tersedia', 'Saat ini pendaftaran untuk acara ini sedang tidak aktif.' );
							}
							?>
							<div class="pe-status-box pe-status-box--<?php echo esc_attr( $edition_status ); ?>">
								<p class="pe-status-box__title"><?php echo esc_html( $state_copy[0] ); ?></p>
								<p class="pe-muted"><?php echo esc_html( $state_copy[1] ); ?></p>
							</div>
							<a class="pe-btn pe-btn--secondary pe-btn--full" href="<?php echo esc_url( $segment_url ); ?>">
								Lihat Fragmen Lainnya
							</a>
						<?php endif; ?>
					</section>
				</aside>
			</div>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
