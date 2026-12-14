<?php
/**
 * WordPress Admin series (Segmen Event) management view for Penalis Event.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Segmen Event (`penalis-event-series`) admin screen.
 */
final class Penalis_Event_Admin_Series {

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

			<?php Penalis_Event_Admin::render_notices(); ?>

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
						<?php Penalis_Event_Admin::render_seo_fields( 'series', $editing ?? array() ); ?>
						<div class="pe-row-actions">
							<button type="submit" class="button button-primary"><?php echo $editing ? 'Simpan Segmen' : 'Tambah Segmen'; ?></button>
							<?php if ( $editing ) : ?>
								<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::SERIES_SLUG ) ); ?>">Batal Edit</a>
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
												<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Penalis_Event_Admin::SERIES_SLUG . '&edit=' . (int) $series['id'] ) ); ?>">Edit</a>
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
}
