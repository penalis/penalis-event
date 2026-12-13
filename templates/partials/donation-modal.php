<?php
/**
 * Standalone QRIS donation card and `<dialog>` modal (used on E-Ticket page).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$penalis_event_settings = Penalis_Event_Schema::settings();
if ( empty( $penalis_event_settings['donation_on_ticket'] ) ) {
	return;
}

$penalis_qris_url    = Penalis_Event_Schema::qris_image_url();
$penalis_heading     = (string) ( $penalis_event_settings['donation_heading'] ?? 'Dukung Sesuka Hati' );
$penalis_desc        = (string) ( $penalis_event_settings['donation_description'] ?? '' );
$penalis_dialog_lead = (string) ( $penalis_event_settings['donation_dialog_lead'] ?? '' );
?>
<section class="pe-card pe-donation-card" aria-labelledby="pe-donation-title">
	<div class="pe-donation-card__body">
		<h2 id="pe-donation-title" class="pe-donation-card__title"><?php echo esc_html( $penalis_heading ); ?></h2>
		<?php if ( '' !== $penalis_desc ) : ?>
			<p class="pe-muted"><?php echo esc_html( $penalis_desc ); ?></p>
		<?php endif; ?>
	</div>
	<div class="pe-donation-card__actions">
		<button type="button" class="pe-btn pe-btn--secondary" data-pe-open-qris>
			Tampilkan QRIS
		</button>
	</div>
</section>

<?php require PENALIS_EVENT_DIR . 'templates/partials/qris-dialog.php'; ?>
