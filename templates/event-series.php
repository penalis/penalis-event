<?php
/**
 * Public Event Segment template (`/event/<segment-slug>/`).
 *
 * Displays the segment heading, description, and fragment cards with adaptive
 * status-driven actions (Register when open; Read Review & Documentation when finished).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$series    = isset( $ctx['series'] ) && is_array( $ctx['series'] ) ? $ctx['series'] : null;
$editions  = isset( $ctx['editions'] ) && is_array( $ctx['editions'] ) ? $ctx['editions'] : array();
$logo_url  = PENALIS_EVENT_URL . 'assets/images/logo.png';
$icon_url  = PENALIS_EVENT_URL . 'assets/images/icon.png';
$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<?php if ( $not_found || ! $series ) : ?>
			<div class="pe-empty-card">
				<h1>Segmen Event Tidak Ditemukan</h1>
				<p class="pe-muted">Tautan segmen event yang kamu buka tidak tersedia atau sudah berpindah.</p>
				<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Semua Event</a>
			</div>
		<?php else : ?>
			<header class="pe-home-header">
				<h1 class="pe-hero__title"><?php echo esc_html( (string) $series['name'] ); ?></h1>
				<?php if ( ! empty( $series['description'] ) ) : ?>
					<p class="pe-hero__subtitle"><?php echo nl2br( esc_html( (string) $series['description'] ) ); ?></p>
				<?php endif; ?>
			</header>

			<?php if ( empty( $editions ) ) : ?>
				<div class="pe-empty-card">
					<p class="pe-empty-card__title">Belum ada Fragmen yang dipublikasikan untuk segmen ini.</p>
					<p class="pe-muted">Pantau terus pengumuman jadwal terbaru di <?php echo Penalis_Event_Frontend::instagram_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> atau cek segmen acara lainnya.</p>
					<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Segmen Lainnya</a>
				</div>
			<?php else : ?>
				<section class="pe-fragments-section" aria-label="Daftar Fragmen <?php echo esc_attr( (string) $series['name'] ); ?>">
					<div class="pe-grid pe-fragment-grid">
						<?php foreach ( $editions as $edition ) : ?>
							<?php
							$url            = Penalis_Event_Frontend::edition_url( (string) $series['slug'], (string) $edition['slug'] );
							$date_label     = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
							$time_label     = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
							$venue          = trim( (string) ( $edition['venue'] ?? '' ) );
							$edition_status = (string) ( $edition['effective_status'] ?? Penalis_Event_Policy::effective_status( $edition ) );
							$thumb_url      = (string) ( $edition['thumbnail_url'] ?? '' );
							$cap            = max( 1, (int) ( $edition['capacity'] ?? 1 ) );
							$reg            = min( $cap, (int) ( $edition['registration_count'] ?? 0 ) );
							$pct            = (int) round( ( $reg / $cap ) * 100 );
							$doc_url        = trim( (string) ( $edition['documentation_url'] ?? '' ) );
							$rev_url        = trim( (string) ( $edition['review_url'] ?? '' ) );
							$is_open        = Penalis_Event_Policy::STATUS_OPEN === $edition_status;
							$is_finished    = Penalis_Event_Policy::STATUS_FINISHED === $edition_status;
							$is_soon        = Penalis_Event_Policy::STATUS_COMING_SOON === $edition_status;
							$display_date   = '' !== $date_label ? $date_label : ( $is_soon ? 'TBA' : '' );
							$display_venue  = '' !== $venue ? $venue : ( $is_soon ? 'TBA' : '' );

							// Build branded full title ("Hari Raya Tulisan Fragmen 2") without duplicating segment name.
							$seg_name = trim( (string) $series['name'] );
							$ed_name  = trim( (string) $edition['name'] );
							if ( '' !== $seg_name && 0 === stripos( $ed_name, $seg_name ) ) {
								$full_title = $ed_name;
							} else {
								$full_title = trim( $seg_name . ' ' . $ed_name );
							}

							$rev_host        = '' !== $rev_url ? (string) wp_parse_url( $rev_url, PHP_URL_HOST ) : '';
							$rev_is_external = '' !== $rev_host && strtolower( $rev_host ) !== strtolower( $site_host );
							?>
							<article class="pe-fragment-card">
								<a class="pe-fragment-card__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
									<?php if ( '' !== $thumb_url ) : ?>
										<img
											src="<?php echo esc_url( $thumb_url ); ?>"
											alt="<?php echo esc_attr( $full_title ); ?>"
											class="pe-fragment-card__img"
											loading="lazy"
										>
									<?php else : ?>
										<div class="pe-segment-card__placeholder">
											<img src="<?php echo esc_url( $icon_url ); ?>" alt="" class="pe-segment-card__watermark" loading="lazy">
											<img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="pe-segment-card__brand-logo" loading="lazy">
										</div>
									<?php endif; ?>

									<span class="pe-badge pe-badge--<?php echo esc_attr( $edition_status ); ?> pe-fragment-card__status">
										<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $edition_status ) ); ?>
									</span>
								</a>

								<div class="pe-fragment-card__body">
									<h2 class="pe-fragment-card__title">
										<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $full_title ); ?></a>
									</h2>

									<?php if ( '' !== $display_date || '' !== $time_label || '' !== $display_venue ) : ?>
										<ul class="pe-icon-meta">
											<?php if ( '' !== $display_date ) : ?>
												<li class="pe-icon-meta__item">
													<svg class="pe-icon-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
														<rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
														<line x1="16" y1="2" x2="16" y2="6" />
														<line x1="8" y1="2" x2="8" y2="6" />
														<line x1="3" y1="10" x2="21" y2="10" />
													</svg>
													<span><?php echo esc_html( $display_date ); ?></span>
												</li>
											<?php endif; ?>
											<?php if ( '' !== $time_label ) : ?>
												<li class="pe-icon-meta__item">
													<svg class="pe-icon-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
														<circle cx="12" cy="12" r="10" />
														<polyline points="12 6 12 12 16 14" />
													</svg>
													<span><?php echo esc_html( $time_label ); ?></span>
												</li>
											<?php endif; ?>
											<?php if ( '' !== $display_venue ) : ?>
												<li class="pe-icon-meta__item">
													<svg class="pe-icon-meta__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
														<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
														<circle cx="12" cy="10" r="3" />
													</svg>
													<span><?php echo esc_html( $display_venue ); ?></span>
												</li>
											<?php endif; ?>
										</ul>
									<?php endif; ?>

									<div class="pe-fragment-card__bottom">
										<?php if ( $is_open ) : ?>
											<div class="pe-fragment-card__capacity">
												<div class="pe-capacity__row">
													<span>Kuota terisi</span>
													<strong><?php echo esc_html( $reg . ' / ' . $cap ); ?></strong>
												</div>
												<div class="pe-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
													<div class="pe-progress__bar" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
												</div>
											</div>
										<?php elseif ( $is_finished && ( '' !== $rev_url || '' !== $doc_url ) ) : ?>
											<div class="pe-fragment-card__recap" aria-label="Tautan pasca-acara">
												<div class="pe-fragment-card__actions">
													<?php if ( '' !== $rev_url ) : ?>
														<a
															class="pe-btn pe-btn--recap pe-btn--sm"
															href="<?php echo esc_url( $rev_url ); ?>"
															<?php echo $rev_is_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
														>
															<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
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
															class="pe-btn pe-btn--recap pe-btn--sm"
															href="<?php echo esc_url( $doc_url ); ?>"
															target="_blank"
															rel="noopener noreferrer"
														>
															<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
																<rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
																<path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
																<line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
															</svg>
															<span>Dokumentasi</span>
														</a>
													<?php endif; ?>
												</div>
											</div>
										<?php endif; ?>

										<div class="pe-fragment-card__footer">
											<?php if ( $is_open ) : ?>
												<a class="pe-btn pe-btn--primary pe-btn--full" href="<?php echo esc_url( $url ); ?>">
													<span>Daftar Sekarang</span>
													<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
														<line x1="5" y1="12" x2="19" y2="12" />
														<polyline points="12 5 19 12 12 19" />
													</svg>
												</a>
											<?php else : ?>
												<a class="pe-btn pe-btn--secondary pe-btn--full" href="<?php echo esc_url( $url ); ?>">
													<span>Lihat Detail</span>
												</a>
											<?php endif; ?>
										</div>
									</div>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
