<?php
/**
 * WordPress Admin Settings module (4-tab console and handlers) for Penalis Event.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and persists the administrator-only `Pengaturan` screen.
 */
final class Penalis_Event_Admin_Settings {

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
	public static function settings_tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => Penalis_Event_Admin::SETTINGS_SLUG,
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

			<?php Penalis_Event_Admin::render_notices(); ?>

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
			<?php Penalis_Event_Admin::render_seo_fields( 'home', $settings ); ?>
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
				$settings                        = array_replace( $settings, Penalis_Event_Admin::posted_seo_fields( 'home_' ) );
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
}
